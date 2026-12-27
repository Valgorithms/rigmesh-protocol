<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Tests;

use PHPUnit\Framework\TestCase;
use Valgorithms\Rigmesh\Protocol\Dto\NetworkExitDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\NetworkRouteDescriptor;
use Valgorithms\Rigmesh\Protocol\Dto\NetworkTunnelDescriptor;
use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\CipherSuite;
use Valgorithms\Rigmesh\Protocol\Enum\NetworkPathKind;
use Valgorithms\Rigmesh\Protocol\Enum\NetworkRouteKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\ProxyProtocol;
use Valgorithms\Rigmesh\Protocol\Enum\TrafficProfile;

final class NetworkProtocolTest extends TestCase
{
    public function testNetworkCapabilityScopesAndEnumsExist(): void
    {
        self::assertSame('net_observe', CapabilityScope::NetObserve->value);
        self::assertSame('net_tunnel_loopback', CapabilityScope::NetTunnelLoopback->value);
        self::assertSame('net_lan_forward', CapabilityScope::NetLanForward->value);
        self::assertSame('net_internet_proxy', CapabilityScope::NetInternetProxy->value);
        self::assertSame('net_vpn_exit', CapabilityScope::NetVpnExit->value);

        self::assertSame('xchacha20-poly1305', CipherSuite::XChaCha20Poly1305->value);
        self::assertSame('aes-256-gcm', CipherSuite::Aes256Gcm->value);
        self::assertSame('aegis-256', CipherSuite::Aegis256->value);

        self::assertSame('public_wifi', TrafficProfile::PublicWifi->value);
        self::assertSame('strict_firewall', TrafficProfile::StrictFirewall->value);
        self::assertSame('cellular_metered', TrafficProfile::CellularMetered->value);
        self::assertSame('bluetooth', TrafficProfile::Bluetooth->value);
        self::assertSame('bluetooth_pan', NetworkPathKind::BluetoothPan->value);
        self::assertSame('bluetooth_rfcomm', NetworkPathKind::BluetoothRfcomm->value);
        self::assertSame('blind_relay_tls', NetworkPathKind::BlindRelayTls->value);
        self::assertSame('socks5', ProxyProtocol::Socks5->value);
        self::assertSame('http_connect', ProxyProtocol::HttpConnect->value);
    }

    public function testNetworkRouteDescriptorRoundTripAndSanitization(): void
    {
        $desc = new NetworkRouteDescriptor(
            routeId: 'lan-printer-ipp',
            displayName: 'Printer at 192.168.1.44',
            kind: NetworkRouteKind::LanForward,
            transport: 'TCP',
            port: 631,
            peerId: 'peer-home-01',
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
        );

        $arr = $desc->toArray();
        self::assertStringNotContainsString('192.168.1.44', (string) $arr['display_name']);
        self::assertSame('tcp', $arr['transport']);
        self::assertSame(631, $arr['port']);

        $restored = NetworkRouteDescriptor::fromArray($arr);
        self::assertSame($arr, $restored->toArray());
    }

    public function testNetworkExitDescriptorRoundTrip(): void
    {
        $desc = new NetworkExitDescriptor(
            peerId: 'peer-exit-01',
            loopbackTunnelEnabled: true,
            lanForwardEnabled: true,
            internetProxyEnabled: true,
            vpnExitEnabled: false,
            supportedCiphers: [CipherSuite::Aegis256, CipherSuite::Aes256Gcm, CipherSuite::XChaCha20Poly1305],
            supportedPaths: [NetworkPathKind::DirectLanTcp, NetworkPathKind::TlsTcp, NetworkPathKind::BlindRelayTls],
            defaultProfile: TrafficProfile::PublicWifi,
            maxBitrateKbps: 25_000,
            maxConcurrentStreams: 64,
            activeStreams: 3,
            onBattery: true,
            onMeteredNetwork: true,
            provenance: Provenance::Simulated,
            osEnv: OsEnvironment::Android,
        );

        $restored = NetworkExitDescriptor::fromArray($desc->toArray());
        self::assertSame($desc->toArray(), $restored->toArray());
        self::assertSame(
            [CipherSuite::Aegis256, CipherSuite::Aes256Gcm, CipherSuite::XChaCha20Poly1305],
            $restored->supportedCiphers
        );
        self::assertSame(TrafficProfile::PublicWifi, $restored->defaultProfile);
    }

    public function testNetworkTunnelDescriptorRoundTrip(): void
    {
        $desc = new NetworkTunnelDescriptor(
            tunnelId: 'net-tun-01',
            kind: NetworkRouteKind::InternetProxy,
            localPort: 10808,
            remotePeerId: 'peer-home-01',
            proxyProtocol: ProxyProtocol::Socks5,
            routeId: null,
            cipherSuite: CipherSuite::Aes256Gcm,
            trafficProfile: TrafficProfile::StrictFirewall,
            activePathKind: NetworkPathKind::TlsTcp,
            failoverCount: 2,
            activeStreams: 4,
            bytesTx: 120_000,
            bytesRx: 850_000,
            createdUnix: 1_766_000_000,
        );

        $restored = NetworkTunnelDescriptor::fromArray($desc->toArray());
        self::assertSame($desc->toArray(), $restored->toArray());
        self::assertSame(ProxyProtocol::Socks5, $restored->proxyProtocol);
        self::assertSame(NetworkPathKind::TlsTcp, $restored->activePathKind);
        self::assertSame(2, $restored->failoverCount);
    }

    public function testBluetoothNetworkDescriptorsRoundTrip(): void
    {
        $exit = new NetworkExitDescriptor(
            peerId: 'peer-bt-exit',
            loopbackTunnelEnabled: true,
            lanForwardEnabled: false,
            internetProxyEnabled: false,
            vpnExitEnabled: false,
            supportedPaths: [NetworkPathKind::BluetoothPan, NetworkPathKind::BluetoothRfcomm],
            defaultProfile: TrafficProfile::Bluetooth,
            provenance: Provenance::Measured,
            osEnv: OsEnvironment::Windows,
        );
        $restoredExit = NetworkExitDescriptor::fromArray($exit->toArray());
        self::assertSame($exit->toArray(), $restoredExit->toArray());
        self::assertSame([NetworkPathKind::BluetoothPan, NetworkPathKind::BluetoothRfcomm], $restoredExit->supportedPaths);
        self::assertSame(TrafficProfile::Bluetooth, $restoredExit->defaultProfile);

        $tunnel = new NetworkTunnelDescriptor(
            tunnelId: 'net-bt-01',
            kind: NetworkRouteKind::Loopback,
            localPort: 10820,
            remotePeerId: 'peer-bt-exit',
            trafficProfile: TrafficProfile::Bluetooth,
            activePathKind: NetworkPathKind::BluetoothRfcomm,
        );
        $restoredTunnel = NetworkTunnelDescriptor::fromArray($tunnel->toArray());
        self::assertSame($tunnel->toArray(), $restoredTunnel->toArray());
        self::assertSame(TrafficProfile::Bluetooth, $restoredTunnel->trafficProfile);
        self::assertSame(NetworkPathKind::BluetoothRfcomm, $restoredTunnel->activePathKind);
    }
}
