<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\HostDomain;

final readonly class RamSlabDescriptor
{
    public function __construct(
        public string $slabId,
        public string $displayName,
        public int $capacityBytes,
        public int $usedBytes,
        public int $availableBytes,
        public int $pageSizeBytes = 4_096,
        public int $pageCount = 0,
        public bool $compressionEnabled = true,
        public bool $underPressure = false,
        public ?string $peerId = null,
        public Provenance $provenance = Provenance::Measured,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
        public ?string $hostDomain = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'slab_id' => $this->slabId,
            'display_name' => $this->displayName,
            'capacity_bytes' => $this->capacityBytes,
            'used_bytes' => $this->usedBytes,
            'available_bytes' => $this->availableBytes,
            'page_size_bytes' => $this->pageSizeBytes,
            'page_count' => $this->pageCount,
            'compression_enabled' => $this->compressionEnabled,
            'under_pressure' => $this->underPressure,
            'peer_id' => $this->peerId,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
            'host_domain' => $this->hostDomain,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            slabId: (string) ($data['slab_id'] ?? ''),
            displayName: (string) ($data['display_name'] ?? ''),
            capacityBytes: (int) ($data['capacity_bytes'] ?? 0),
            usedBytes: (int) ($data['used_bytes'] ?? 0),
            availableBytes: (int) ($data['available_bytes'] ?? 0),
            pageSizeBytes: (int) ($data['page_size_bytes'] ?? 4_096),
            pageCount: (int) ($data['page_count'] ?? 0),
            compressionEnabled: (bool) ($data['compression_enabled'] ?? true),
            underPressure: (bool) ($data['under_pressure'] ?? false),
            peerId: isset($data['peer_id']) ? (string) $data['peer_id'] : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
            hostDomain: is_string($data['host_domain'] ?? null) ? HostDomain::normalize($data['host_domain']) : null,
        );
    }
}
