<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\StorageEntryKind;

final readonly class StorageEntry
{
    public function __construct(
        public string $path,
        public StorageEntryKind $kind,
        public int $sizeBytes = 0,
        public int $modifiedAtUnix = 0,
        public ?string $sha256 = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'path' => $this->path,
            'kind' => $this->kind->value,
            'size_bytes' => $this->sizeBytes,
            'modified_at_unix' => $this->modifiedAtUnix,
            'sha256' => $this->sha256,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            path: (string) ($data['path'] ?? ''),
            kind: StorageEntryKind::tryFrom((string) ($data['kind'] ?? 'file')) ?? StorageEntryKind::File,
            sizeBytes: (int) ($data['size_bytes'] ?? 0),
            modifiedAtUnix: (int) ($data['modified_at_unix'] ?? 0),
            sha256: isset($data['sha256']) ? (string) $data['sha256'] : null,
        );
    }
}
