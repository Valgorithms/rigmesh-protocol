<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum RamEvictionPolicy: string
{
    case Lru = 'lru';
    case SpillToLocalDisk = 'spill_to_local_disk';
    case MigrateToPeer = 'migrate_to_peer';
}
