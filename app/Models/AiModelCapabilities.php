<?php

namespace App\Models;

/**
 * Value object describing AI model capabilities.
 */
final class AiModelCapabilities
{
    public function __construct(
        public readonly string $modelId,
        public readonly string $displayName,
        public readonly ?int $maxContextWindow = null,
        public readonly ?string $modality = null, // 'text', 'multimodal', 'embedding'
        public readonly ?array $pricing = null // ['input' => float, 'output' => float] per 1M tokens
    ) {}
}
