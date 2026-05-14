<?php

namespace App\Contracts;

use App\Models\AiResponse;
use App\Models\AiModelCapabilities;

interface AiProviderInterface
{
    /**
     * Get the provider's display name.
     */
    public function getName(): string;

    /**
     * Get list of supported model IDs for this provider.
     * @return string[]
     */
    public function getSupportedModels(): array;

    /**
     * Generate content using the specified model.
     *
     * @param string $model Model ID
     * @param array $messages Array of ['role' => 'user'|'assistant', 'content' => string]
     * @param array $options Optional parameters (temperature, maxTokens, etc.)
     * @return AiResponse
     */
    public function generateContent(string $model, array $messages, array $options = []): AiResponse;

    /**
     * Generate embedding vector for text.
     *
     * @param string $model Model ID
     * @param string $text Text to embed
     * @return float[] Vector embedding
     */
    public function getEmbedding(string $model, string $text): array;

    /**
     * List all available models from this provider.
     *
     * @return array<int, array{id: string, displayName: string, maxContextWindow?: int, modality?: string, pricing?: array}>
     */
    public function listModels(): array;

    /**
     * Get capabilities for a specific model.
     */
    public function getCapabilities(string $model): ?AiModelCapabilities;

    /**
     * Check if provider is available (keys configured, service reachable).
     */
    public function isAvailable(): bool;

    /**
     * Get health status: 'healthy', 'degraded', 'unhealthy'.
     */
    public function getHealthStatus(): string;
}
