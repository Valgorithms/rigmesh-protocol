<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Valgorithms\Rigmesh\Protocol\Dto\AuditReceipt;
use Valgorithms\Rigmesh\Protocol\Dto\JobDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\JobProgress;
use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\JobState;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Framing\Frame;
use Valgorithms\Rigmesh\Protocol\Framing\FrameCodec;
use Valgorithms\Rigmesh\Protocol\Framing\StreamMuxFrame;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

final class ConformanceAndWaveFProtocolTest extends TestCase
{
    public function testRm01ConformanceVectorsValidateAgainstFrameCodecAndIpcContract(): void
    {
        $path = dirname(__DIR__) . '/spec/rm01-conformance.json';
        self::assertFileExists($path);

        $raw = file_get_contents($path);
        self::assertIsString($raw);

        /** @var array<string, mixed> $doc */
        $doc = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        self::assertSame('rigmesh.conformance.rm01.v1', $doc['schema']);

        $codec = new FrameCodec();

        /** @var list<array{name: string, header: array<string, mixed>, payload_base64: string, wire_hex: string}> $validFrames */
        $validFrames = $doc['valid_frames'];
        self::assertCount(4, $validFrames);

        foreach ($validFrames as $vector) {
            $payload = base64_decode($vector['payload_base64'], true);
            self::assertIsString($payload, $vector['name']);

            $wire = hex2bin($vector['wire_hex']);
            self::assertIsString($wire, $vector['name']);

            $encoded = $codec->encode(new Frame($vector['header'], $payload));
            self::assertSame($vector['wire_hex'], bin2hex($encoded), "encode mismatch for {$vector['name']}");

            $decoded = $codec->decodeSingle($wire);
            self::assertSame($vector['header'], $decoded->header, "header mismatch for {$vector['name']}");
            self::assertSame($payload, $decoded->payload, "payload mismatch for {$vector['name']}");
        }

        /** @var list<array{name: string, wire_hex: string, expected_error: string}> $invalidFrames */
        $invalidFrames = $doc['invalid_frames'];
        self::assertCount(8, $invalidFrames);

        foreach ($invalidFrames as $vector) {
            $wire = hex2bin($vector['wire_hex']);
            self::assertIsString($wire, $vector['name']);

            try {
                $codec->decodeSingle($wire);
                self::fail("Expected RuntimeException for invalid vector {$vector['name']}");
            } catch (RuntimeException $e) {
                self::assertSame($vector['expected_error'], $e->getMessage(), "error mismatch for {$vector['name']}");
            }
        }

        /** @var array<string, mixed> $ipcValid */
        $ipcValid = $doc['ipc_info_valid'];
        self::assertTrue(self::isValidIpcInfo($ipcValid));

        /** @var list<array{name: string, info: array<string, mixed>, reason: string}> $ipcInvalid */
        $ipcInvalid = $doc['ipc_info_invalid'];
        self::assertCount(11, $ipcInvalid);
        foreach ($ipcInvalid as $vector) {
            self::assertFalse(
                self::isValidIpcInfo($vector['info']),
                "Expected invalid IPC info for {$vector['name']}: {$vector['reason']}"
            );
        }

        self::assertIsString($doc['ipc_token_valid']);
        self::assertTrue(self::isValidIpcToken($doc['ipc_token_valid']));

        /** @var list<array{name: string, token: string, reason: string}> $tokenInvalid */
        $tokenInvalid = $doc['ipc_token_invalid'];
        self::assertCount(5, $tokenInvalid);
        foreach ($tokenInvalid as $vector) {
            self::assertFalse(
                self::isValidIpcToken($vector['token']),
                "Expected invalid IPC token for {$vector['name']}: {$vector['reason']}"
            );
        }
    }

    public function testStreamMuxFrameEncodeDecodeAndStreamingDrain(): void
    {
        $syn = new StreamMuxFrame(streamId: 1, flags: StreamMuxFrame::FLAG_SYN);
        $data = new StreamMuxFrame(streamId: 1, flags: StreamMuxFrame::FLAG_DATA, payload: "\x00\x01\xfe\xffhello");
        $window = new StreamMuxFrame(
            streamId: 1,
            flags: StreamMuxFrame::FLAG_WINDOW_UPDATE,
            windowIncrement: 65_536,
        );
        $fin = new StreamMuxFrame(streamId: 1, flags: StreamMuxFrame::FLAG_DATA | StreamMuxFrame::FLAG_FIN, payload: 'end');
        $rst = new StreamMuxFrame(streamId: 2, flags: StreamMuxFrame::FLAG_RST);

        self::assertSame(13, strlen($syn->encode()));
        self::assertSame(13, strlen($window->encode()));
        self::assertSame(65_536, $window->lengthOrWindow());
        self::assertTrue($fin->hasFlag(StreamMuxFrame::FLAG_FIN));
        self::assertTrue($fin->hasFlag(StreamMuxFrame::FLAG_DATA));
        self::assertFalse($fin->hasFlag(StreamMuxFrame::FLAG_RST));

        $wire = $syn->encode() . $data->encode() . $window->encode() . $fin->encode() . $rst->encode();
        $buffer = '';
        $decoded = [];

        for ($i = 0; $i < strlen($wire); $i += 4) {
            $buffer .= substr($wire, $i, 4);
            foreach (StreamMuxFrame::drain($buffer) as $frame) {
                $decoded[] = $frame;
            }
        }

        self::assertSame('', $buffer);
        self::assertCount(5, $decoded);
        self::assertSame($syn->encode(), $decoded[0]->encode());
        self::assertSame($data->payload, $decoded[1]->payload);
        self::assertSame(65_536, $decoded[2]->windowIncrement);
        self::assertSame('', $decoded[2]->payload);
        self::assertSame($fin->flags, $decoded[3]->flags);
        self::assertSame('end', $decoded[3]->payload);
        self::assertSame(2, $decoded[4]->streamId);
        self::assertSame(StreamMuxFrame::FLAG_RST, $decoded[4]->flags);

        $single = StreamMuxFrame::decodeSingle($data->encode());
        self::assertSame(1, $single->streamId);
        self::assertSame($data->payload, $single->payload);
    }

    public function testStreamMuxFrameRejectsInvalidFlagsBoundsAndWireCorruption(): void
    {
        $invalidConstructions = [
            'negative stream id' => static fn (): StreamMuxFrame => new StreamMuxFrame(-1, StreamMuxFrame::FLAG_SYN),
            'stream id above uint32' => static fn (): StreamMuxFrame => new StreamMuxFrame(StreamMuxFrame::MAX_UINT32 + 1, StreamMuxFrame::FLAG_SYN),
            'zero flags' => static fn (): StreamMuxFrame => new StreamMuxFrame(1, 0),
            'unknown flag bit' => static fn (): StreamMuxFrame => new StreamMuxFrame(1, 0x20),
            'window update with data flag' => static fn (): StreamMuxFrame => new StreamMuxFrame(
                1,
                StreamMuxFrame::FLAG_WINDOW_UPDATE | StreamMuxFrame::FLAG_DATA,
                windowIncrement: 1024,
            ),
            'window update with payload' => static fn (): StreamMuxFrame => new StreamMuxFrame(
                1,
                StreamMuxFrame::FLAG_WINDOW_UPDATE,
                payload: 'x',
                windowIncrement: 1024,
            ),
            'window update zero increment' => static fn (): StreamMuxFrame => new StreamMuxFrame(
                1,
                StreamMuxFrame::FLAG_WINDOW_UPDATE,
                windowIncrement: 0,
            ),
            'non-window frame with windowIncrement' => static fn (): StreamMuxFrame => new StreamMuxFrame(
                1,
                StreamMuxFrame::FLAG_DATA,
                payload: 'x',
                windowIncrement: 10,
            ),
            'oversized payload' => static fn (): StreamMuxFrame => new StreamMuxFrame(
                1,
                StreamMuxFrame::FLAG_DATA,
                payload: str_repeat('a', StreamMuxFrame::MAX_PAYLOAD_BYTES + 1),
            ),
        ];

        foreach ($invalidConstructions as $label => $factory) {
            try {
                $factory();
                self::fail("Expected InvalidArgumentException for {$label}");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }

        $invalidWire = [
            'bad magic' => 'XXXX' . pack('NCN', 1, StreamMuxFrame::FLAG_SYN, 0),
            'truncated header' => 'RMX1' . "\x00\x00\x00\x01",
            'unknown flags' => 'RMX1' . pack('NCN', 1, 0x40, 0),
            'zero flags' => 'RMX1' . pack('NCN', 1, 0, 0),
            'window update zero' => 'RMX1' . pack('NCN', 1, StreamMuxFrame::FLAG_WINDOW_UPDATE, 0),
            'window update combined' => 'RMX1' . pack('NCN', 1, StreamMuxFrame::FLAG_WINDOW_UPDATE | StreamMuxFrame::FLAG_FIN, 16),
            'oversized payload header' => 'RMX1' . pack('NCN', 1, StreamMuxFrame::FLAG_DATA, StreamMuxFrame::MAX_PAYLOAD_BYTES + 1),
            'truncated payload' => 'RMX1' . pack('NCN', 1, StreamMuxFrame::FLAG_DATA, 5) . 'ab',
            'trailing bytes' => (new StreamMuxFrame(1, StreamMuxFrame::FLAG_SYN))->encode() . 'x',
        ];

        foreach ($invalidWire as $label => $bytes) {
            try {
                StreamMuxFrame::decodeSingle($bytes);
                self::fail("Expected RuntimeException for {$label}");
            } catch (RuntimeException) {
                self::addToAssertionCount(1);
            }
        }

        $data = new StreamMuxFrame(1, StreamMuxFrame::FLAG_DATA, '12345');
        $this->expectException(InvalidArgumentException::class);
        $data->encode(maxPayloadBytes: 4);
    }

    public function testJobStateDescriptorAndProgressRoundTripAndValidation(): void
    {
        self::assertFalse(JobState::Queued->isTerminal());
        self::assertFalse(JobState::Running->isTerminal());
        self::assertTrue(JobState::Succeeded->isTerminal());
        self::assertTrue(JobState::Failed->isTerminal());
        self::assertTrue(JobState::Canceled->isTerminal());
        self::assertTrue(JobState::TimedOut->isTerminal());

        $job = new JobDescriptor(
            jobId: 'job-001',
            workloadId: 'ml.small_rt',
            state: JobState::Failed,
            submittedPeerId: 'peer-a',
            workerPeerId: 'peer-b',
            createdAtUnix: 1_700_000_000,
            updatedAtUnix: 1_700_000_012,
            timeoutSeconds: 60,
            lastHeartbeatUnix: 1_700_000_010,
            artifactRef: 'sha256:0123456789abcdef',
            errorSummary: "Timeout talking to 192.0.2.10\nfrom /home/alice/work",
            provenance: Provenance::Measured,
        );

        self::assertNotNull($job->errorSummary);
        self::assertStringNotContainsString('192.0.2.10', $job->errorSummary);
        self::assertStringNotContainsString('alice', $job->errorSummary);
        self::assertStringNotContainsString("\n", $job->errorSummary);

        $restoredJob = JobDescriptor::fromArray($job->toArray());
        self::assertSame($job->toArray(), $restoredJob->toArray());
        self::assertSame(JobState::Failed, $restoredJob->state);
        self::assertSame(Provenance::Measured, $restoredJob->provenance);

        $longUtf8 = str_repeat("caf\u{00E9}-", 300);
        $progress = new JobProgress(
            jobId: 'job-001',
            state: JobState::Running,
            progressPct: 42.5,
            logLine: "192.0.2.10\n" . $longUtf8,
            heartbeatUnix: 1_700_000_005,
        );
        self::assertNotNull($progress->logLine);
        self::assertLessThanOrEqual(JobProgress::MAX_LOG_LINE_BYTES, strlen($progress->logLine));
        self::assertStringNotContainsString('192.0.2.10', $progress->logLine);
        self::assertStringNotContainsString("\n", $progress->logLine);
        self::assertSame(1, preg_match('//u', $progress->logLine));

        $restoredProgress = JobProgress::fromArray($progress->toArray());
        self::assertSame($progress->toArray(), $restoredProgress->toArray());

        $intPctProgress = JobProgress::fromArray([
            'job_id' => 'job-002',
            'state' => 'succeeded',
            'progress_pct' => 100,
            'log_line' => null,
            'heartbeat_unix' => 1_700_000_020,
        ]);
        self::assertSame(100.0, $intPctProgress->progressPct);

        $this->assertInvalidJobDescriptor(['job_id' => '', 'workload_id' => 'w']);
        $this->assertInvalidJobDescriptor(['job_id' => 'j', 'workload_id' => 'w', 'state' => 'bogus']);
        $this->assertInvalidJobDescriptor(['job_id' => 'j', 'workload_id' => 'w', 'timeout_seconds' => 0]);
        $this->assertInvalidJobDescriptor(['job_id' => 'j', 'workload_id' => 'w', 'created_at_unix' => 20, 'updated_at_unix' => 10]);
        $this->assertInvalidJobDescriptor(['job_id' => 'j', 'workload_id' => 'w', 'artifact_ref' => '../secret']);
        $this->assertInvalidJobDescriptor(['job_id' => 'j', 'workload_id' => 'w', 'provenance' => 'guessed']);
        $this->assertInvalidJobDescriptor(['job_id' => 'j', 'workload_id' => 'w', 'created_at_unix' => '20']);

        $this->assertInvalidJobProgress(['job_id' => 'j', 'progress_pct' => -0.1]);
        $this->assertInvalidJobProgress(['job_id' => 'j', 'progress_pct' => 100.1]);
        $this->assertInvalidJobProgress(['job_id' => 'j', 'progress_pct' => '50']);
        $this->assertInvalidJobProgress(['job_id' => 'j', 'state' => 'invalid']);
        $this->assertInvalidJobProgress(['job_id' => 'j', 'heartbeat_unix' => -1]);

        $this->expectException(InvalidArgumentException::class);
        new JobProgress('j', JobState::Running, NAN);
    }

    public function testAuditReceiptCanonicalPayloadSanitizationAndRoundTrip(): void
    {
        $prevHash = str_repeat('0', 64);
        $sig = base64_encode('synthetic-ed25519-signature-bytes');

        $receiptA = new AuditReceipt(
            seq: 1,
            timestampUnix: 1_700_000_100,
            actorPeerId: 'peer-controller',
            op: 'job.submit',
            scope: CapabilityScope::Compute,
            outcome: 'allow',
            metadata: [
                'z_note' => 'connected from 192.0.2.10',
                'a_token' => 'must-not-leak',
                'nested' => ['b' => 2, 'a' => 1],
            ],
            prevHash: $prevHash,
        );

        $receiptB = new AuditReceipt(
            seq: 1,
            timestampUnix: 1_700_000_100,
            actorPeerId: 'peer-controller',
            op: 'job.submit',
            scope: CapabilityScope::Compute,
            outcome: 'allow',
            metadata: [
                'nested' => ['a' => 1, 'b' => 2],
                'a_token' => 'different-secret-redacted',
                'z_note' => 'connected from 192.0.2.10',
            ],
            prevHash: $prevHash,
        );

        self::assertSame(PrivacySanitizer::REDACTED, $receiptA->metadata['a_token']);
        self::assertStringNotContainsString('192.0.2.10', (string) $receiptA->metadata['z_note']);
        self::assertSame($receiptA->canonicalPayload(), $receiptB->canonicalPayload());

        $entryHash = hash('sha256', $receiptA->canonicalPayload());
        $signed = new AuditReceipt(
            seq: $receiptA->seq,
            timestampUnix: $receiptA->timestampUnix,
            actorPeerId: $receiptA->actorPeerId,
            op: $receiptA->op,
            scope: $receiptA->scope,
            outcome: $receiptA->outcome,
            metadata: $receiptA->metadata,
            prevHash: $receiptA->prevHash,
            entryHash: $entryHash,
            signatureB64: $sig,
        );

        $restored = AuditReceipt::fromArray($signed->toArray());
        self::assertSame($signed->toArray(), $restored->toArray());
        self::assertSame($signed->canonicalPayload(), $restored->canonicalPayload());
        self::assertSame($entryHash, hash('sha256', $restored->canonicalPayload()));

        $emptyMeta = new AuditReceipt(
            seq: 0,
            timestampUnix: 0,
            actorPeerId: 'peer-genesis',
            op: 'audit.init',
            scope: CapabilityScope::Observe,
            outcome: 'ok',
        );
        self::assertStringContainsString('"metadata":{}', $emptyMeta->canonicalPayload());

        $invalidReceipts = [
            'negative seq' => ['seq' => -1, 'timestamp_unix' => 1, 'actor_peer_id' => 'p', 'op' => 'o', 'scope' => 'compute', 'outcome' => 'ok'],
            'invalid scope' => ['seq' => 0, 'timestamp_unix' => 1, 'actor_peer_id' => 'p', 'op' => 'o', 'scope' => 'root', 'outcome' => 'ok'],
            'bad prev_hash' => ['seq' => 0, 'timestamp_unix' => 1, 'actor_peer_id' => 'p', 'op' => 'o', 'scope' => 'compute', 'outcome' => 'ok', 'prev_hash' => 'ABCD'],
            'bad entry_hash' => ['seq' => 0, 'timestamp_unix' => 1, 'actor_peer_id' => 'p', 'op' => 'o', 'scope' => 'compute', 'outcome' => 'ok', 'entry_hash' => 'short'],
            'bad signature whitespace' => ['seq' => 0, 'timestamp_unix' => 1, 'actor_peer_id' => 'p', 'op' => 'o', 'scope' => 'compute', 'outcome' => 'ok', 'signature_b64' => 'a b=='],
            'bad signature chars' => ['seq' => 0, 'timestamp_unix' => 1, 'actor_peer_id' => 'p', 'op' => 'o', 'scope' => 'compute', 'outcome' => 'ok', 'signature_b64' => 'not*base64!'],
        ];

        foreach ($invalidReceipts as $label => $payload) {
            try {
                AuditReceipt::fromArray($payload);
                self::fail("Expected InvalidArgumentException for {$label}");
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    /**
     * @param array<string, mixed> $info
     */
    private static function isValidIpcInfo(array $info): bool
    {
        if (($info['schema'] ?? null) !== 'rigmesh.ipc.v1') {
            return false;
        }
        if (($info['host'] ?? null) !== '127.0.0.1') {
            return false;
        }
        $port = $info['port'] ?? null;
        if (!is_int($port) || $port < 1 || $port > 65535) {
            return false;
        }
        $pid = $info['pid'] ?? null;
        if (!is_int($pid) || $pid <= 0) {
            return false;
        }
        $tokenFile = $info['token_file'] ?? null;
        if (!is_string($tokenFile) || $tokenFile === '' || str_contains($tokenFile, '..')) {
            return false;
        }
        if (str_contains($tokenFile, '/') || str_contains($tokenFile, '\\')) {
            return false;
        }

        return true;
    }

    private static function isValidIpcToken(string $token): bool
    {
        return preg_match('/\A[0-9a-f]{64}\z/', $token) === 1;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function assertInvalidJobDescriptor(array $data): void
    {
        try {
            JobDescriptor::fromArray($data);
            self::fail('Expected InvalidArgumentException for invalid JobDescriptor.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function assertInvalidJobProgress(array $data): void
    {
        try {
            JobProgress::fromArray($data);
            self::fail('Expected InvalidArgumentException for invalid JobProgress.');
        } catch (InvalidArgumentException) {
            self::addToAssertionCount(1);
        }
    }
}
