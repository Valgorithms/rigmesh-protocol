<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

enum JobState: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Canceled = 'canceled';
    case TimedOut = 'timed_out';

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Succeeded, self::Failed, self::Canceled, self::TimedOut => true,
            self::Queued, self::Running => false,
        };
    }
}
