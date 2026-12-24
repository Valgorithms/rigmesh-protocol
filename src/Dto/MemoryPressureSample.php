<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class MemoryPressureSample
{
    public function __construct(
        public int $totalHostRamBytes,
        public int $freeHostRamBytes,
        public float $freeHostRamPercent,
        public int $allocatedPoolBytes,
        public bool $underPressure,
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
            'total_host_ram_bytes' => $this->totalHostRamBytes,
            'free_host_ram_bytes' => $this->freeHostRamBytes,
            'free_host_ram_percent' => $this->freeHostRamPercent,
            'allocated_pool_bytes' => $this->allocatedPoolBytes,
            'under_pressure' => $this->underPressure,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            totalHostRamBytes: (int) ($data['total_host_ram_bytes'] ?? 0),
            freeHostRamBytes: (int) ($data['free_host_ram_bytes'] ?? 0),
            freeHostRamPercent: (float) ($data['free_host_ram_percent'] ?? 0.0),
            allocatedPoolBytes: (int) ($data['allocated_pool_bytes'] ?? 0),
            underPressure: (bool) ($data['under_pressure'] ?? false),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }
}
