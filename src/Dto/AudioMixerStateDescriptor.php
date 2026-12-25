<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

final readonly class AudioMixerStateDescriptor
{
    public const string SCHEMA = 'rigmesh.audio.mixer_state.v1';

    /**
     * @param list<AudioDeviceDescriptor> $devices
     * @param list<AudioChannelDescriptor> $inputs
     * @param list<AudioChannelDescriptor> $buses
     * @param list<array<string, mixed>> $matrix
     * @param array<string, mixed> $recorderState
     * @param list<array<string, mixed>> $networkStreams
     */
    public function __construct(
        public string $nodePeerId,
        public int $sampleRateHz = 48_000,
        public int $blockSizeFrames = 480,
        public bool $masterMuted = false,
        public string $activeScene = 'default',
        public array $devices = [],
        public array $inputs = [],
        public array $buses = [],
        public array $matrix = [],
        public array $recorderState = [],
        public array $networkStreams = [],
        public Provenance $provenance = Provenance::Untested,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'schema' => self::SCHEMA,
            'node_peer_id' => PrivacySanitizer::sanitizeString($this->nodePeerId),
            'sample_rate_hz' => $this->sampleRateHz,
            'block_size_frames' => $this->blockSizeFrames,
            'master_muted' => $this->masterMuted,
            'active_scene' => PrivacySanitizer::sanitizeString($this->activeScene),
            'devices' => array_map(static fn (AudioDeviceDescriptor $d): array => $d->toArray(), $this->devices),
            'inputs' => array_map(static fn (AudioChannelDescriptor $c): array => $c->toArray(), $this->inputs),
            'buses' => array_map(static fn (AudioChannelDescriptor $b): array => $b->toArray(), $this->buses),
            'matrix' => PrivacySanitizer::sanitizeArray($this->matrix),
            'recorder_state' => PrivacySanitizer::sanitizeArray($this->recorderState),
            'network_streams' => PrivacySanitizer::sanitizeArray($this->networkStreams),
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $devices = [];
        foreach ((array) ($data['devices'] ?? []) as $row) {
            if ($row instanceof AudioDeviceDescriptor) {
                $devices[] = $row;
            } elseif (is_array($row)) {
                $devices[] = AudioDeviceDescriptor::fromArray($row);
            }
        }

        $inputs = [];
        foreach ((array) ($data['inputs'] ?? []) as $row) {
            if ($row instanceof AudioChannelDescriptor) {
                $inputs[] = $row;
            } elseif (is_array($row)) {
                $inputs[] = AudioChannelDescriptor::fromArray($row);
            }
        }

        $buses = [];
        foreach ((array) ($data['buses'] ?? []) as $row) {
            if ($row instanceof AudioChannelDescriptor) {
                $buses[] = $row;
            } elseif (is_array($row)) {
                $buses[] = AudioChannelDescriptor::fromArray($row);
            }
        }

        return new self(
            nodePeerId: PrivacySanitizer::sanitizeString((string) ($data['node_peer_id'] ?? 'local')),
            sampleRateHz: max(8_000, min(384_000, (int) ($data['sample_rate_hz'] ?? 48_000))),
            blockSizeFrames: max(32, min(8_192, (int) ($data['block_size_frames'] ?? 480))),
            masterMuted: (bool) ($data['master_muted'] ?? false),
            activeScene: PrivacySanitizer::sanitizeString((string) ($data['active_scene'] ?? 'default')),
            devices: $devices,
            inputs: $inputs,
            buses: $buses,
            matrix: is_array($data['matrix'] ?? null) ? array_values(PrivacySanitizer::sanitizeArray($data['matrix'])) : [],
            recorderState: is_array($data['recorder_state'] ?? null) ? PrivacySanitizer::sanitizeArray($data['recorder_state']) : [],
            networkStreams: is_array($data['network_streams'] ?? null) ? array_values(PrivacySanitizer::sanitizeArray($data['network_streams'])) : [],
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }
}
