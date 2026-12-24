<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum CapabilityScope: string
{
    case Observe = 'observe';
    case Compute = 'compute';
    case Lifecycle = 'lifecycle';
    case EnvManage = 'env_manage';
    case Control = 'control';
    case StorageRead = 'storage_read';
    case StorageWrite = 'storage_write';
    case StorageDelete = 'storage_delete';
    case RamPoolRead = 'ram_pool_read';
    case RamPoolWrite = 'ram_pool_write';
}
