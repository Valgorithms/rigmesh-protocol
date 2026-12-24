<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Valgorithms\Rigmesh\Protocol\Dto\ControlAction;
use Valgorithms\Rigmesh\Protocol\Dto\DeviceInfo;
use Valgorithms\Rigmesh\Protocol\Dto\PlacementVerdict;
use Valgorithms\Rigmesh\Protocol\Dto\TelemetrySample;
use Valgorithms\Rigmesh\Protocol\Dto\WorkloadSpec;
use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\DeviceKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\VerdictKind;
use Valgorithms\Rigmesh\Protocol\Framing\Frame;
use Valgorithms\Rigmesh\Protocol\Framing\FrameCodec;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

final class ProtocolTest extends TestCase
{
    public function testDeviceInfoRoundTripPreservesProvenanceAndOsEnvironment(): void
    {
        $info = new DeviceInfo(
            id: 'NPU.0',
            kind: DeviceKind::Npu,
            name: 'Intel(R) AI Boost',
            backend: 'openvino',
            vendor: 'Intel',
            driverVersion: '32.0.100',
            memoryBytes: null,
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
            metadata: ['precision' => 'fp16'],
        );

        $restored = DeviceInfo::fromArray($info->toArray());

        self::assertSame($info->toArray(), $restored->toArray());
        self::assertSame(Provenance::Measured, $restored->provenance);
        self::assertSame(OsEnvironment::Windows, $restored->osEnv);
    }

    public function testPlacementVerdictTreatsUnknownAsStayLocalByDefault(): void
    {
        $unknown = new PlacementVerdict(
            verdict: VerdictKind::Unknown,
            reason: 'unmeasured Wi-Fi band',
            provenance: Provenance::Untested,
        );
        self::assertTrue($unknown->stayLocal);

        $overridden = new PlacementVerdict(
            verdict: VerdictKind::Unknown,
            reason: 'explicit user override',
            provenance: Provenance::Untested,
            overrideStayLocalOnUnknown: false,
        );
        self::assertFalse($overridden->stayLocal);

        $benefits = new PlacementVerdict(
            verdict: VerdictKind::Benefits,
            reason: 'frees busy dGPU within 25 ms SLO',
            targetDeviceId: 'NPU.0',
            targetPeerId: 'peer-laptop',
            measurements: ['local_ms' => 28.0, 'remote_ms' => 20.1],
            provenance: Provenance::Measured,
        );
        self::assertFalse($benefits->stayLocal);
        self::assertSame($benefits->toArray(), PlacementVerdict::fromArray($benefits->toArray())->toArray());

        $doesNot = new PlacementVerdict(
            verdict: VerdictKind::DoesNotBenefit,
            reason: '5 GHz round trip exceeded budget',
            provenance: Provenance::Measured,
        );
        self::assertTrue($doesNot->stayLocal);
    }

    public function testWorkloadTelemetryAndControlActionRoundTrip(): void
    {
        $spec = new WorkloadSpec('ml.small_rt', '1.0', 'tensor-f32', 'tensor-f32', 25.0, 0.02, false, true, 0.01);
        self::assertSame($spec->toArray(), WorkloadSpec::fromArray($spec->toArray())->toArray());

        $sample = new TelemetrySample(1_700_000_000_000, 34.5, 88.2, 12.0, 1_048_576, false, 100, 2.8, 4.9, 1.1, Provenance::Measured);
        self::assertSame($sample->toArray(), TelemetrySample::fromArray($sample->toArray())->toArray());

        $action = new ControlAction('req-1', 'env.doctor', CapabilityScope::EnvManage, ['check_php' => true], 'node-a');
        self::assertSame($action->toArray(), ControlAction::fromArray($action->toArray())->toArray());
    }

    public function testFrameCodecHandlesStreamingChunksAndBinaryPayloads(): void
    {
        $codec = new FrameCodec();
        $first = new Frame(['op' => 'infer', 'id' => 1], "\x00\x01\xFFpayload");
        $second = new Frame(['op' => 'pong', 'id' => 2], '');

        $wire = $codec->encode($first) . $codec->encode($second);
        $buffer = '';
        $decoded = [];

        for ($i = 0; $i < strlen($wire); $i += 3) {
            $buffer .= substr($wire, $i, 3);
            foreach ($codec->drain($buffer) as $frame) {
                $decoded[] = $frame;
            }
        }

        self::assertSame('', $buffer);
        self::assertCount(2, $decoded);
        self::assertSame($first->header, $decoded[0]->header);
        self::assertSame($first->payload, $decoded[0]->payload);
        self::assertSame($second->header, $decoded[1]->header);
        self::assertSame('', $decoded[1]->payload);
    }

    public function testFrameCodecRejectsInvalidMagicAndOversizedPayloads(): void
    {
        $codec = new FrameCodec(maxHeaderBytes: 64, maxPayloadBytes: 16);

        $this->expectException(InvalidArgumentException::class);
        $codec->encode(new Frame(['op' => 'oversize'], str_repeat('a', 17)));
    }

    public function testFrameCodecRejectsCorruptedMagicOnDecode(): void
    {
        $codec = new FrameCodec();

        $this->expectException(RuntimeException::class);
        $codec->decodeSingle('XXXX' . pack('NN', 2, 0) . '{}');
    }

    public function testPrivacySanitizerRedactsSecretsNetworkIdsAndUserPaths(): void
    {
        $input = [
            'bot_token' => 'secret-token-value',
            'ssid' => 'PrivateHomeWiFi',
            'bssid' => '00:11:22:33:44:55',
            'ip' => '192.168.0.10',
            'hostname' => 'MyPersonalPC',
            'nested' => [
                'log' => 'Peer at 10.0.0.5 (aa-bb-cc-dd-ee-ff) loaded C:\Users\alice\file.json and /home/bob/out.json',
                'ipv6' => 'fe80::1ff:fe23:4567:890a',
                'device' => 'NVIDIA GeForce RTX 3080 Ti',
            ],
        ];

        $sanitized = PrivacySanitizer::sanitizeArray($input);

        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['bot_token']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['ssid']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['bssid']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['ip']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['hostname']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['nested']['ipv6']);
        self::assertSame('NVIDIA GeForce RTX 3080 Ti', $sanitized['nested']['device']);
        self::assertStringNotContainsString('10.0.0.5', $sanitized['nested']['log']);
        self::assertStringNotContainsString('aa-bb-cc-dd-ee-ff', $sanitized['nested']['log']);
        self::assertStringNotContainsString('alice', $sanitized['nested']['log']);
        self::assertStringNotContainsString('bob', $sanitized['nested']['log']);
    }
}
