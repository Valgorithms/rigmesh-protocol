<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class FrameMigrationEvent
{
    public function __construct(
        public string $sessionId,
        public string $fromBackendKey,
        public string $toBackendKey,
        public int $frameIndex,
        public float $stateTransferMs,
        public string $reason,
        public bool $switchedWithoutRestart = true,
        public Provenance $provenance = Provenance::Measured,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'session_id' => $this->sessionId,
            'from_backend_key' => $this->fromBackendKey,
            'to_backend_key' => $this->toBackendKey,
            'frame_index' => $this->frameIndex,
            'state_transfer_ms' => $this->stateTransferMs,
            'reason' => $this->reason,
            'switched_without_restart' => $this->switchedWithoutRestart,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            sessionId: (string) ($data['session_id'] ?? ''),
            fromBackendKey: (string) ($data['from_backend_key'] ?? ''),
            toBackendKey: (string) ($data['to_backend_key'] ?? ''),
            frameIndex: (int) ($data['frame_index'] ?? 0),
            stateTransferMs: (float) ($data['state_transfer_ms'] ?? 0.0),
            reason: (string) ($data['reason'] ?? ''),
            switchedWithoutRestart: (bool) ($data['switched_without_restart'] ?? true),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
