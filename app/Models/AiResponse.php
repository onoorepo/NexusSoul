<?php

namespace App\Models;

/**
 * Value object representing an AI response.
 */
final class AiResponse
{
    public function __construct(
        public readonly string $content,
        public readonly string $model,
        public readonly string $provider,
        public readonly int $tokensIn,
        public readonly int $tokensOut,
        public readonly float $latencyMs,
        public readonly ?string $error = null,
        public readonly ?float $costMicroCents = null,
        public readonly array $raw = [],
        public readonly ?string $finishReason = null,
        public readonly array $safetyRatings = [],
        /** @var array<int, array{name: string, arguments: array}> $toolCalls */
        public readonly array $toolCalls = []
    ) {}

    public function isSuccess(): bool
    {
        return $this->error === null;
    }

    public function getCostInCents(): float
    {
        return $this->costMicroCents ? $this->costMicroCents / 1_000_000 : 0.0;
    }
}
