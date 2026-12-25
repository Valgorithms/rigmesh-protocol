<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

/**
 * Classification of a shared network route exposed by a Rigmesh peer.
 */
enum NetworkRouteKind: string
{
    case Loopback = 'loopback';
    case LanForward = 'lan_forward';
    case InternetProxy = 'internet_proxy';
    case VpnExit = 'vpn_exit';
}
