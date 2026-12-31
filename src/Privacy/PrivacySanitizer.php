<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Privacy;

/**
 * Strips secrets, network identifiers (SSID/BSSID/MAC/IP), hostnames, and local usernames
 * so logs and committed benchmark/inventory reports are safe for public repositories.
 */
final class PrivacySanitizer
{
    public const string REDACTED = '[REDACTED]';

    /** @var list<string> */
    private const array SENSITIVE_KEY_FRAGMENTS = [
        'token',
        'secret',
        'password',
        'passwd',
        'api_key',
        'apikey',
        'private_key',
        'webhook',
        'authorization',
        'ssid',
        'bssid',
        'wifi_name',
        'network_name',
        'mac_address',
        'mac',
        'bdaddr',
        'bt_addr',
        'bluetooth_addr',
        'ip_address',
        'ipv4',
        'ipv6',
        'hostname',
        'host_name',
        'computer_name',
        'username',
        'user_name',
    ];

    /**
     * @param array<array-key, mixed> $data
     * @return array<array-key, mixed>
     */
    public static function sanitizeArray(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitiveKey($key)) {
                $out[$key] = self::REDACTED;
                continue;
            }

            if (is_array($value)) {
                $out[$key] = self::sanitizeArray($value);
            } elseif (is_string($value)) {
                $out[$key] = self::sanitizeString($value);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    public static function sanitizeString(string $text): string
    {
        // Redact MAC addresses (AA:BB:CC:DD:EE:FF or AA-BB-CC-DD-EE-FF)
        $text = (string) preg_replace(
            '/\b(?:[0-9A-Fa-f]{2}[:-]){5}[0-9A-Fa-f]{2}\b/',
            '[REDACTED_MAC]',
            $text
        );

        // Redact uncompressed, compressed, zone-scoped, and IPv4-mapped IPv6 literals before IPv4
        $text = (string) preg_replace_callback(
            '/(?<![0-9A-Za-z:])(?:::|[0-9A-Fa-f]{1,4}:)[0-9A-Fa-f:.]*(?:%[A-Za-z0-9_.-]+)?(?![0-9A-Za-z:])/',
            static function (array $matches): string {
                $candidate = $matches[0];
                $withoutZone = explode('%', $candidate, 2)[0];
                if (filter_var($withoutZone, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
                    return '[REDACTED_IP]';
                }
                $trimmed = rtrim($candidate, '.');
                if ($trimmed !== $candidate) {
                    $trimmedNoZone = explode('%', $trimmed, 2)[0];
                    if (filter_var($trimmedNoZone, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
                        return '[REDACTED_IP]' . substr($candidate, strlen($trimmed));
                    }
                }

                return $candidate;
            },
            $text
        );

        // Redact IPv4 addresses
        $text = (string) preg_replace(
            '/\b(?:(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)\.){3}(?:25[0-5]|2[0-4]\d|1\d\d|[1-9]?\d)\b/',
            '[REDACTED_IP]',
            $text
        );

        // Redact Windows, POSIX, and Android user profile paths
        $text = (string) preg_replace(
            '/(?i)([A-Z]:\\\\Users\\\\)[^\\\\\/\s"\']+/',
            '$1[REDACTED_USER]',
            $text
        );
        $text = (string) preg_replace(
            '/(?i)([A-Z]:\/Users\/)[^\/\s"\']+/',
            '$1[REDACTED_USER]',
            $text
        );
        $text = (string) preg_replace(
            '/(\/(?:home|Users)\/)[^\/\s"\']+/',
            '$1[REDACTED_USER]',
            $text
        );
        $text = (string) preg_replace(
            '/(\/data\/user\/\d+\/)[^\/\s"\']+/',
            '$1[REDACTED_USER]',
            $text
        );
        $text = (string) preg_replace(
            '/(\/storage\/emulated\/)\d+/',
            '$1[REDACTED_USER]',
            $text
        );

        return $text;
    }

    public static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(trim($key));
        if ($normalized === 'ip' || $normalized === 'mac' || $normalized === 'address' || $normalized === 'host') {
            return true;
        }

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalized, $fragment)) {
                return true;
            }
        }

        return false;
    }
}
