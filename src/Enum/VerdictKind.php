<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum VerdictKind: string
{
    case Benefits = 'benefits';
    case DoesNotBenefit = 'does_not_benefit';
    case Unknown = 'unknown';
}
