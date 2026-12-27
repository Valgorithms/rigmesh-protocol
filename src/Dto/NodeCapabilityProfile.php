<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\HostDomain;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Sanitized capability advertisement for one local or remote rigmesh peer.
 */
final readonly class NodeCapabilityProfile
{
    /**
     * @param list<DeviceInfo> $devices
     * @param list<string> $features
     * @param list<CapabilityScope> $offeredScopes
     */
    public function __construct(
        public string $peerId,
        public string $label = '',
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
        public array $devices = [],
        public array $features = [],
        public array $offeredScopes = [CapabilityScope::Compute],
        public bool $healthy = true,
        public bool $isLocal = false,
        public ?float $estimatedRttMs = null,
        public ?int $availableRamBytes = null,
        public Provenance $provenance = Provenance::Untested,
        public ?string $hostDomain = null,
    ) {
    }

    /**
     * Return deduplicated normalized features from top-level features, device backends,
     * and metadata string lists under features, capabilities, or encoders.
     *
     * @return list<string>
     */
    public function allFeatures(): array
    {
        $set = [];
        $add = static function (string $value) use (&$set): void {
            $norm = CapabilityRequirement::normalizeToken($value);
            if ($norm !== '') {
                $set[$norm] = true;
            }
        };

        foreach ($this->features as $feature) {
            $add($feature);
        }

        foreach ($this->devices as $device) {
            $add($device->backend);
            foreach (['features', 'capabilities', 'encoders'] as $metaKey) {
                $rawList = $device->metadata[$metaKey] ?? null;
                if (is_array($rawList)) {
                    foreach ($rawList as $item) {
                        if (is_string($item)) {
                            $add($item);
                        }
                    }
                }
            }
        }

        return array_keys($set);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'peer_id' => $this->peerId,
            'label' => $this->label,
            'os_env' => $this->osEnv->value,
            'devices' => array_map(static fn (DeviceInfo $d): array => $d->toArray(), $this->devices),
            'features' => array_values($this->features),
            'offered_scopes' => array_map(static fn (CapabilityScope $s): string => $s->value, $this->offeredScopes),
            'healthy' => $this->healthy,
            'is_local' => $this->isLocal,
            'estimated_rtt_ms' => $this->estimatedRttMs,
            'available_ram_bytes' => $this->availableRamBytes,
            'provenance' => $this->provenance->value,
            'host_domain' => $this->hostDomain,
        ];

        /** @var array<string, mixed> */
        return PrivacySanitizer::sanitizeArray($payload);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $devices = [];
        if (isset($data['devices']) && is_array($data['devices'])) {
            foreach ($data['devices'] as $rawDev) {
                if (is_array($rawDev)) {
                    $devices[] = DeviceInfo::fromArray($rawDev);
                }
            }
        }

        $features = [];
        if (isset($data['features']) && is_array($data['features'])) {
            foreach ($data['features'] as $rawFeat) {
                $trimmed = trim((string) $rawFeat);
                if ($trimmed !== '') {
                    $features[] = $trimmed;
                }
            }
        }

        $scopes = [];
        if (isset($data['offered_scopes']) && is_array($data['offered_scopes'])) {
            foreach ($data['offered_scopes'] as $rawScope) {
                $parsed = CapabilityScope::tryFrom((string) $rawScope);
                if ($parsed !== null) {
                    $scopes[] = $parsed;
                }
            }
        }

        return new self(
            peerId: (string) ($data['peer_id'] ?? ''),
            label: (string) ($data['label'] ?? ''),
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
            devices: $devices,
            features: $features,
            offeredScopes: $scopes !== [] ? $scopes : [CapabilityScope::Compute],
            healthy: (bool) ($data['healthy'] ?? true),
            isLocal: (bool) ($data['is_local'] ?? false),
            estimatedRttMs: isset($data['estimated_rtt_ms']) ? (float) $data['estimated_rtt_ms'] : null,
            availableRamBytes: isset($data['available_ram_bytes']) ? (int) $data['available_ram_bytes'] : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            hostDomain: is_string($data['host_domain'] ?? null) ? HostDomain::normalize($data['host_domain']) : null,
        );
    }
}
