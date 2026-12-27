<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\StorageShareMode;
use Valgorithms\Rigmesh\Protocol\HostDomain;

/**
 * Public-safe descriptor of a jailed storage share or chunk-pool member.
 * Intentionally excludes host absolute filesystem paths.
 */
final readonly class StorageShareDescriptor
{
    public function __construct(
        public string $shareId,
        public string $displayName,
        public StorageShareMode $mode = StorageShareMode::ReadOnly,
        public int $quotaBytes = 0,
        public int $usedBytes = 0,
        public int $availableBytes = 0,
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
            'share_id' => $this->shareId,
            'display_name' => $this->displayName,
            'mode' => $this->mode->value,
            'quota_bytes' => $this->quotaBytes,
            'used_bytes' => $this->usedBytes,
            'available_bytes' => $this->availableBytes,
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
            shareId: (string) ($data['share_id'] ?? ''),
            displayName: (string) ($data['display_name'] ?? ''),
            mode: StorageShareMode::tryFrom((string) ($data['mode'] ?? 'read_only')) ?? StorageShareMode::ReadOnly,
            quotaBytes: (int) ($data['quota_bytes'] ?? 0),
            usedBytes: (int) ($data['used_bytes'] ?? 0),
            availableBytes: (int) ($data['available_bytes'] ?? 0),
            peerId: isset($data['peer_id']) ? (string) $data['peer_id'] : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
            hostDomain: is_string($data['host_domain'] ?? null) ? HostDomain::normalize($data['host_domain']) : null,
        );
    }
}
