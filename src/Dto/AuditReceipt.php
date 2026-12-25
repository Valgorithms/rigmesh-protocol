<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use InvalidArgumentException;
use JsonException;
use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

/**
 * Hash-chained, privacy-sanitized audit receipt for capability-gated operations.
 */
final readonly class AuditReceipt
{
    public const int MAX_TOKEN_BYTES = 128;
    public const int MAX_OUTCOME_BYTES = 64;
    public const int MAX_SIGNATURE_B64_BYTES = 512;

    public string $actorPeerId;
    public string $op;
    public string $outcome;
    /** @var array<string, mixed> */
    public array $metadata;
    public string $prevHash;
    public string $entryHash;
    public ?string $signatureB64;

    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public int $seq,
        public int $timestampUnix,
        string $actorPeerId,
        string $op,
        public CapabilityScope $scope,
        string $outcome,
        array $metadata = [],
        string $prevHash = '',
        string $entryHash = '',
        ?string $signatureB64 = null,
    ) {
        if ($seq < 0) {
            throw new InvalidArgumentException("Field seq must be non-negative: {$seq}.");
        }
        if ($timestampUnix < 0) {
            throw new InvalidArgumentException("Field timestampUnix must be non-negative: {$timestampUnix}.");
        }

        $this->actorPeerId = self::validateToken($actorPeerId, 'actorPeerId', self::MAX_TOKEN_BYTES);
        $this->op = self::validateToken($op, 'op', self::MAX_TOKEN_BYTES);
        $this->outcome = self::validateToken($outcome, 'outcome', self::MAX_OUTCOME_BYTES);

        /** @var array<string, mixed> $sanitizedMeta */
        $sanitizedMeta = PrivacySanitizer::sanitizeArray($metadata);
        $this->metadata = $sanitizedMeta;

        $this->prevHash = self::validateHashHex($prevHash, 'prevHash');
        $this->entryHash = self::validateHashHex($entryHash, 'entryHash');
        $this->signatureB64 = $signatureB64 !== null ? self::validateSignature($signatureB64) : null;
    }

    /**
     * Return deterministic canonical JSON bytes covered by entryHash and signatureB64.
     */
    public function canonicalPayload(): string
    {
        $canonicalMeta = self::canonicalizeValue($this->metadata);
        if ($canonicalMeta === []) {
            $canonicalMeta = (object) [];
        }

        $payload = [
            'actor_peer_id' => $this->actorPeerId,
            'metadata' => $canonicalMeta,
            'op' => $this->op,
            'outcome' => $this->outcome,
            'prev_hash' => $this->prevHash,
            'scope' => $this->scope->value,
            'seq' => $this->seq,
            'timestamp_unix' => $this->timestampUnix,
        ];

        try {
            return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('Audit receipt metadata is not JSON-encodable.', 0, $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'seq' => $this->seq,
            'timestamp_unix' => $this->timestampUnix,
            'actor_peer_id' => $this->actorPeerId,
            'op' => $this->op,
            'scope' => $this->scope->value,
            'outcome' => $this->outcome,
            'metadata' => $this->metadata,
            'prev_hash' => $this->prevHash,
            'entry_hash' => $this->entryHash,
            'signature_b64' => $this->signatureB64,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        if (!array_key_exists('seq', $data) || !is_int($data['seq'])) {
            throw new InvalidArgumentException('Field seq must be an integer.');
        }
        if (!array_key_exists('timestamp_unix', $data) || !is_int($data['timestamp_unix'])) {
            throw new InvalidArgumentException('Field timestamp_unix must be an integer.');
        }

        $actorPeerId = self::requireString($data, 'actor_peer_id');
        $op = self::requireString($data, 'op');
        $outcome = self::requireString($data, 'outcome');

        $rawScope = self::requireString($data, 'scope');
        $scope = CapabilityScope::tryFrom($rawScope);
        if ($scope === null) {
            throw new InvalidArgumentException("Invalid capability scope: {$rawScope}.");
        }

        $metadata = [];
        if (array_key_exists('metadata', $data)) {
            if (!is_array($data['metadata'])) {
                throw new InvalidArgumentException('Field metadata must be an array.');
            }
            $metadata = $data['metadata'];
        }

        $prevHash = '';
        if (array_key_exists('prev_hash', $data)) {
            if (!is_string($data['prev_hash'])) {
                throw new InvalidArgumentException('Field prev_hash must be a string.');
            }
            $prevHash = $data['prev_hash'];
        }

        $entryHash = '';
        if (array_key_exists('entry_hash', $data)) {
            if (!is_string($data['entry_hash'])) {
                throw new InvalidArgumentException('Field entry_hash must be a string.');
            }
            $entryHash = $data['entry_hash'];
        }

        $signatureB64 = null;
        if (array_key_exists('signature_b64', $data) && $data['signature_b64'] !== null) {
            if (!is_string($data['signature_b64'])) {
                throw new InvalidArgumentException('Field signature_b64 must be a string or null.');
            }
            $signatureB64 = $data['signature_b64'];
        }

        return new self(
            seq: $data['seq'],
            timestampUnix: $data['timestamp_unix'],
            actorPeerId: $actorPeerId,
            op: $op,
            scope: $scope,
            outcome: $outcome,
            metadata: $metadata,
            prevHash: $prevHash,
            entryHash: $entryHash,
            signatureB64: $signatureB64,
        );
    }

    private static function validateToken(string $value, string $field, int $maxBytes): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            throw new InvalidArgumentException("Field {$field} must be a non-empty string.");
        }
        if (strlen($trimmed) > $maxBytes) {
            throw new InvalidArgumentException("Field {$field} exceeds {$maxBytes} bytes.");
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            throw new InvalidArgumentException("Field {$field} contains control characters.");
        }

        return PrivacySanitizer::sanitizeString($trimmed);
    }

    private static function validateHashHex(string $hash, string $field): string
    {
        if ($hash === '') {
            return '';
        }
        if (preg_match('/\A[0-9a-f]{64}\z/', $hash) !== 1) {
            throw new InvalidArgumentException("Field {$field} must be empty or 64 lowercase hex characters.");
        }

        return $hash;
    }

    private static function validateSignature(string $signatureB64): string
    {
        if ($signatureB64 === '') {
            return '';
        }
        if (strlen($signatureB64) > self::MAX_SIGNATURE_B64_BYTES) {
            throw new InvalidArgumentException(
                'Field signatureB64 exceeds ' . self::MAX_SIGNATURE_B64_BYTES . ' bytes.'
            );
        }
        if (
            preg_match('/\A[A-Za-z0-9+\/]+={0,2}\z/', $signatureB64) !== 1
            || base64_decode($signatureB64, true) === false
        ) {
            throw new InvalidArgumentException('Field signatureB64 must be valid base64.');
        }

        return $signatureB64;
    }

    private static function canonicalizeValue(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        if (array_is_list($value)) {
            return array_map(static fn (mixed $item): mixed => self::canonicalizeValue($item), $value);
        }

        $sorted = [];
        foreach ($value as $k => $v) {
            $sorted[(string) $k] = self::canonicalizeValue($v);
        }
        ksort($sorted, SORT_STRING);

        return $sorted;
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
}
