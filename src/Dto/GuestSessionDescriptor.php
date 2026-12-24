<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;
use Valgorithms\Rigmesh\Protocol\Enum\PeerTrustTier;

final readonly class GuestSessionDescriptor
{
    /**
     * @param list<CapabilityScope> $grantedScopes
     * @param list<string> $allowedApplications
     */
    public function __construct(
        public string $sessionId,
        public string $peerId,
        public PeerTrustTier $trustTier,
        public array $grantedScopes = [],
        public array $allowedApplications = [],
        public int $issuedAtUnix = 0,
        public int $expiresAtUnix = 0,
        public int $idleTimeoutSeconds = 900,
        public int $maxBitrateKbps = 25_000,
        public bool $wanAllowed = false,
        public bool $revoked = false,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'session_id' => $this->sessionId,
            'peer_id' => $this->peerId,
            'trust_tier' => $this->trustTier->value,
            'granted_scopes' => array_map(static fn (CapabilityScope $s): string => $s->value, $this->grantedScopes),
            'allowed_applications' => $this->allowedApplications,
            'issued_at_unix' => $this->issuedAtUnix,
            'expires_at_unix' => $this->expiresAtUnix,
            'idle_timeout_seconds' => $this->idleTimeoutSeconds,
            'max_bitrate_kbps' => $this->maxBitrateKbps,
            'wan_allowed' => $this->wanAllowed,
            'revoked' => $this->revoked,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $scopes = [];
        $rawScopes = $data['granted_scopes'] ?? [];
        if (is_array($rawScopes)) {
            foreach ($rawScopes as $val) {
                $s = CapabilityScope::tryFrom((string) $val);
                if ($s !== null) {
                    $scopes[] = $s;
                }
            }
        }

        $apps = [];
        $rawApps = $data['allowed_applications'] ?? [];
        if (is_array($rawApps)) {
            foreach ($rawApps as $app) {
                $apps[] = (string) $app;
            }
        }

        return new self(
            sessionId: (string) ($data['session_id'] ?? ''),
            peerId: (string) ($data['peer_id'] ?? ''),
            trustTier: PeerTrustTier::tryFrom((string) ($data['trust_tier'] ?? 'time_boxed_guest')) ?? PeerTrustTier::TimeBoxedGuest,
            grantedScopes: $scopes,
            allowedApplications: $apps,
            issuedAtUnix: (int) ($data['issued_at_unix'] ?? 0),
            expiresAtUnix: (int) ($data['expires_at_unix'] ?? 0),
            idleTimeoutSeconds: (int) ($data['idle_timeout_seconds'] ?? 900),
            maxBitrateKbps: (int) ($data['max_bitrate_kbps'] ?? 25_000),
            wanAllowed: (bool) ($data['wan_allowed'] ?? false),
            revoked: (bool) ($data['revoked'] ?? false),
        );
    }
}
