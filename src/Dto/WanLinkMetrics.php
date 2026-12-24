<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\NetworkScope;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;
use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class WanLinkMetrics
{
    public function __construct(
        public NetworkScope $networkScope,
        public float $rttP50Ms,
        public float $rttP95Ms,
        public float $jitterMs,
        public float $packetLossPercent,
        public float $estimatedMbps,
        public bool $natSymmetricDetected = false,
        public Provenance $provenance = Provenance::Measured,
        public OsEnvironment $osEnv = OsEnvironment::Unknown,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'network_scope' => $this->networkScope->value,
            'rtt_p50_ms' => $this->rttP50Ms,
            'rtt_p95_ms' => $this->rttP95Ms,
            'jitter_ms' => $this->jitterMs,
            'packet_loss_percent' => $this->packetLossPercent,
            'estimated_mbps' => $this->estimatedMbps,
            'nat_symmetric_detected' => $this->natSymmetricDetected,
            'provenance' => $this->provenance->value,
            'os_env' => $this->osEnv->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            networkScope: NetworkScope::tryFrom((string) ($data['network_scope'] ?? 'lan')) ?? NetworkScope::Lan,
            rttP50Ms: (float) ($data['rtt_p50_ms'] ?? 0.0),
            rttP95Ms: (float) ($data['rtt_p95_ms'] ?? 0.0),
            jitterMs: (float) ($data['jitter_ms'] ?? 0.0),
            packetLossPercent: (float) ($data['packet_loss_percent'] ?? 0.0),
            estimatedMbps: (float) ($data['estimated_mbps'] ?? 0.0),
            natSymmetricDetected: (bool) ($data['nat_symmetric_detected'] ?? false),
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
            osEnv: OsEnvironment::tryFrom((string) ($data['os_env'] ?? 'unknown')) ?? OsEnvironment::Unknown,
        );
    }
}
