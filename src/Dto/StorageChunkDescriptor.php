<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

final readonly class StorageChunkDescriptor
{
    /**
     * @param list<string> $replicaPeerIds
     */
    public function __construct(
        public string $chunkId,
        public int $offsetBytes,
        public int $lengthBytes,
        public string $sha256,
        public array $replicaPeerIds = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'chunk_id' => $this->chunkId,
            'offset_bytes' => $this->offsetBytes,
            'length_bytes' => $this->lengthBytes,
            'sha256' => $this->sha256,
            'replica_peer_ids' => $this->replicaPeerIds,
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
            chunkId: (string) ($data['chunk_id'] ?? ''),
            offsetBytes: (int) ($data['offset_bytes'] ?? 0),
            lengthBytes: (int) ($data['length_bytes'] ?? 0),
            sha256: (string) ($data['sha256'] ?? ''),
            replicaPeerIds: $replicas,
        );
    }
}
