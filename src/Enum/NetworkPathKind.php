<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

/**
 * Ordered connectivity path kinds used for direct-first connection and public-network failover.
 */
enum NetworkPathKind: string
{
    case DirectLanTcp = 'direct_lan_tcp';
    case BluetoothPan = 'bluetooth_pan';
    case BluetoothRfcomm = 'bluetooth_rfcomm';
    case DirectWanUdp = 'direct_wan_udp';
    case DirectWanTcp = 'direct_wan_tcp';
    case TlsTcp = 'tls_tcp';
    case BlindRelayTcp = 'blind_relay_tcp';
    case BlindRelayTls = 'blind_relay_tls';
}
