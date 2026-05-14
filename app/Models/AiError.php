<?php

namespace App\Models;

/**
 * Value object representing an AI error with classification.
 */
final class AiError
{
    public const TYPE_RATE_LIMIT = 'rate_limit';
    public const TYPE_QUOTA_EXCEEDED = 'quota_exceeded';
    public const TYPE_AUTH_ERROR = 'auth_error';
    public const TYPE_SERVER_ERROR = 'server_error';
    public const TYPE_TRANSIENT = 'transient';

    public function __construct(
        public readonly string $message,
        public readonly int $httpCode,
        public readonly string $type,
        public readonly ?string $provider = null,
        public readonly ?string $model = null
    ) {}

    public static function fromArray(array $data): self
    {
        $type = self::classify($data['http_code'] ?? 0, $data['message'] ?? '');
        return new self(
            message: $data['message'] ?? 'Unknown error',
            httpCode: $data['http_code'] ?? 0,
            type: $type,
            provider: $data['provider'] ?? null,
            model: $data['model'] ?? null
        );
    }

    public static function classify(int $httpCode, string $message): string
    {
        if ($httpCode === 429) return self::TYPE_RATE_LIMIT;
        if ($httpCode === 401) return self::TYPE_AUTH_ERROR;
        if ($httpCode === 403) return self::TYPE_QUOTA_EXCEEDED;
        if (in_array($httpCode, [500, 502, 503, 504])) return self::TYPE_SERVER_ERROR;

        $lower = strtolower($message);
        if (str_contains($lower, 'rate limit')) return self::TYPE_RATE_LIMIT;
        if (str_contains($lower, 'quota')) return self::TYPE_QUOTA_EXCEEDED;
        if (str_contains($lower, 'unauthorized') || str_contains($lower, 'invalid api key')) return self::TYPE_AUTH_ERROR;
        if (str_contains($lower, 'temporarily') || str_contains($lower, 'try again')) return self::TYPE_TRANSIENT;

        return self::TYPE_SERVER_ERROR;
    }
}
