<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum Provenance: string
{
    case Measured = 'measured';
    case Simulated = 'simulated';
    case Untested = 'untested';
}
