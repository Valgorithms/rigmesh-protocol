<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

final readonly class RamPageDescriptor
{
    /**
     * @param list<string> $replicaPeerIds
     */
    public function __construct(
        public string $regionId,
        public int $pageIndex,
        public int $rawSizeBytes,
        public int $storedSizeBytes,
        public bool $compressed,
        public string $sha256,
        public int $version,
        public array $replicaPeerIds = [],
        public bool $spilledLocally = false,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'region_id' => $this->regionId,
            'page_index' => $this->pageIndex,
            'raw_size_bytes' => $this->rawSizeBytes,
            'stored_size_bytes' => $this->storedSizeBytes,
            'compressed' => $this->compressed,
            'sha256' => $this->sha256,
            'version' => $this->version,
            'replica_peer_ids' => $this->replicaPeerIds,
            'spilled_locally' => $this->spilledLocally,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $replicas = [];
        $rawReplicas = $data['replica_peer_ids'] ?? [];
        if (is_array($rawReplicas)) {
            foreach ($rawReplicas as $peerId) {
                $replicas[] = (string) $peerId;
            }
        }

        return new self(
            regionId: (string) ($data['region_id'] ?? ''),
            pageIndex: (int) ($data['page_index'] ?? 0),
            rawSizeBytes: (int) ($data['raw_size_bytes'] ?? 0),
            storedSizeBytes: (int) ($data['stored_size_bytes'] ?? 0),
            compressed: (bool) ($data['compressed'] ?? false),
            sha256: (string) ($data['sha256'] ?? ''),
            version: (int) ($data['version'] ?? 1),
            replicaPeerIds: $replicas,
            spilledLocally: (bool) ($data['spilled_locally'] ?? false),
        );
    }
}
