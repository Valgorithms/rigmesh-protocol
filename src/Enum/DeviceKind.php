<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum DeviceKind: string
{
    case Cpu = 'cpu';
    case Igpu = 'igpu';
    case Dgpu = 'dgpu';
    case Npu = 'npu';
    case Audio = 'audio';
    case VirtualPool = 'virtual_pool';
    case Unknown = 'unknown';
}
