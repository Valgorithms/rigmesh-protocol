<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class VirtualGpuSessionState
{
    public function __construct(
        public string $sessionId,
        public string $applicationId,
        public string $activeBackendKey,
        public ?string $activePeerId = null,
        public int $frameIndex = 0,
        public int $shadowResourceCount = 0,
        public int $shadowResourceBytes = 0,
        public int $switchCount = 0,
        public ?string $lastSwitchReason = null,
        public bool $antiCheatProtected = false,
        public bool $usingRemoteStreamFallback = false,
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
            'application_id' => $this->applicationId,
            'active_backend_key' => $this->activeBackendKey,
            'active_peer_id' => $this->activePeerId,
            'frame_index' => $this->frameIndex,
            'shadow_resource_count' => $this->shadowResourceCount,
            'shadow_resource_bytes' => $this->shadowResourceBytes,
            'switch_count' => $this->switchCount,
            'last_switch_reason' => $this->lastSwitchReason,
            'anti_cheat_protected' => $this->antiCheatProtected,
            'using_remote_stream_fallback' => $this->usingRemoteStreamFallback,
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
            applicationId: (string) ($data['application_id'] ?? ''),
            activeBackendKey: (string) ($data['active_backend_key'] ?? ''),
            activePeerId: isset($data['active_peer_id']) ? (string) $data['active_peer_id'] : null,
            frameIndex: (int) ($data['frame_index'] ?? 0),
            shadowResourceCount: (int) ($data['shadow_resource_count'] ?? 0),
            shadowResourceBytes: (int) ($data['shadow_resource_bytes'] ?? 0),
            switchCount: (int) ($data['switch_count'] ?? 0),
            lastSwitchReason: isset($data['last_switch_reason']) ? (string) $data['last_switch_reason'] : null,
            antiCheatProtected: (bool) ($data['anti_cheat_protected'] ?? false),
            usingRemoteStreamFallback: (bool) ($data['using_remote_stream_fallback'] ?? false),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
