<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Tests;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Valgorithms\Rigmesh\Protocol\Dto\DeviceInfo;
use Valgorithms\Rigmesh\Protocol\Dto\NodeCapabilityProfile;
use Valgorithms\Rigmesh\Protocol\Dto\RamSlabDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\StorageShareDescriptor;
use Valgorithms\Rigmesh\Protocol\Enum\DeviceKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\StorageShareMode;
use Valgorithms\Rigmesh\Protocol\HostDomain;

final class HostDomainTest extends TestCase
{
    public function testNormalizeAndSame(): void
    {
        self::assertNull(HostDomain::normalize(null));
        self::assertNull(HostDomain::normalize(''));
        self::assertNull(HostDomain::normalize('   '));
        self::assertSame('host-alpha.01_a', HostDomain::normalize('  Host-Alpha.01_A  '));

        self::assertTrue(HostDomain::same('host-alpha', 'HOST-ALPHA'));
        self::assertFalse(HostDomain::same('host-alpha', 'host-beta'));
        self::assertFalse(HostDomain::same(null, null));
        self::assertFalse(HostDomain::same('', ''));
        self::assertFalse(HostDomain::same('host-alpha', null));

        self::assertSame('host-alpha', HostDomain::effectiveDomain('Host-Alpha', 'peer_1'));
        self::assertSame('peer:peer_1', HostDomain::effectiveDomain(null, 'peer_1'));
        self::assertSame('peer:peer_1', HostDomain::effectiveDomain('  ', 'peer_1'));
    }

    public function testNormalizeRejectsInvalidTokens(): void
    {
        foreach (['-leading-dash', '.leading-dot', 'has space', 'dir/sub', 'host:45120', 'a\\b', str_repeat('a', 65)] as $bad) {
            try {
                HostDomain::normalize($bad);
                self::fail("Expected InvalidArgumentException for '{$bad}'");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testDtosRoundTripHostDomainAndSurviveSanitizer(): void
    {
        $device = new DeviceInfo(
            id: 'GPU.0',
            kind: DeviceKind::Dgpu,
            name: 'Synthetic GPU',
            backend: 'vulkan',
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
            hostDomain: 'host-alpha',
        );
        $deviceArr = $device->toArray();
        $deviceArr['host_domain'] = '  Host-Alpha  ';
        $deviceDecoded = DeviceInfo::fromArray($deviceArr);
        self::assertSame('host-alpha', $deviceDecoded->hostDomain);
        self::assertNull(DeviceInfo::fromArray(array_diff_key($deviceArr, ['host_domain' => true]))->hostDomain);

        $profile = new NodeCapabilityProfile(
            peerId: 'peer_alpha',
            label: 'alpha',
            osEnv: OsEnvironment::Windows,
            devices: [$device],
            provenance: Provenance::Measured,
            hostDomain: 'host-alpha',
        );
        $profileArr = $profile->toArray();
        self::assertSame('host-alpha', $profileArr['host_domain']);
        self::assertSame('host-alpha', NodeCapabilityProfile::fromArray($profileArr)->hostDomain);

        $slab = new RamSlabDescriptor(
            slabId: 'slab-1',
            displayName: 'Slab 1',
            capacityBytes: 4096,
            usedBytes: 0,
            availableBytes: 4096,
            peerId: 'peer_alpha',
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
            hostDomain: 'host-alpha',
        );
        self::assertSame('host-alpha', RamSlabDescriptor::fromArray($slab->toArray())->hostDomain);

        $share = new StorageShareDescriptor(
            shareId: 'share-1',
            displayName: 'Share 1',
            mode: StorageShareMode::ReadWrite,
            quotaBytes: 8192,
            usedBytes: 0,
            availableBytes: 8192,
            peerId: 'peer_alpha',
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
            hostDomain: 'host-alpha',
        );
        self::assertSame('host-alpha', StorageShareDescriptor::fromArray($share->toArray())->hostDomain);
    }
}
