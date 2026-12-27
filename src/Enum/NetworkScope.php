<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum NetworkScope: string
{
    case Loopback = 'loopback';
    case Bluetooth = 'bluetooth';
    case Lan = 'lan';
    case WanDirect = 'wan_direct';
    case WanRelayed = 'wan_relayed';
}
