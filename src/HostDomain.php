<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol;

use InvalidArgumentException;

/**
 * Validation and matching helpers for physical-host failure-domain identifiers.
 *
 * Peers sharing the same non-null host domain (for example, a desktop host and a
 * local VM running on that host) occupy the same physical failure domain.
 */
final class HostDomain
{
    private const string PATTERN = '/^[a-z0-9][a-z0-9._-]{0,63}$/D';

    /**
     * Trim and lowercase a host-domain identifier, returning null when absent or blank.
     *
     * @throws InvalidArgumentException when non-empty and not a valid domain token
     */
    public static function normalize(?string $domain): ?string
    {
        if ($domain === null) {
            return null;
        }

        $trimmed = strtolower(trim($domain));
        if ($trimmed === '') {
            return null;
        }

        if (preg_match(self::PATTERN, $trimmed) !== 1) {
            throw new InvalidArgumentException(
                'Invalid host_domain token; expected 1-64 characters matching [a-z0-9._-] starting with an alphanumeric character.'
            );
        }

        return $trimmed;
    }

    /**
     * Return true iff both inputs normalize to non-null identical host domains.
     */
    public static function same(?string $a, ?string $b): bool
    {
        $normA = self::normalize($a);
        $normB = self::normalize($b);

        return $normA !== null && $normA === $normB;
    }

    /**
     * Return the normalized explicit host domain, or a per-peer fallback domain token.
     */
    public static function effectiveDomain(?string $explicitDomain, string $fallbackPeerId): string
    {
        $normalized = self::normalize($explicitDomain);
        if ($normalized !== null) {
            return $normalized;
        }

        return 'peer:' . $fallbackPeerId;
    }
}
