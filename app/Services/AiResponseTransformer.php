<?php

namespace App\Services;

/**
 * AiResponseTransformer: Convert raw AiResponse into various formats.
 *
 * Formats: raw, json, markdown, code_only, structured
 */
class AiResponseTransformer
{
    /**
     * Transform AiResponse into the requested format.
     *
     * @param \App\Models\AiResponse $response
     * @param string $format One of: 'raw', 'json', 'markdown', 'code_only', 'structured'
     * @return mixed Transformed data
     */
    public function transform(\App\Models\AiResponse $response, string $format = 'raw')
    {
        return match ($format) {
            'json' => $this->toJson($response),
            'markdown' => $this->toMarkdown($response),
            'code_only' => $this->extractCode($response),
            'structured' => $this->toStructured($response),
            default => $response,
        };
    }

    public function toJson(\App\Models\AiResponse $response): string
    {
        return json_encode([
            'content' => $response->content,
            'model' => $response->model,
            'provider' => $response->provider,
            'tokens' => ['in' => $response->tokensIn, 'out' => $response->tokensOut],
            'latency_ms' => $response->latencyMs,
            'cost_cents' => $response->getCostInCents(),
            'finish_reason' => $response->finishReason,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function toMarkdown(\App\Models\AiResponse $response): string
    {
        $md = "# AI Response ({$response->provider}/{$response->model})\n\n";
        $md .= $response->content . "\n\n";
        $md .= "---\n";
        $md .= "- Tokens: {$response->tokensIn} in / {$response->tokensOut} out\n";
        $md .= "- Latency: {$response->latencyMs}ms\n";
        $md .= "- Cost: $" . number_format($response->getCostInCents() / 100, 6) . "\n";
        return $md;
    }

    public function extractCode(\App\Models\AiResponse $response): array
    {
        // Extract all code blocks from content
        $pattern = '/```(?:\w+)?\n([\s\S]*?)```/';
        preg_match_all($pattern, $response->content, $matches);
        return $matches[1] ?? [];
    }

    public function toStructured(\App\Models\AiResponse $response): array
    {
        return [
            'text' => $response->content,
            'metadata' => [
                'provider' => $response->provider,
                'model' => $response->model,
                'tokens_in' => $response->tokensIn,
                'tokens_out' => $response->tokensOut,
                'latency_ms' => $response->latencyMs,
                'cost_cents' => $response->getCostInCents(),
                'finish_reason' => $response->finishReason,
                'safety_ratings' => $response->safetyRatings,
                'raw' => $response->raw,
            ],
        ];
    }
}
