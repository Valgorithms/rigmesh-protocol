<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\CipherSuite;
use Valgorithms\Rigmesh\Protocol\Enum\NetworkPathKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\TrafficProfile;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Public-safe descriptor of a peer's network-sharing and exit-node capabilities.
 */
final readonly class NetworkExitDescriptor
{
    /**
     * @param list<CipherSuite> $supportedCiphers
     * @param list<NetworkPathKind> $supportedPaths
     */
    public function __construct(
        public string $peerId,
        public bool $loopbackTunnelEnabled = false,
        public bool $lanForwardEnabled = false,
        public bool $internetProxyEnabled = false,
        public bool $vpnExitEnabled = false,
        public array $supportedCiphers = [CipherSuite::XChaCha20Poly1305],
        public array $supportedPaths = [NetworkPathKind::DirectLanTcp],
        public TrafficProfile $defaultProfile = TrafficProfile::Auto,
        public int $maxBitrateKbps = 0,
        public int $maxConcurrentStreams = 0,
        public int $activeStreams = 0,
        public bool $onBattery = false,
        public bool $onMeteredNetwork = false,
        public Provenance $provenance = Provenance::Untested,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'peer_id' => PrivacySanitizer::sanitizeString($this->peerId),
            'loopback_tunnel_enabled' => $this->loopbackTunnelEnabled,
            'lan_forward_enabled' => $this->lanForwardEnabled,
            'internet_proxy_enabled' => $this->internetProxyEnabled,
            'vpn_exit_enabled' => $this->vpnExitEnabled,
            'supported_ciphers' => array_values(array_map(static fn (CipherSuite $c): string => $c->value, $this->supportedCiphers)),
            'supported_paths' => array_values(array_map(static fn (NetworkPathKind $p): string => $p->value, $this->supportedPaths)),
            'default_profile' => $this->defaultProfile->value,
            'max_bitrate_kbps' => max(0, $this->maxBitrateKbps),
            'max_concurrent_streams' => max(0, $this->maxConcurrentStreams),
            'active_streams' => max(0, $this->activeStreams),
            'on_battery' => $this->onBattery,
            'on_metered_network' => $this->onMeteredNetwork,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $ciphers = [];
        if (is_array($data['supported_ciphers'] ?? null)) {
            foreach ($data['supported_ciphers'] as $raw) {
                $parsed = CipherSuite::tryFrom((string) $raw);
                if ($parsed !== null && !in_array($parsed, $ciphers, true)) {
                    $ciphers[] = $parsed;
                }
            }
        }
        if ($ciphers === []) {
            $ciphers = [CipherSuite::XChaCha20Poly1305];
        }

        $paths = [];
        if (is_array($data['supported_paths'] ?? null)) {
            foreach ($data['supported_paths'] as $raw) {
                $parsed = NetworkPathKind::tryFrom((string) $raw);
                if ($parsed !== null && !in_array($parsed, $paths, true)) {
                    $paths[] = $parsed;
                }
            }
        }
        if ($paths === []) {
            $paths = [NetworkPathKind::DirectLanTcp];
        }

        return new self(
            peerId: PrivacySanitizer::sanitizeString((string) ($data['peer_id'] ?? '')),
            loopbackTunnelEnabled: (bool) ($data['loopback_tunnel_enabled'] ?? false),
            lanForwardEnabled: (bool) ($data['lan_forward_enabled'] ?? false),
            internetProxyEnabled: (bool) ($data['internet_proxy_enabled'] ?? false),
            vpnExitEnabled: (bool) ($data['vpn_exit_enabled'] ?? false),
            supportedCiphers: $ciphers,
            supportedPaths: $paths,
            defaultProfile: TrafficProfile::tryFrom((string) ($data['default_profile'] ?? 'auto')) ?? TrafficProfile::Auto,
            maxBitrateKbps: max(0, (int) ($data['max_bitrate_kbps'] ?? 0)),
            maxConcurrentStreams: max(0, (int) ($data['max_concurrent_streams'] ?? 0)),
            activeStreams: max(0, (int) ($data['active_streams'] ?? 0)),
            onBattery: (bool) ($data['on_battery'] ?? false),
            onMeteredNetwork: (bool) ($data['on_metered_network'] ?? false),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }
}
