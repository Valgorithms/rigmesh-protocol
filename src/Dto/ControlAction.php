<?php

declare(strict_types=1);

namespace Valgorithms\Rigmesh\Protocol\Dto;

use Valgorithms\Rigmesh\Protocol\Enum\CapabilityScope;

final readonly class ControlAction
{
    /**
     * @param array<string, mixed> $params
     */
    public function __construct(
        public string $requestId,
        public string $action,
        public CapabilityScope $requiredScope,
        public array $params = [],
        public ?string $targetNodeId = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'request_id' => $this->requestId,
            'action' => $this->action,
            'required_scope' => $this->requiredScope->value,
            'params' => $this->params,
            'target_node_id' => $this->targetNodeId,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            requestId: (string) ($data['request_id'] ?? ''),
            action: (string) ($data['action'] ?? ''),
            requiredScope: CapabilityScope::tryFrom((string) ($data['required_scope'] ?? 'control')) ?? CapabilityScope::Control,
            params: is_array($data['params'] ?? null) ? $data['params'] : [],
            targetNodeId: isset($data['target_node_id']) ? (string) $data['target_node_id'] : null,
        );
    }
}
