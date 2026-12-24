<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class UpdateCheckResult
{
    public function __construct(
        public string $repository,
        public string $currentVersion,
        public ?string $latestVersion,
        public bool $updateAvailable,
        public string $status,
        public ?ReleaseInfo $release = null,
        public string $message = '',
        public Provenance $provenance = Provenance::Measured,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'repository' => $this->repository,
            'current_version' => $this->currentVersion,
            'latest_version' => $this->latestVersion,
            'update_available' => $this->updateAvailable,
            'status' => $this->status,
            'release' => $this->release?->toArray(),
            'message' => $this->message,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            repository: (string) ($data['repository'] ?? ''),
            currentVersion: (string) ($data['current_version'] ?? ''),
            latestVersion: isset($data['latest_version']) ? (string) $data['latest_version'] : null,
            updateAvailable: (bool) ($data['update_available'] ?? false),
            status: (string) ($data['status'] ?? 'unknown'),
            release: isset($data['release']) && is_array($data['release']) ? ReleaseInfo::fromArray($data['release']) : null,
            message: (string) ($data['message'] ?? ''),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
