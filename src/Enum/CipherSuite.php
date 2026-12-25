<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Enum;

/**
 * Authenticated AEAD cipher suites supported for Rigmesh sessions.
 * All suites provide 256-bit symmetric keys with mutual Ed25519+X25519 key agreement.
 */
enum CipherSuite: string
{
    case XChaCha20Poly1305 = 'xchacha20-poly1305';
    case Aes256Gcm = 'aes-256-gcm';
    case Aegis256 = 'aegis-256';
}
