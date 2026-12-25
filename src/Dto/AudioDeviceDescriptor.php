<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

final readonly class AudioDeviceDescriptor
{
    /** @var list<string> */
    public const array ALLOWED_DIRECTIONS = ['capture', 'render', 'loopback', 'duplex', 'virtual', 'network'];

    /** @var list<string> */
    public const array ALLOWED_KINDS = [
        'speaker',
        'microphone',
        'headset',
        'line_in',
        'line_out',
        'loopback',
        'virtual_input',
        'virtual_output',
        'app_loopback',
        'soundboard',
        'network_stream',
        'misc',
        'unknown',
    ];

    /**
     * @param array<string, scalar|array<array-key, mixed>|null> $metadata
     */
    public function __construct(
        public string $deviceId,
        public string $name,
        public string $direction,
        public string $kind,
        public string $backend,
        public int $sampleRateHz = 48_000,
        public int $channels = 2,
        public int $bitDepth = 16,
        public bool $isDefault = false,
        public bool $isExclusiveCapable = false,
        public string $peerId = 'local',
        public Provenance $provenance = Provenance::Untested,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
        public array $metadata = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'device_id' => PrivacySanitizer::sanitizeString($this->deviceId),
            'name' => PrivacySanitizer::sanitizeString($this->name),
            'direction' => self::normalizeDirection($this->direction),
            'kind' => self::normalizeKind($this->kind),
            'backend' => PrivacySanitizer::sanitizeString($this->backend),
            'sample_rate_hz' => max(8_000, min(384_000, $this->sampleRateHz)),
            'channels' => max(1, min(64, $this->channels)),
            'bit_depth' => max(8, min(64, $this->bitDepth)),
            'is_default' => $this->isDefault,
            'is_exclusive_capable' => $this->isExclusiveCapable,
            'peer_id' => PrivacySanitizer::sanitizeString($this->peerId),
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
            'metadata' => PrivacySanitizer::sanitizeArray($this->metadata),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            deviceId: PrivacySanitizer::sanitizeString((string) ($data['device_id'] ?? '')),
            name: PrivacySanitizer::sanitizeString((string) ($data['name'] ?? '')),
            direction: self::normalizeDirection((string) ($data['direction'] ?? 'duplex')),
            kind: self::normalizeKind((string) ($data['kind'] ?? 'unknown')),
            backend: PrivacySanitizer::sanitizeString((string) ($data['backend'] ?? 'unknown')),
            sampleRateHz: max(8_000, min(384_000, (int) ($data['sample_rate_hz'] ?? 48_000))),
            channels: max(1, min(64, (int) ($data['channels'] ?? 2))),
            bitDepth: max(8, min(64, (int) ($data['bit_depth'] ?? 16))),
            isDefault: (bool) ($data['is_default'] ?? false),
            isExclusiveCapable: (bool) ($data['is_exclusive_capable'] ?? false),
            peerId: PrivacySanitizer::sanitizeString((string) ($data['peer_id'] ?? 'local')),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
            metadata: is_array($data['metadata'] ?? null) ? PrivacySanitizer::sanitizeArray($data['metadata']) : [],
        );
    }

    private static function normalizeDirection(string $direction): string
    {
        $norm = strtolower(trim($direction));

        return in_array($norm, self::ALLOWED_DIRECTIONS, true) ? $norm : 'duplex';
    }

    private static function normalizeKind(string $kind): string
    {
        $norm = strtolower(trim($kind));

        return in_array($norm, self::ALLOWED_KINDS, true) ? $norm : 'unknown';
    }
}
