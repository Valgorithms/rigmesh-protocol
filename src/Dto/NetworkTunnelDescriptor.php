<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\CipherSuite;
use Valgorithms\Rigmesh\Protocol\Enum\NetworkPathKind;
use Valgorithms\Rigmesh\Protocol\Enum\NetworkRouteKind;
use Valgorithms\Rigmesh\Protocol\Enum\ProxyProtocol;
use Valgorithms\Rigmesh\Protocol\Enum\TrafficProfile;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Public-safe status descriptor of an active client-side tunnel or loopback proxy listener.
 */
final readonly class NetworkTunnelDescriptor
{
    public function __construct(
        public string $tunnelId,
        public NetworkRouteKind $kind,
        public int $localPort,
        public string $remotePeerId,
        public ?ProxyProtocol $proxyProtocol = null,
        public ?string $routeId = null,
        public CipherSuite $cipherSuite = CipherSuite::XChaCha20Poly1305,
        public TrafficProfile $trafficProfile = TrafficProfile::Auto,
        public NetworkPathKind $activePathKind = NetworkPathKind::DirectLanTcp,
        public int $failoverCount = 0,
        public int $activeStreams = 0,
        public int $bytesTx = 0,
        public int $bytesRx = 0,
        public int $createdUnix = 0,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'tunnel_id' => PrivacySanitizer::sanitizeString($this->tunnelId),
            'kind' => $this->kind->value,
            'local_port' => max(0, min(65535, $this->localPort)),
            'remote_peer_id' => PrivacySanitizer::sanitizeString($this->remotePeerId),
            'proxy_protocol' => $this->proxyProtocol?->value,
            'route_id' => $this->routeId !== null ? PrivacySanitizer::sanitizeString($this->routeId) : null,
            'cipher_suite' => $this->cipherSuite->value,
            'traffic_profile' => $this->trafficProfile->value,
            'active_path_kind' => $this->activePathKind->value,
            'failover_count' => max(0, $this->failoverCount),
            'active_streams' => max(0, $this->activeStreams),
            'bytes_tx' => max(0, $this->bytesTx),
            'bytes_rx' => max(0, $this->bytesRx),
            'created_unix' => max(0, $this->createdUnix),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            tunnelId: PrivacySanitizer::sanitizeString((string) ($data['tunnel_id'] ?? '')),
            kind: NetworkRouteKind::tryFrom((string) ($data['kind'] ?? 'loopback')) ?? NetworkRouteKind::Loopback,
            localPort: max(0, min(65535, (int) ($data['local_port'] ?? 0))),
            remotePeerId: PrivacySanitizer::sanitizeString((string) ($data['remote_peer_id'] ?? '')),
            proxyProtocol: isset($data['proxy_protocol']) ? ProxyProtocol::tryFrom((string) $data['proxy_protocol']) : null,
            routeId: isset($data['route_id']) ? PrivacySanitizer::sanitizeString((string) $data['route_id']) : null,
            cipherSuite: CipherSuite::tryFrom((string) ($data['cipher_suite'] ?? 'xchacha20-poly1305')) ?? CipherSuite::XChaCha20Poly1305,
            trafficProfile: TrafficProfile::tryFrom((string) ($data['traffic_profile'] ?? 'auto')) ?? TrafficProfile::Auto,
            activePathKind: NetworkPathKind::tryFrom((string) ($data['active_path_kind'] ?? 'direct_lan_tcp')) ?? NetworkPathKind::DirectLanTcp,
            failoverCount: max(0, (int) ($data['failover_count'] ?? 0)),
            activeStreams: max(0, (int) ($data['active_streams'] ?? 0)),
            bytesTx: max(0, (int) ($data['bytes_tx'] ?? 0)),
            bytesRx: max(0, (int) ($data['bytes_rx'] ?? 0)),
            createdUnix: max(0, (int) ($data['created_unix'] ?? 0)),
        );
    }
}
