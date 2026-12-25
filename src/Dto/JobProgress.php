<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use InvalidArgumentException;
use Valgorithms\Rigmesh\Protocol\Enum\JobState;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Incremental progress and heartbeat update emitted for an active job.
 */
final readonly class JobProgress
{
    public const int MAX_ID_BYTES = 128;
    public const int MAX_LOG_LINE_BYTES = 1024;

    public string $jobId;
    public ?string $logLine;

    public function __construct(
        string $jobId,
        public JobState $state = JobState::Running,
        public ?float $progressPct = null,
        ?string $logLine = null,
        public int $heartbeatUnix = 0,
    ) {
        $trimmedId = trim($jobId);
        if ($trimmedId === '') {
            throw new InvalidArgumentException('Field jobId must be a non-empty string.');
        }
        if (strlen($trimmedId) > self::MAX_ID_BYTES) {
            throw new InvalidArgumentException('Field jobId exceeds ' . self::MAX_ID_BYTES . ' bytes.');
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmedId) === 1) {
            throw new InvalidArgumentException('Field jobId contains control characters.');
        }
        $this->jobId = PrivacySanitizer::sanitizeString($trimmedId);

        if ($progressPct !== null) {
            if (!is_finite($progressPct) || $progressPct < 0.0 || $progressPct > 100.0) {
                throw new InvalidArgumentException('Field progressPct must be finite and between 0.0 and 100.0.');
            }
        }

        if ($heartbeatUnix < 0) {
            throw new InvalidArgumentException("Field heartbeatUnix must be non-negative: {$heartbeatUnix}.");
        }

        $this->logLine = $logLine !== null ? self::sanitizeLogLine($logLine) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'job_id' => $this->jobId,
            'state' => $this->state->value,
            'progress_pct' => $this->progressPct,
            'log_line' => $this->logLine,
            'heartbeat_unix' => $this->heartbeatUnix,
        ];

        /** @var array<string, mixed> */
        return PrivacySanitizer::sanitizeArray($payload);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!array_key_exists('job_id', $data) || !is_string($data['job_id'])) {
            throw new InvalidArgumentException('Field job_id must be a string.');
        }

        $rawState = $data['state'] ?? JobState::Running->value;
        if (!is_string($rawState)) {
            throw new InvalidArgumentException('Field state must be a string.');
        }
        $state = JobState::tryFrom($rawState);
        if ($state === null) {
            throw new InvalidArgumentException("Invalid job state: {$rawState}.");
        }

        $progressPct = null;
        if (array_key_exists('progress_pct', $data) && $data['progress_pct'] !== null) {
            $rawPct = $data['progress_pct'];
            if (!is_int($rawPct) && !is_float($rawPct)) {
                throw new InvalidArgumentException('Field progress_pct must be numeric or null.');
            }
            $progressPct = (float) $rawPct;
        }

        $logLine = null;
        if (array_key_exists('log_line', $data) && $data['log_line'] !== null) {
            if (!is_string($data['log_line'])) {
                throw new InvalidArgumentException('Field log_line must be a string or null.');
            }
            $logLine = $data['log_line'];
        }

        $heartbeatUnix = 0;
        if (array_key_exists('heartbeat_unix', $data)) {
            if (!is_int($data['heartbeat_unix'])) {
                throw new InvalidArgumentException('Field heartbeat_unix must be an integer.');
            }
            $heartbeatUnix = $data['heartbeat_unix'];
        }

        return new self(
            jobId: $data['job_id'],
            state: $state,
            progressPct: $progressPct,
            logLine: $logLine,
            heartbeatUnix: $heartbeatUnix,
        );
    }

    private static function sanitizeLogLine(string $logLine): string
    {
        $cleaned = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $logLine);
        $sanitized = trim(PrivacySanitizer::sanitizeString($cleaned));

        if (strlen($sanitized) <= self::MAX_LOG_LINE_BYTES) {
            return $sanitized;
        }

        $slice = substr($sanitized, 0, self::MAX_LOG_LINE_BYTES);
        $len = strlen($slice);
        while ($len > 0 && (ord($slice[$len - 1]) & 0xC0) === 0x80) {
            $len--;
        }
        if ($len > 0) {
            $lead = ord($slice[$len - 1]);
            $expected = match (true) {
                ($lead & 0x80) === 0x00 => 1,
                ($lead & 0xE0) === 0xC0 => 2,
                ($lead & 0xF0) === 0xE0 => 3,
                ($lead & 0xF8) === 0xF0 => 4,
                default => 0,
            };
            if ($expected > 1 && strlen($slice) - ($len - 1) < $expected) {
                $len--;
            }
        }

        return substr($slice, 0, $len);
    }
}
