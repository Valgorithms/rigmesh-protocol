<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

final readonly class WorkloadSpec
{
    public function __construct(
        public string $id,
        public string $version = '1.0',
        public string $inputCodec = 'raw-bytes',
        public string $outputCodec = 'raw-bytes',
        public float $maxP95Ms = 30.0,
        public float $maxMissRate = 0.02,
        public bool $stateful = false,
        public bool $requiresLocalFallback = true,
        public ?float $accuracyTolerance = null,
        public ?CapabilityRequirement $capabilityRequirement = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'input_codec' => $this->inputCodec,
            'output_codec' => $this->outputCodec,
            'max_p95_ms' => $this->maxP95Ms,
            'max_miss_rate' => $this->maxMissRate,
            'stateful' => $this->stateful,
            'requires_local_fallback' => $this->requiresLocalFallback,
            'accuracy_tolerance' => $this->accuracyTolerance,
            'capability_requirement' => $this->capabilityRequirement?->toArray(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            version: (string) ($data['version'] ?? '1.0'),
            inputCodec: (string) ($data['input_codec'] ?? 'raw-bytes'),
            outputCodec: (string) ($data['output_codec'] ?? 'raw-bytes'),
            maxP95Ms: (float) ($data['max_p95_ms'] ?? 30.0),
            maxMissRate: (float) ($data['max_miss_rate'] ?? 0.02),
            stateful: (bool) ($data['stateful'] ?? false),
            requiresLocalFallback: (bool) ($data['requires_local_fallback'] ?? true),
            accuracyTolerance: isset($data['accuracy_tolerance']) ? (float) $data['accuracy_tolerance'] : null,
            capabilityRequirement: (isset($data['capability_requirement']) && is_array($data['capability_requirement']))
                ? CapabilityRequirement::fromArray($data['capability_requirement'])
                : null,
        );
    }
}
