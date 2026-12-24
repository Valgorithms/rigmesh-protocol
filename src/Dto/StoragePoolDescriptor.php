<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class StoragePoolDescriptor
{
    /**
     * @param list<StorageShareDescriptor> $members
     */
    public function __construct(
        public string $poolId,
        public string $displayName,
        public int $totalCapacityBytes,
        public int $usedBytes,
        public int $availableBytes,
        public int $replicationFactor = 1,
        public int $chunkCount = 0,
        public int $objectCount = 0,
        public array $members = [],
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
            'total_capacity_bytes' => $this->totalCapacityBytes,
            'used_bytes' => $this->usedBytes,
            'available_bytes' => $this->availableBytes,
            'replication_factor' => $this->replicationFactor,
            'chunk_count' => $this->chunkCount,
            'object_count' => $this->objectCount,
            'members' => array_map(static fn (StorageShareDescriptor $m): array => $m->toArray(), $this->members),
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
                    $members[] = StorageShareDescriptor::fromArray($row);
                }
            }
        }

        return new self(
            poolId: (string) ($data['pool_id'] ?? ''),
            displayName: (string) ($data['display_name'] ?? ''),
            totalCapacityBytes: (int) ($data['total_capacity_bytes'] ?? 0),
            usedBytes: (int) ($data['used_bytes'] ?? 0),
            availableBytes: (int) ($data['available_bytes'] ?? 0),
            replicationFactor: (int) ($data['replication_factor'] ?? 1),
            chunkCount: (int) ($data['chunk_count'] ?? 0),
            objectCount: (int) ($data['object_count'] ?? 0),
            members: $members,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }
}
