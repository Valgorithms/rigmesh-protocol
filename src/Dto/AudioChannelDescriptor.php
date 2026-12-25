<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

final readonly class AudioChannelDescriptor
{
    /**
     * @param list<array<string, mixed>> $routes
     * @param array<string, mixed> $dsp
     */
    public function __construct(
        public string $channelId,
        public string $label,
        public string $role,
        public ?string $sourceDeviceId = null,
        public float $gainDb = 0.0,
        public float $pan = 0.0,
        public bool $muted = false,
        public bool $solo = false,
        public bool $mono = false,
        public array $routes = [],
        public array $dsp = [],
        public float $peakDb = -96.0,
        public float $rmsDb = -96.0,
        public bool $clipping = false,
        public Provenance $provenance = Provenance::Untested,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'channel_id' => PrivacySanitizer::sanitizeString($this->channelId),
            'label' => PrivacySanitizer::sanitizeString($this->label),
            'role' => PrivacySanitizer::sanitizeString($this->role),
            'source_device_id' => $this->sourceDeviceId !== null ? PrivacySanitizer::sanitizeString($this->sourceDeviceId) : null,
            'gain_db' => round(is_finite($this->gainDb) ? max(-96.0, min(24.0, $this->gainDb)) : 0.0, 3),
            'pan' => round(is_finite($this->pan) ? max(-1.0, min(1.0, $this->pan)) : 0.0, 3),
            'muted' => $this->muted,
            'solo' => $this->solo,
            'mono' => $this->mono,
            'routes' => PrivacySanitizer::sanitizeArray($this->routes),
            'dsp' => PrivacySanitizer::sanitizeArray($this->dsp),
            'peak_db' => round(is_finite($this->peakDb) ? $this->peakDb : -96.0, 3),
            'rms_db' => round(is_finite($this->rmsDb) ? $this->rmsDb : -96.0, 3),
            'clipping' => $this->clipping,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            channelId: PrivacySanitizer::sanitizeString((string) ($data['channel_id'] ?? '')),
            label: PrivacySanitizer::sanitizeString((string) ($data['label'] ?? '')),
            role: PrivacySanitizer::sanitizeString((string) ($data['role'] ?? 'input')),
            sourceDeviceId: isset($data['source_device_id']) && is_string($data['source_device_id']) && $data['source_device_id'] !== ''
                ? PrivacySanitizer::sanitizeString($data['source_device_id'])
                : null,
            gainDb: (float) ($data['gain_db'] ?? 0.0),
            pan: (float) ($data['pan'] ?? 0.0),
            muted: (bool) ($data['muted'] ?? false),
            solo: (bool) ($data['solo'] ?? false),
            mono: (bool) ($data['mono'] ?? false),
            routes: is_array($data['routes'] ?? null) ? array_values(PrivacySanitizer::sanitizeArray($data['routes'])) : [],
            dsp: is_array($data['dsp'] ?? null) ? PrivacySanitizer::sanitizeArray($data['dsp']) : [],
            peakDb: (float) ($data['peak_db'] ?? -96.0),
            rmsDb: (float) ($data['rms_db'] ?? -96.0),
            clipping: (bool) ($data['clipping'] ?? false),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
