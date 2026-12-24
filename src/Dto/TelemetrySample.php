<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\Provenance;

final readonly class TelemetrySample
{
    public function __construct(
        public int $timestampMs,
        public ?float $cpuPercent = null,
        public ?float $gpuPercent = null,
        public ?float $npuPercent = null,
        public ?int $memoryUsedBytes = null,
        public ?bool $onBattery = null,
        public ?int $batteryPercent = null,
        public ?float $rttP50Ms = null,
        public ?float $rttP95Ms = null,
        public ?float $jitterMs = null,
        public Provenance $provenance = Provenance::Measured,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'timestamp_ms' => $this->timestampMs,
            'cpu_percent' => $this->cpuPercent,
            'gpu_percent' => $this->gpuPercent,
            'npu_percent' => $this->npuPercent,
            'memory_used_bytes' => $this->memoryUsedBytes,
            'on_battery' => $this->onBattery,
            'battery_percent' => $this->batteryPercent,
            'rtt_p50_ms' => $this->rttP50Ms,
            'rtt_p95_ms' => $this->rttP95Ms,
            'jitter_ms' => $this->jitterMs,
            'provenance' => $this->provenance->value,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            timestampMs: (int) ($data['timestamp_ms'] ?? 0),
            cpuPercent: isset($data['cpu_percent']) ? (float) $data['cpu_percent'] : null,
            gpuPercent: isset($data['gpu_percent']) ? (float) $data['gpu_percent'] : null,
            npuPercent: isset($data['npu_percent']) ? (float) $data['npu_percent'] : null,
            memoryUsedBytes: isset($data['memory_used_bytes']) ? (int) $data['memory_used_bytes'] : null,
            onBattery: isset($data['on_battery']) ? (bool) $data['on_battery'] : null,
            batteryPercent: isset($data['battery_percent']) ? (int) $data['battery_percent'] : null,
            rttP50Ms: isset($data['rtt_p50_ms']) ? (float) $data['rtt_p50_ms'] : null,
            rttP95Ms: isset($data['rtt_p95_ms']) ? (float) $data['rtt_p95_ms'] : null,
            jitterMs: isset($data['jitter_ms']) ? (float) $data['jitter_ms'] : null,
            provenance: Provenance::tryFrom((string) ($data['provenance'] ?? 'untested')) ?? Provenance::Untested,
        );
    }
}
