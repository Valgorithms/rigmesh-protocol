<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\GpuSchedulingMode;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class VirtualGpuPoolDescriptor
{
    /**
     * @param list<DeviceInfo> $members
     */
    public function __construct(
        public string $poolId,
        public string $displayName,
        public int $aggregatedMemoryBytes,
        public string $activeBackendKey,
        public ?string $activePeerId = null,
        public GpuSchedulingMode $schedulingMode = GpuSchedulingMode::BestSingleLiveSwitch,
        public array $members = [],
        public int $liveSwitchCount = 0,
        public bool $supportsLiveSwitch = true,
        public bool $supportsRemoteStreamFallback = true,
        public Provenance $provenance = Provenance::Measured,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'pool_id' => $this->poolId,
            'display_name' => $this->displayName,
            'aggregated_memory_bytes' => $this->aggregatedMemoryBytes,
            'active_backend_key' => $this->activeBackendKey,
            'active_peer_id' => $this->activePeerId,
            'scheduling_mode' => $this->schedulingMode->value,
            'members' => array_map(static fn (DeviceInfo $d): array => $d->toArray(), $this->members),
            'live_switch_count' => $this->liveSwitchCount,
            'supports_live_switch' => $this->supportsLiveSwitch,
            'supports_remote_stream_fallback' => $this->supportsRemoteStreamFallback,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $members = [];
        $rawMembers = $data['members'] ?? [];
        if (is_array($rawMembers)) {
            foreach ($rawMembers as $row) {
                if (is_array($row)) {
                    $members[] = DeviceInfo::fromArray($row);
                }
            }
        }

        return new self(
            poolId: (string) ($data['pool_id'] ?? ''),
            displayName: (string) ($data['display_name'] ?? ''),
            aggregatedMemoryBytes: (int) ($data['aggregated_memory_bytes'] ?? 0),
            activeBackendKey: (string) ($data['active_backend_key'] ?? ''),
            activePeerId: isset($data['active_peer_id']) ? (string) $data['active_peer_id'] : null,
            schedulingMode: GpuSchedulingMode::tryFrom((string) ($data['scheduling_mode'] ?? 'best_single_live_switch'))
                ?? GpuSchedulingMode::BestSingleLiveSwitch,
            members: $members,
            liveSwitchCount: (int) ($data['live_switch_count'] ?? 0),
            supportsLiveSwitch: (bool) ($data['supports_live_switch'] ?? true),
            supportsRemoteStreamFallback: (bool) ($data['supports_remote_stream_fallback'] ?? true),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }
}
