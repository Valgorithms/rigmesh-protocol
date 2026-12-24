<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Privacy\PrivacySanitizer;

final readonly class IceCandidate
{
    public function __construct(
        public string $candidateId,
        public string $kind,
        public string $transport,
        public string $address,
        public int $port,
        public int $priority = 100,
        public ?string $relayPeerId = null,
    ) {
    }

    /**
     * Full representation for authenticated peer-to-peer signaling only.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'candidate_id' => $this->candidateId,
            'kind' => $this->kind,
            'transport' => $this->transport,
            'address' => $this->address,
            'port' => $this->port,
            'priority' => $this->priority,
            'relay_peer_id' => $this->relayPeerId,
        ];
    }

    /**
     * Redacted summary safe for logs, reports, and public telemetry.
     *
     * @return array<string, mixed>
     */
    public function toSafeSummaryArray(): array
    {
        return [
            'candidate_id' => $this->candidateId,
            'kind' => $this->kind,
            'transport' => $this->transport,
            'address' => PrivacySanitizer::REDACTED,
            'port' => $this->port,
            'priority' => $this->priority,
            'relay_peer_id' => $this->relayPeerId,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            candidateId: (string) ($data['candidate_id'] ?? ''),
            kind: (string) ($data['kind'] ?? 'host'),
            transport: (string) ($data['transport'] ?? 'udp'),
            address: (string) ($data['address'] ?? ''),
            port: (int) ($data['port'] ?? 0),
            priority: (int) ($data['priority'] ?? 100),
            relayPeerId: isset($data['relay_peer_id']) ? (string) $data['relay_peer_id'] : null,
        );
    }
}
