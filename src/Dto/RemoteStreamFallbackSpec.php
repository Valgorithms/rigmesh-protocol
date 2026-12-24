<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class RemoteStreamFallbackSpec
{
    public function __construct(
        public string $applicationId,
        public string $reason,
        public bool $antiCheatDetected = false,
        public string $videoCodec = 'h265',
        public int $targetFps = 60,
        public float $maxPipelineMs = 16.67,
        public string $recommendedTransport = 'tcp-lan',
        public bool $localRenderPreferred = true,
        public Provenance $provenance = Provenance::Untested,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'application_id' => $this->applicationId,
            'reason' => $this->reason,
            'anti_cheat_detected' => $this->antiCheatDetected,
            'video_codec' => $this->videoCodec,
            'target_fps' => $this->targetFps,
            'max_pipeline_ms' => $this->maxPipelineMs,
            'recommended_transport' => $this->recommendedTransport,
            'local_render_preferred' => $this->localRenderPreferred,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            applicationId: (string) ($data['application_id'] ?? ''),
            reason: (string) ($data['reason'] ?? ''),
            antiCheatDetected: (bool) ($data['anti_cheat_detected'] ?? false),
            videoCodec: (string) ($data['video_codec'] ?? 'h265'),
            targetFps: (int) ($data['target_fps'] ?? 60),
            maxPipelineMs: (float) ($data['max_pipeline_ms'] ?? 16.67),
            recommendedTransport: (string) ($data['recommended_transport'] ?? 'tcp-lan'),
            localRenderPreferred: (bool) ($data['local_render_preferred'] ?? true),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
