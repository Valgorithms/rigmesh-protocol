<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\DeviceKind;
use Valgorithms\Rigmesh\Protocol\Enum\OsEnvironment;

/**
 * Declares hard and soft hardware/vendor/API/feature requirements for delegating a workload
 * to a capable peer when the local machine lacks a capability or fails at runtime.
 */
final readonly class CapabilityRequirement
{
    /** @var array<string, list<string>> */
    private const array VENDOR_ALIASES = [
        'nvidia' => ['nvidia', 'geforce', 'rtx', 'gtx', 'quadro', 'tesla'],
        'amd' => ['amd', 'advanced micro devices', 'radeon', 'ati', 'ryzen'],
        'intel' => ['intel', 'arc', 'iris', 'uhd', 'ai boost'],
        'apple' => ['apple', 'metal', 'apple silicon'],
        'qualcomm' => ['qualcomm', 'adreno', 'hexagon', 'snapdragon'],
        'arm' => ['arm', 'mali', 'immortalis'],
    ];

    /**
     * @param list<string> $requiredVendors ANY-of normalized vendor/brand names
     * @param list<DeviceKind> $requiredDeviceKinds ANY-of device kinds
     * @param list<string> $requiredBackends ANY-of compute/graphics API backends
     * @param list<string> $requiredFeatures ALL-of feature tokens
     * @param list<string> $requiredAnyFeatures ANY-of feature tokens
     * @param list<string> $preferredFeatures soft ranking bonus tokens
     * @param list<string> $preferredVendors soft ranking bonus vendors
     * @param list<OsEnvironment> $requiredOsEnvs ANY-of OS environments
     */
    public function __construct(
        public array $requiredVendors = [],
        public array $requiredDeviceKinds = [],
        public array $requiredBackends = [],
        public array $requiredFeatures = [],
        public array $requiredAnyFeatures = [],
        public array $preferredFeatures = [],
        public array $preferredVendors = [],
        public array $requiredOsEnvs = [],
        public ?int $minMemoryBytes = null,
        public bool $allowDegradedLocalFallback = false,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->requiredVendors === []
            && $this->requiredDeviceKinds === []
            && $this->requiredBackends === []
            && $this->requiredFeatures === []
            && $this->requiredAnyFeatures === []
            && $this->preferredFeatures === []
            && $this->preferredVendors === []
            && $this->requiredOsEnvs === []
            && $this->minMemoryBytes === null;
    }

    public static function normalizeToken(string $value): string
    {
        return strtolower(trim($value));
    }

    public static function normalizeVendor(string $vendor): string
    {
        $normalized = self::normalizeToken($vendor);
        if ($normalized === '') {
            return '';
        }

        foreach (self::VENDOR_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if ($normalized === $alias || str_contains($normalized, $alias)) {
                    return $canonical;
                }
            }
        }

        return $normalized;
    }

    public static function vendorMatches(string $candidateVendor, string $candidateDeviceName, string $requiredVendor): bool
    {
        $reqCanonical = self::normalizeVendor($requiredVendor);
        if ($reqCanonical === '') {
            return true;
        }

        if (self::normalizeVendor($candidateVendor) === $reqCanonical) {
            return true;
        }

        if (self::normalizeVendor($candidateDeviceName) === $reqCanonical) {
            return true;
        }

        $haystack = self::normalizeToken($candidateVendor . ' ' . $candidateDeviceName);
        $aliases = self::VENDOR_ALIASES[$reqCanonical] ?? [$reqCanonical];
        foreach ($aliases as $alias) {
            if ($alias !== '' && str_contains($haystack, $alias)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'required_vendors' => array_values($this->requiredVendors),
            'required_device_kinds' => array_map(static fn (DeviceKind $k): string => $k->value, $this->requiredDeviceKinds),
            'required_backends' => array_values($this->requiredBackends),
            'required_features' => array_values($this->requiredFeatures),
            'required_any_features' => array_values($this->requiredAnyFeatures),
            'preferred_features' => array_values($this->preferredFeatures),
            'preferred_vendors' => array_values($this->preferredVendors),
            'required_os_envs' => array_map(static fn (OsEnvironment $e): string => $e->value, $this->requiredOsEnvs),
            'min_memory_bytes' => $this->minMemoryBytes,
            'allow_degraded_local_fallback' => $this->allowDegradedLocalFallback,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $kinds = [];
        if (isset($data['required_device_kinds']) && is_array($data['required_device_kinds'])) {
            foreach ($data['required_device_kinds'] as $rawKind) {
                $parsed = DeviceKind::tryFrom((string) $rawKind);
                if ($parsed !== null) {
                    $kinds[] = $parsed;
                }
            }
        }

        $osEnvs = [];
        if (isset($data['required_os_envs']) && is_array($data['required_os_envs'])) {
            foreach ($data['required_os_envs'] as $rawEnv) {
                $parsed = OsEnvironment::tryFrom((string) $rawEnv);
                if ($parsed !== null) {
                    $osEnvs[] = $parsed;
                }
            }
        }

        return new self(
            requiredVendors: self::stringList($data['required_vendors'] ?? []),
            requiredDeviceKinds: $kinds,
            requiredBackends: self::stringList($data['required_backends'] ?? []),
            requiredFeatures: self::stringList($data['required_features'] ?? []),
            requiredAnyFeatures: self::stringList($data['required_any_features'] ?? []),
            preferredFeatures: self::stringList($data['preferred_features'] ?? []),
            preferredVendors: self::stringList($data['preferred_vendors'] ?? []),
            requiredOsEnvs: $osEnvs,
            minMemoryBytes: isset($data['min_memory_bytes']) ? (int) $data['min_memory_bytes'] : null,
            allowDegradedLocalFallback: (bool) ($data['allow_degraded_local_fallback'] ?? false),
        );
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            $trimmed = trim((string) $item);
            if ($trimmed !== '') {
                $out[] = $trimmed;
            }
        }

        return $out;
    }
}
