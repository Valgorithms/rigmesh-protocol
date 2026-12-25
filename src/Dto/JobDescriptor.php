<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use InvalidArgumentException;
use Valgorithms\Rigmesh\Protocol\Enum\JobState;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Durable descriptor for a scheduled or executed remote/local rigmesh job.
 */
final readonly class JobDescriptor
{
    public const int MAX_ID_BYTES = 128;
    public const int MAX_ARTIFACT_REF_BYTES = 512;
    public const int MAX_ERROR_SUMMARY_BYTES = 1024;

    public string $jobId;
    public string $workloadId;
    public string $submittedPeerId;
    public ?string $workerPeerId;
    public ?string $artifactRef;
    public ?string $errorSummary;

    public function __construct(
        string $jobId,
        string $workloadId,
        public JobState $state = JobState::Queued,
        string $submittedPeerId = '',
        ?string $workerPeerId = null,
        public int $createdAtUnix = 0,
        public int $updatedAtUnix = 0,
        public int $timeoutSeconds = 300,
        public ?int $lastHeartbeatUnix = null,
        ?string $artifactRef = null,
        ?string $errorSummary = null,
        public Provenance $provenance = Provenance::Untested,
    ) {
        $this->jobId = self::validateIdentifier($jobId, 'jobId', required: true);
        $this->workloadId = self::validateIdentifier($workloadId, 'workloadId', required: true);
        $this->submittedPeerId = self::validateIdentifier($submittedPeerId, 'submittedPeerId', required: false);
        $this->workerPeerId = $workerPeerId !== null
            ? self::validateIdentifier($workerPeerId, 'workerPeerId', required: true)
            : null;

        if ($createdAtUnix < 0) {
            throw new InvalidArgumentException("createdAtUnix must be non-negative: {$createdAtUnix}.");
        }
        if ($updatedAtUnix < 0) {
            throw new InvalidArgumentException("updatedAtUnix must be non-negative: {$updatedAtUnix}.");
        }
        if ($updatedAtUnix > 0 && $updatedAtUnix < $createdAtUnix) {
            throw new InvalidArgumentException('updatedAtUnix cannot precede createdAtUnix.');
        }
        if ($timeoutSeconds <= 0) {
            throw new InvalidArgumentException("timeoutSeconds must be positive: {$timeoutSeconds}.");
        }
        if ($lastHeartbeatUnix !== null && $lastHeartbeatUnix < 0) {
            throw new InvalidArgumentException("lastHeartbeatUnix must be non-negative: {$lastHeartbeatUnix}.");
        }

        $this->artifactRef = $artifactRef !== null ? self::validateArtifactRef($artifactRef) : null;
        $this->errorSummary = $errorSummary !== null
            ? self::sanitizeBoundedText($errorSummary, self::MAX_ERROR_SUMMARY_BYTES)
            : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'job_id' => $this->jobId,
            'workload_id' => $this->workloadId,
            'state' => $this->state->value,
            'submitted_peer_id' => $this->submittedPeerId,
            'worker_peer_id' => $this->workerPeerId,
            'created_at_unix' => $this->createdAtUnix,
            'updated_at_unix' => $this->updatedAtUnix,
            'timeout_seconds' => $this->timeoutSeconds,
            'last_heartbeat_unix' => $this->lastHeartbeatUnix,
            'artifact_ref' => $this->artifactRef,
            'error_summary' => $this->errorSummary,
            'provenance' => $this->provenance->value,
        ];

        /** @var array<string, mixed> */
        return PrivacySanitizer::sanitizeArray($payload);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $jobId = self::requireString($data, 'job_id');
        $workloadId = self::requireString($data, 'workload_id');

        $rawState = $data['state'] ?? JobState::Queued->value;
        if (!is_string($rawState)) {
            throw new InvalidArgumentException('Field state must be a string.');
        }
        $state = JobState::tryFrom($rawState);
        if ($state === null) {
            throw new InvalidArgumentException("Invalid job state: {$rawState}.");
        }

        $rawProvenance = $data['provenance'] ?? Provenance::Untested->value;
        if (!is_string($rawProvenance)) {
            throw new InvalidArgumentException('Field provenance must be a string.');
        }
        $provenance = Provenance::tryFrom($rawProvenance);
        if ($provenance === null) {
            throw new InvalidArgumentException("Invalid provenance: {$rawProvenance}.");
        }

        return new self(
            jobId: $jobId,
            workloadId: $workloadId,
            state: $state,
            submittedPeerId: self::optionalString($data, 'submitted_peer_id') ?? '',
            workerPeerId: self::optionalString($data, 'worker_peer_id'),
            createdAtUnix: self::optionalInt($data, 'created_at_unix', 0),
            updatedAtUnix: self::optionalInt($data, 'updated_at_unix', 0),
            timeoutSeconds: self::optionalInt($data, 'timeout_seconds', 300),
            lastHeartbeatUnix: self::optionalNullableInt($data, 'last_heartbeat_unix'),
            artifactRef: self::optionalString($data, 'artifact_ref'),
            errorSummary: self::optionalString($data, 'error_summary'),
            provenance: $provenance,
        );
    }

    private static function validateIdentifier(string $value, string $field, bool $required): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            if ($required) {
                throw new InvalidArgumentException("Field {$field} must be a non-empty string.");
            }
            return '';
        }
        if (strlen($trimmed) > self::MAX_ID_BYTES) {
            throw new InvalidArgumentException("Field {$field} exceeds " . self::MAX_ID_BYTES . ' bytes.');
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            throw new InvalidArgumentException("Field {$field} contains control characters.");
        }

        return PrivacySanitizer::sanitizeString($trimmed);
    }

    private static function validateArtifactRef(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Field artifactRef must not be empty when provided.');
        }
        if (strlen($trimmed) > self::MAX_ARTIFACT_REF_BYTES) {
            throw new InvalidArgumentException('Field artifactRef exceeds ' . self::MAX_ARTIFACT_REF_BYTES . ' bytes.');
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            throw new InvalidArgumentException('Field artifactRef contains control characters.');
        }
        if (str_contains($trimmed, '..')) {
            throw new InvalidArgumentException('Field artifactRef must not contain path traversal segments.');
        }

        return PrivacySanitizer::sanitizeString($trimmed);
    }

    private static function sanitizeBoundedText(string $value, int $maxBytes): string
    {
        $cleaned = (string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $value);
        $sanitized = trim(PrivacySanitizer::sanitizeString($cleaned));

        return self::truncateUtf8($sanitized, $maxBytes);
    }

    private static function truncateUtf8(string $text, int $maxBytes): string
    {
        if (strlen($text) <= $maxBytes) {
            return $text;
        }

        $slice = substr($text, 0, $maxBytes);
        // Avoid splitting a multi-byte UTF-8 sequence at the cut boundary.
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

    /**
     * @param array<string, mixed> $data
     */
    private static function requireString(array $data, string $key): string
    {
        if (!array_key_exists($key, $data) || !is_string($data[$key])) {
            throw new InvalidArgumentException("Field {$key} must be a string.");
        }

        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function optionalString(array $data, string $key): ?string
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }
        if (!is_string($data[$key])) {
            throw new InvalidArgumentException("Field {$key} must be a string or null.");
        }

        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function optionalInt(array $data, string $key, int $default): int
    {
        if (!array_key_exists($key, $data)) {
            return $default;
        }
        if (!is_int($data[$key])) {
            throw new InvalidArgumentException("Field {$key} must be an integer.");
        }

        return $data[$key];
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function optionalNullableInt(array $data, string $key): ?int
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }
        if (!is_int($data[$key])) {
            throw new InvalidArgumentException("Field {$key} must be an integer or null.");
        }

        return $data[$key];
    }
}
