<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum StorageShareMode: string
{
    case ReadOnly = 'read_only';
    case ReadWrite = 'read_write';
    case AppendOnly = 'append_only';
}
