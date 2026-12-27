<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\DeviceKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\HostDomain;

final readonly class DeviceInfo
{
    /**
     * @param array<string, scalar|array<array-key, mixed>|null> $metadata
     */
    public function __construct(
        public string $id,
        public DeviceKind $kind,
        public string $name,
        public string $backend,
        public string $vendor = 'unknown',
        public ?string $driverVersion = null,
        public ?int $memoryBytes = null,
        public Provenance $provenance = Provenance::Measured,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
        public array $metadata = [],
        public ?string $hostDomain = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'name' => $this->name,
            'backend' => $this->backend,
            'vendor' => $this->vendor,
            'driver_version' => $this->driverVersion,
            'memory_bytes' => $this->memoryBytes,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
            'metadata' => $this->metadata,
            'host_domain' => $this->hostDomain,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            kind: DeviceKind::tryFrom((string) ($data['kind'] ?? 'unknown')) ?? DeviceKind::Unknown,
            name: (string) ($data['name'] ?? ''),
            backend: (string) ($data['backend'] ?? 'unknown'),
            vendor: (string) ($data['vendor'] ?? 'unknown'),
            driverVersion: isset($data['driver_version']) ? (string) $data['driver_version'] : null,
            memoryBytes: isset($data['memory_bytes']) ? (int) $data['memory_bytes'] : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
            metadata: is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
            hostDomain: is_string($data['host_domain'] ?? null) ? HostDomain::normalize($data['host_domain']) : null,
        );
    }
}
