<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Framing;

final readonly class Frame
{
    /**
     * @param array<string, mixed> $header
     */
    public function __construct(
        public array $header,
        public string $payload = '',
    ) {
    }
}
