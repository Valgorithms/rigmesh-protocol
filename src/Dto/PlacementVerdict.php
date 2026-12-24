<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;
use Valgorithms\Rigmesh\Protocol\Enum\VerdictKind;

final readonly class PlacementVerdict
{
    public bool $stayLocal;

    /**
     * @param array<string, mixed> $measurements
     */
    public function __construct(
        public VerdictKind $verdict,
        public string $reason,
        public ?string $targetDeviceId = null,
        public ?string $targetPeerId = null,
        public array $measurements = [],
        public Provenance $provenance = Provenance::Untested,
        ?bool $overrideStayLocalOnUnknown = null,
    ) {
        if ($this->verdict === VerdictKind::Benefits) {
            $this->stayLocal = false;
        } elseif ($this->verdict === VerdictKind::Unknown && $overrideStayLocalOnUnknown === false) {
            $this->stayLocal = false;
        } else {
            // VerdictKind::DoesNotBenefit and VerdictKind::Unknown default to staying local.
            $this->stayLocal = true;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'verdict' => $this->verdict->value,
            'stay_local' => $this->stayLocal,
            'reason' => $this->reason,
            'target_device_id' => $this->targetDeviceId,
            'target_peer_id' => $this->targetPeerId,
            'measurements' => $this->measurements,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $verdict = VerdictKind::tryFrom((string) ($data['verdict'] ?? 'unknown')) ?? VerdictKind::Unknown;
        $override = null;
        if ($verdict === VerdictKind::Unknown && array_key_exists('stay_local', $data)) {
            $override = (bool) $data['stay_local'];
        }

        return new self(
            verdict: $verdict,
            reason: (string) ($data['reason'] ?? ''),
            targetDeviceId: isset($data['target_device_id']) ? (string) $data['target_device_id'] : null,
            targetPeerId: isset($data['target_peer_id']) ? (string) $data['target_peer_id'] : null,
            measurements: is_array($data['measurements'] ?? null) ? $data['measurements'] : [],
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            overrideStayLocalOnUnknown: $override,
        );
    }
}
