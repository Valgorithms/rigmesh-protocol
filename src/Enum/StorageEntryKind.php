<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum StorageEntryKind: string
{
    case File = 'file';
    case Directory = 'directory';
}
