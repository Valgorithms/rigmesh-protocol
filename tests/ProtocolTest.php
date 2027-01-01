<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Valgorithms\Rigmesh\Protocol\Dto\ControlAction;
use Valgorithms\Rigmesh\Protocol\Dto\DeviceInfo;
use Valgorithms\Rigmesh\Protocol\Dto\FrameMigrationEvent;
use Valgorithms\Rigmesh\Protocol\Dto\GuestSessionDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\IceCandidate;
use Valgorithms\Rigmesh\Protocol\Dto\MemoryPressureSample;
use Valgorithms\Rigmesh\Protocol\Dto\PlacementVerdict;
use Valgorithms\Rigmesh\Protocol\Dto\RamPageDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\RamPoolDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\RamSlabDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\ReleaseInfo;
use Valgorithms\Rigmesh\Protocol\Dto\RemoteStreamFallbackSpec;
use Valgorithms\Rigmesh\Protocol\Dto\StorageChunkDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\StorageEntry;
use Valgorithms\Rigmesh\Protocol\Dto\StoragePoolDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\StorageShareDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\TelemetrySample;
use Valgorithms\Rigmesh\Protocol\Dto\UpdateCheckResult;
use Valgorithms\Rigmesh\Protocol\Dto\VirtualGpuPoolDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\VirtualGpuSessionState;
use Valgorithms\Rigmesh\Protocol\Dto\WanLinkMetrics;
use Valgorithms\Rigmesh\Protocol\Dto\WorkloadSpec;
use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\DeviceKind;
use Valgorithms\Rigmesh\Protocol\Enum\GpuSchedulingMode;
use Valgorithms\Rigmesh\Protocol\Enum\NetworkScope;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\PeerTrustTier;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\RamEvictionPolicy;
use Valgorithms\Rigmesh\Protocol\Enum\StorageEntryKind;
use Valgorithms\Rigmesh\Protocol\Enum\StorageShareMode;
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
            'bdaddr' => '11:22:33:44:55:66',
            'bt_addr' => '22:33:44:55:66:77',
            'bluetooth_address' => '33:44:55:66:77:88',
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
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['bdaddr']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['bt_addr']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['bluetooth_address']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['ip']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['hostname']);
        self::assertSame(PrivacySanitizer::REDACTED, $sanitized['nested']['ipv6']);
        self::assertSame('NVIDIA GeForce RTX 3080 Ti', $sanitized['nested']['device']);
        self::assertStringNotContainsString('10.0.0.5', $sanitized['nested']['log']);
        self::assertStringNotContainsString('aa-bb-cc-dd-ee-ff', $sanitized['nested']['log']);
        self::assertStringNotContainsString('alice', $sanitized['nested']['log']);
        self::assertStringNotContainsString('bob', $sanitized['nested']['log']);

        // Compressed, zone-scoped, and IPv4-mapped IPv6 literals must redact completely without trailing fragments
        self::assertSame('peer [REDACTED_IP] ok', PrivacySanitizer::sanitizeString('peer fe80::1 ok'));
        self::assertSame('loopback [REDACTED_IP].', PrivacySanitizer::sanitizeString('loopback ::1.'));
        self::assertSame('addr=[REDACTED_IP]', PrivacySanitizer::sanitizeString('addr=2001:db8::dead:beef'));
        self::assertSame('mapped=[REDACTED_IP]', PrivacySanitizer::sanitizeString('mapped=::ffff:192.0.2.1'));
        self::assertSame('zone=[REDACTED_IP]', PrivacySanitizer::sanitizeString('zone=fe80::1%eth0'));
        // Scope-resolution identifiers must not be mistaken for compressed IPv6
        self::assertSame('Class::method std::vector', PrivacySanitizer::sanitizeString('Class::method std::vector'));
        // Android user/storage paths match Python & Kotlin PrivacySanitizer parity
        self::assertSame('/data/user/0/[REDACTED_USER]/files', PrivacySanitizer::sanitizeString('/data/user/0/org.valgorithms.rigmesh/files'));
        self::assertSame('/storage/emulated/[REDACTED_USER]/Download/a.apk', PrivacySanitizer::sanitizeString('/storage/emulated/0/Download/a.apk'));
    }

    public function testVirtualGpuAndAndroidSchemasRoundTrip(): void
    {
        self::assertSame('android', OsEnvironment::Android->value);
        self::assertSame('virtual_pool', DeviceKind::VirtualPool->value);
        self::assertSame('best_single_live_switch', GpuSchedulingMode::BestSingleLiveSwitch->value);
        self::assertSame('parallel_multi_gpu', GpuSchedulingMode::ParallelMultiGpu->value);
        self::assertSame('latency_guarded_graphics', GpuSchedulingMode::LatencyGuardedGraphics->value);
        self::assertSame('local_only', GpuSchedulingMode::LocalOnly->value);

        $member = new DeviceInfo(
            id: 'GPU.0',
            kind: DeviceKind::Dgpu,
            name: 'Adreno 750',
            backend: 'android-vulkan',
            vendor: 'Qualcomm',
            driverVersion: '1.3.128',
            memoryBytes: 4_294_967_296,
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::Android,
        );

        $pool = new VirtualGpuPoolDescriptor(
            poolId: 'pool-main',
            displayName: 'Rigmesh Virtual Pooled GPU',
            aggregatedMemoryBytes: 12_884_901_888,
            activeBackendKey: 'local:GPU.0',
            activePeerId: 'peer-phone',
            schedulingMode: GpuSchedulingMode::LatencyGuardedGraphics,
            members: [$member],
            liveSwitchCount: 2,
            supportsLiveSwitch: true,
            supportsRemoteStreamFallback: true,
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::LinuxNative,
        );
        self::assertSame($pool->toArray(), VirtualGpuPoolDescriptor::fromArray($pool->toArray())->toArray());

        $session = new VirtualGpuSessionState(
            sessionId: 'sess-1',
            applicationId: 'demo-vulkan-app',
            activeBackendKey: 'peer-phone:GPU.0',
            activePeerId: 'peer-phone',
            frameIndex: 120,
            shadowResourceCount: 14,
            shadowResourceBytes: 67_108_864,
            switchCount: 3,
            lastSwitchReason: 'local_gpu_contended',
            antiCheatProtected: false,
            usingRemoteStreamFallback: false,
            provenance: Provenance::Measured,
        );
        self::assertSame($session->toArray(), VirtualGpuSessionState::fromArray($session->toArray())->toArray());

        $migration = new FrameMigrationEvent(
            sessionId: 'sess-1',
            fromBackendKey: 'local:GPU.0',
            toBackendKey: 'peer-phone:GPU.0',
            frameIndex: 121,
            stateTransferMs: 4.25,
            reason: 'thermal_relief',
            switchedWithoutRestart: true,
            provenance: Provenance::Measured,
        );
        self::assertSame($migration->toArray(), FrameMigrationEvent::fromArray($migration->toArray())->toArray());

        $fallback = new RemoteStreamFallbackSpec(
            applicationId: 'eac-protected-game',
            reason: 'anti_cheat_blocks_injection',
            antiCheatDetected: true,
            videoCodec: 'h265',
            targetFps: 60,
            maxPipelineMs: 16.67,
            recommendedTransport: 'tcp-lan',
            localRenderPreferred: true,
            provenance: Provenance::Untested,
        );
        self::assertSame($fallback->toArray(), RemoteStreamFallbackSpec::fromArray($fallback->toArray())->toArray());
    }

    public function testReleaseInfoAndUpdateCheckResultRoundTrip(): void
    {
        $release = new ReleaseInfo(
            repository: 'Valgorithms/rigmesh-protocol',
            tagName: 'v0.1.0',
            version: '0.1.0',
            assetName: 'rigmesh-protocol-v0.1.0.tar.gz',
            assetUrl: 'https://github.com/Valgorithms/rigmesh-protocol/releases/download/v0.1.0/rigmesh-protocol-v0.1.0.tar.gz',
            sha256: str_repeat('a', 64),
            releaseUrl: 'https://github.com/Valgorithms/rigmesh-protocol/releases/tag/v0.1.0',
            prerelease: false,
            publishedAt: '2026-12-24T10:00:00Z',
            notes: 'Initial release',
        );
        self::assertSame($release->toArray(), ReleaseInfo::fromArray($release->toArray())->toArray());

        $check = new UpdateCheckResult(
            repository: 'Valgorithms/rigmesh-protocol',
            currentVersion: '0.0.1',
            latestVersion: '0.1.0',
            updateAvailable: true,
            status: 'update_available',
            release: $release,
            message: 'New release v0.1.0 available.',
            provenance: Provenance::Measured,
        );
        self::assertSame($check->toArray(), UpdateCheckResult::fromArray($check->toArray())->toArray());
    }

    public function testStorageScopesAndDtosRoundTrip(): void
    {
        self::assertSame('storage_read', CapabilityScope::StorageRead->value);
        self::assertSame('storage_write', CapabilityScope::StorageWrite->value);
        self::assertSame('storage_delete', CapabilityScope::StorageDelete->value);
        self::assertSame('read_only', StorageShareMode::ReadOnly->value);
        self::assertSame('read_write', StorageShareMode::ReadWrite->value);
        self::assertSame('append_only', StorageShareMode::AppendOnly->value);
        self::assertSame('file', StorageEntryKind::File->value);
        self::assertSame('directory', StorageEntryKind::Directory->value);

        $share = new StorageShareDescriptor(
            shareId: 'models',
            displayName: 'Shared Models',
            mode: StorageShareMode::ReadWrite,
            quotaBytes: 1_073_741_824,
            usedBytes: 4_096,
            availableBytes: 1_073_737_728,
            peerId: 'peer-desktop',
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::LinuxNative,
        );
        self::assertSame($share->toArray(), StorageShareDescriptor::fromArray($share->toArray())->toArray());
        self::assertArrayNotHasKey('root_path', $share->toArray());

        $entry = new StorageEntry(
            path: 'models/weights.bin',
            kind: StorageEntryKind::File,
            sizeBytes: 4_096,
            modifiedAtUnix: 1_700_000_123,
            sha256: str_repeat('b', 64),
        );
        self::assertSame($entry->toArray(), StorageEntry::fromArray($entry->toArray())->toArray());

        $chunk = new StorageChunkDescriptor(
            chunkId: str_repeat('c', 64),
            offsetBytes: 0,
            lengthBytes: 4_096,
            sha256: str_repeat('c', 64),
            replicaPeerIds: ['peer-desktop', 'peer-laptop'],
        );
        self::assertSame($chunk->toArray(), StorageChunkDescriptor::fromArray($chunk->toArray())->toArray());

        $pool = new StoragePoolDescriptor(
            poolId: 'pool-storage-1',
            displayName: 'Rigmesh Pooled Storage',
            totalCapacityBytes: 2_147_483_648,
            usedBytes: 8_192,
            availableBytes: 2_147_475_456,
            replicationFactor: 2,
            chunkCount: 2,
            objectCount: 1,
            members: [$share],
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::Windows,
        );
        self::assertSame($pool->toArray(), StoragePoolDescriptor::fromArray($pool->toArray())->toArray());
    }

    public function testRamPoolScopesAndDtosRoundTrip(): void
    {
        self::assertSame('ram_pool_read', CapabilityScope::RamPoolRead->value);
        self::assertSame('ram_pool_write', CapabilityScope::RamPoolWrite->value);
        self::assertSame('lru', RamEvictionPolicy::Lru->value);
        self::assertSame('spill_to_local_disk', RamEvictionPolicy::SpillToLocalDisk->value);
        self::assertSame('migrate_to_peer', RamEvictionPolicy::MigrateToPeer->value);

        $pressure = new MemoryPressureSample(
            totalHostRamBytes: 17_179_869_184,
            freeHostRamBytes: 8_589_934_592,
            freeHostRamPercent: 50.0,
            allocatedPoolBytes: 67_108_864,
            underPressure: false,
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::LinuxNative,
        );
        self::assertSame($pressure->toArray(), MemoryPressureSample::fromArray($pressure->toArray())->toArray());

        $slab = new RamSlabDescriptor(
            slabId: 'slab-a',
            displayName: 'Peer A RAM Slab',
            capacityBytes: 268_435_456,
            usedBytes: 8_192,
            availableBytes: 268_427_264,
            pageSizeBytes: 4_096,
            pageCount: 2,
            compressionEnabled: true,
            underPressure: false,
            peerId: 'peer-a',
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::Windows,
        );
        self::assertSame($slab->toArray(), RamSlabDescriptor::fromArray($slab->toArray())->toArray());

        $page = new RamPageDescriptor(
            regionId: 'swap-0',
            pageIndex: 42,
            rawSizeBytes: 4_096,
            storedSizeBytes: 512,
            compressed: true,
            sha256: str_repeat('d', 64),
            version: 3,
            replicaPeerIds: ['peer-a', 'peer-b'],
            spilledLocally: true,
        );
        self::assertSame($page->toArray(), RamPageDescriptor::fromArray($page->toArray())->toArray());

        $pool = new RamPoolDescriptor(
            poolId: 'ram-pool-1',
            displayName: 'Rigmesh Virtual RAM Pool',
            totalCapacityBytes: 536_870_912,
            usedBytes: 16_384,
            availableBytes: 536_854_528,
            pageSizeBytes: 4_096,
            replicationFactor: 2,
            localSpillEnabled: true,
            regionCount: 1,
            pageCount: 4,
            members: [$slab],
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::LinuxNative,
        );
        self::assertSame($pool->toArray(), RamPoolDescriptor::fromArray($pool->toArray())->toArray());
    }

    public function testWanAndGuestProtocolContractsRoundTrip(): void
    {
        self::assertSame('stream_view', CapabilityScope::StreamView->value);
        self::assertSame('input_pointer', CapabilityScope::InputPointer->value);
        self::assertSame('input_keyboard', CapabilityScope::InputKeyboard->value);
        self::assertSame('input_gamepad', CapabilityScope::InputGamepad->value);
        self::assertSame('input_clipboard', CapabilityScope::InputClipboard->value);
        self::assertSame('wan_relay', CapabilityScope::WanRelay->value);

        self::assertSame('owner_device', PeerTrustTier::OwnerDevice->value);
        self::assertSame('trusted_friend', PeerTrustTier::TrustedFriend->value);
        self::assertSame('time_boxed_guest', PeerTrustTier::TimeBoxedGuest->value);

        self::assertSame('loopback', NetworkScope::Loopback->value);
        self::assertSame('bluetooth', NetworkScope::Bluetooth->value);
        self::assertSame('lan', NetworkScope::Lan->value);
        self::assertSame('wan_direct', NetworkScope::WanDirect->value);
        self::assertSame('wan_relayed', NetworkScope::WanRelayed->value);

        $candidate = new IceCandidate(
            candidateId: 'cand-1',
            kind: 'srflx',
            transport: 'udp',
            address: '203.0.113.42',
            port: 51820,
            priority: 110,
            relayPeerId: 'relay-1',
        );
        self::assertSame($candidate->toArray(), IceCandidate::fromArray($candidate->toArray())->toArray());
        $safe = $candidate->toSafeSummaryArray();
        self::assertSame(PrivacySanitizer::REDACTED, $safe['address']);
        self::assertStringNotContainsString('203.0.113.42', (string) json_encode($safe));
        self::assertSame(51820, $safe['port']);
        self::assertSame('relay-1', $safe['relay_peer_id']);

        $metrics = new WanLinkMetrics(
            networkScope: NetworkScope::WanDirect,
            rttP50Ms: 18.5,
            rttP95Ms: 26.2,
            jitterMs: 2.1,
            packetLossPercent: 0.4,
            estimatedMbps: 42.0,
            natSymmetricDetected: false,
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::LinuxNative,
        );
        self::assertSame($metrics->toArray(), WanLinkMetrics::fromArray($metrics->toArray())->toArray());

        $guest = new GuestSessionDescriptor(
            sessionId: 'guest_abc123',
            peerId: 'peer-guest',
            trustTier: PeerTrustTier::TimeBoxedGuest,
            grantedScopes: [CapabilityScope::StreamView, CapabilityScope::InputGamepad],
            allowedApplications: ['demo-game'],
            issuedAtUnix: 1_700_000_000,
            expiresAtUnix: 1_700_003_600,
            idleTimeoutSeconds: 600,
            maxBitrateKbps: 15_000,
            wanAllowed: true,
            revoked: false,
        );
        self::assertSame($guest->toArray(), GuestSessionDescriptor::fromArray($guest->toArray())->toArray());
    }

    public function testCapabilityRequirementProfileAndMatchResultRoundTrip(): void
    {
        $req = new \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement(
            requiredVendors: ['NVIDIA'],
            requiredDeviceKinds: [DeviceKind::Dgpu],
            requiredBackends: ['CUDA'],
            requiredFeatures: ['AV1_NVENC'],
            requiredAnyFeatures: ['hevc_nvenc', 'hevc_amf'],
            preferredFeatures: ['fp8'],
            preferredVendors: ['nvidia'],
            requiredOsEnvs: [OsEnvironment::Windows, OsEnvironment::LinuxNative],
            minMemoryBytes: 8_589_934_592,
            allowDegradedLocalFallback: false,
        );
        self::assertFalse($req->isEmpty());
        self::assertTrue((new \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement())->isEmpty());
        self::assertSame($req->toArray(), \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::fromArray($req->toArray())->toArray());

        self::assertSame('nvidia', \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::normalizeVendor('NVIDIA Corporation'));
        self::assertSame('amd', \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::normalizeVendor('Advanced Micro Devices'));
        self::assertSame('intel', \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::normalizeVendor('Intel(R) AI Boost'));
        self::assertSame('qualcomm', \Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::normalizeVendor('Adreno 750'));
        self::assertTrue(\Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::vendorMatches('GeForce', 'RTX 4090', 'nvidia'));
        self::assertTrue(\Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::vendorMatches('unknown', 'Radeon RX 7900 XTX', 'amd'));
        self::assertFalse(\Valgorithms\Rigmesh\Protocol\Dto\CapabilityRequirement::vendorMatches('Intel', 'Iris Xe', 'nvidia'));

        $device = new DeviceInfo(
            id: 'GPU.0',
            kind: DeviceKind::Dgpu,
            name: 'NVIDIA GeForce RTX 4090',
            backend: 'CUDA',
            vendor: 'NVIDIA',
            memoryBytes: 25_769_803_776,
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
            metadata: [
                'encoders' => ['AV1_NVENC', 'hevc_nvenc'],
                'features' => ['FP8'],
            ],
        );

        $profile = new \Valgorithms\Rigmesh\Protocol\Dto\NodeCapabilityProfile(
            peerId: 'peer_rtx',
            label: 'desktop-rig',
            osEnv: OsEnvironment::Windows,
            devices: [$device],
            features: ['TensorRT'],
            offeredScopes: [CapabilityScope::Observe, CapabilityScope::Compute],
            healthy: true,
            isLocal: false,
            estimatedRttMs: 4.5,
            availableRamBytes: 34_359_738_368,
            provenance: Provenance::Measured,
        );
        self::assertSame($profile->toArray(), \Valgorithms\Rigmesh\Protocol\Dto\NodeCapabilityProfile::fromArray($profile->toArray())->toArray());
        $allFeatures = $profile->allFeatures();
        self::assertContains('tensorrt', $allFeatures);
        self::assertContains('cuda', $allFeatures);
        self::assertContains('av1_nvenc', $allFeatures);
        self::assertContains('hevc_nvenc', $allFeatures);
        self::assertContains('fp8', $allFeatures);

        $match = new \Valgorithms\Rigmesh\Protocol\Dto\CapabilityMatchResult(
            peerId: 'peer_rtx',
            capable: true,
            isLocal: false,
            matchedDeviceIds: ['GPU.0'],
            missingRequirements: [],
            preferenceScore: 25,
            estimatedRttMs: 4.5,
            provenance: Provenance::Measured,
        );
        self::assertSame($match->toArray(), \Valgorithms\Rigmesh\Protocol\Dto\CapabilityMatchResult::fromArray($match->toArray())->toArray());

        $spec = new WorkloadSpec('video.av1_encode', '1.0', 'raw-frame', 'av1', 30.0, 0.02, false, false, null, $req);
        $restoredSpec = WorkloadSpec::fromArray($spec->toArray());
        self::assertSame($spec->toArray(), $restoredSpec->toArray());
        self::assertNotNull($restoredSpec->capabilityRequirement);
        self::assertSame(['AV1_NVENC'], $restoredSpec->capabilityRequirement->requiredFeatures);
    }
}

