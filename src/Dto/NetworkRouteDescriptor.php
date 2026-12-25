<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\NetworkRouteKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Public-safe descriptor of an allowlisted service or LAN-peripheral route on a peer.
 * Intentionally excludes raw hostnames, SSIDs, and LAN IP addresses.
 */
final readonly class NetworkRouteDescriptor
{
    /** @var list<string> */
    public const array ALLOWED_TRANSPORTS = ['tcp', 'udp'];

    public function __construct(
        public string $routeId,
        public string $displayName,
        public NetworkRouteKind $kind,
        public string $transport = 'tcp',
        public int $port = 0,
        public ?string $peerId = null,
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
            'route_id' => PrivacySanitizer::sanitizeString($this->routeId),
            'display_name' => PrivacySanitizer::sanitizeString($this->displayName),
            'kind' => $this->kind->value,
            'transport' => self::normalizeTransport($this->transport),
            'port' => max(0, min(65535, $this->port)),
            'peer_id' => $this->peerId !== null ? PrivacySanitizer::sanitizeString($this->peerId) : null,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            routeId: PrivacySanitizer::sanitizeString((string) ($data['route_id'] ?? '')),
            displayName: PrivacySanitizer::sanitizeString((string) ($data['display_name'] ?? '')),
            kind: NetworkRouteKind::tryFrom((string) ($data['kind'] ?? 'loopback')) ?? NetworkRouteKind::Loopback,
            transport: self::normalizeTransport((string) ($data['transport'] ?? 'tcp')),
            port: max(0, min(65535, (int) ($data['port'] ?? 0))),
            peerId: isset($data['peer_id']) ? PrivacySanitizer::sanitizeString((string) $data['peer_id']) : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }

    private static function normalizeTransport(string $transport): string
    {
        $norm = strtolower(trim($transport));

        return in_array($norm, self::ALLOWED_TRANSPORTS, true) ? $norm : 'tcp';
    }
}
