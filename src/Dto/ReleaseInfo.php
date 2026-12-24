<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

final readonly class ReleaseInfo
{
    public function __construct(
        public string $repository,
        public string $tagName,
        public string $version,
        public ?string $assetName = null,
        public ?string $assetUrl = null,
        public ?string $sha256 = null,
        public ?string $releaseUrl = null,
        public bool $prerelease = false,
        public ?string $publishedAt = null,
        public ?string $notes = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'repository' => $this->repository,
            'tag_name' => $this->tagName,
            'version' => $this->version,
            'asset_name' => $this->assetName,
            'asset_url' => $this->assetUrl,
            'sha256' => $this->sha256,
            'release_url' => $this->releaseUrl,
            'prerelease' => $this->prerelease,
            'published_at' => $this->publishedAt,
            'notes' => $this->notes,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            repository: (string) ($data['repository'] ?? ''),
            tagName: (string) ($data['tag_name'] ?? ''),
            version: (string) ($data['version'] ?? ''),
            assetName: isset($data['asset_name']) ? (string) $data['asset_name'] : null,
            assetUrl: isset($data['asset_url']) ? (string) $data['asset_url'] : null,
            sha256: isset($data['sha256']) ? (string) $data['sha256'] : null,
            releaseUrl: isset($data['release_url']) ? (string) $data['release_url'] : null,
            prerelease: (bool) ($data['prerelease'] ?? false),
            publishedAt: isset($data['published_at']) ? (string) $data['published_at'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
        );
    }
}
