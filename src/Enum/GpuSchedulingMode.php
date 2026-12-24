<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum GpuSchedulingMode: string
{
    case BestSingleLiveSwitch = 'best_single_live_switch';
    case ParallelMultiGpu = 'parallel_multi_gpu';
    case LatencyGuardedGraphics = 'latency_guarded_graphics';
    case LocalOnly = 'local_only';
}
