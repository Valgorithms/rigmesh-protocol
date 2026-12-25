<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

/**
 * Local loopback proxy protocol exposed to applications on the client device.
 */
enum ProxyProtocol: string
{
    case Socks5 = 'socks5';
    case HttpConnect = 'http_connect';
}
