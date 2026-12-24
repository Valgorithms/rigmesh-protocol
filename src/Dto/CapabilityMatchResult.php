<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

/**
 * Evaluation outcome matching a NodeCapabilityProfile against a CapabilityRequirement.
 */
final readonly class CapabilityMatchResult
{
    /**
     * @param list<string> $matchedDeviceIds
     * @param list<string> $missingRequirements
     */
    public function __construct(
        public string $peerId,
        public bool $capable,
        public bool $isLocal = false,
        public array $matchedDeviceIds = [],
        public array $missingRequirements = [],
        public int $preferenceScore = 0,
        public ?float $estimatedRttMs = null,
        public Provenance $provenance = Provenance::Untested,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'peer_id' => $this->peerId,
            'capable' => $this->capable,
            'is_local' => $this->isLocal,
            'matched_device_ids' => array_values($this->matchedDeviceIds),
            'missing_requirements' => array_values($this->missingRequirements),
            'preference_score' => $this->preferenceScore,
            'estimated_rtt_ms' => $this->estimatedRttMs,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $matched = [];
        if (isset($data['matched_device_ids']) && is_array($data['matched_device_ids'])) {
            foreach ($data['matched_device_ids'] as $id) {
                $matched[] = (string) $id;
            }
        }

        $missing = [];
        if (isset($data['missing_requirements']) && is_array($data['missing_requirements'])) {
            foreach ($data['missing_requirements'] as $item) {
                $missing[] = (string) $item;
            }
        }

        return new self(
            peerId: (string) ($data['peer_id'] ?? ''),
            capable: (bool) ($data['capable'] ?? false),
            isLocal: (bool) ($data['is_local'] ?? false),
            matchedDeviceIds: $matched,
            missingRequirements: $missing,
            preferenceScore: (int) ($data['preference_score'] ?? 0),
            estimatedRttMs: isset($data['estimated_rtt_ms']) ? (float) $data['estimated_rtt_ms'] : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
