<?php

return [
    /*
     * AiModelHub Configuration
     */

    // Global defaults
    'default_provider' => env('AI_DEFAULT_PROVIDER', 'google_gemini'),
    'default_model' => env('AI_DEFAULT_MODEL', 'gemini-2.5-flash'),

    // Provider registry: slug => class
    'providers' => [
        'google_gemini' => App\Services\AiProviders\GoogleGeminiProvider::class,
        'openai' => App\Services\AiProviders\OpenAiProvider::class,
        'anthropic' => App\Services\AiProviders\AnthropicProvider::class,
        'groq' => App\Services\AiProviders\GroqProvider::class,
        'mistral' => App\Services\AiProviders\MistralProvider::class,
        'openrouter' => App\Services\AiProviders\OpenRouterProvider::class,
        'cohere' => App\Services\AiProviders\CohereProvider::class,
        'huggingface' => App\Services\AiProviders\HuggingFaceProvider::class,
        'cloudflare' => App\Services\AiProviders\CloudflareAiProvider::class,
        'vercel' => App\Services\AiProviders\VercelAiProvider::class,
        'ollama' => App\Services\AiProviders\OllamaProvider::class,
        'nvidia_nim' => App\Services\AiProviders\NvidiaNimProvider::class,
        'together_ai' => App\Services\AiProviders\TogetherAiProvider::class,
        'siliconflow' => App\Services\AiProviders\SiliconFlowProvider::class,
        'zhipu_ai' => App\Services\AiProviders\ZhipuAiProvider::class,
    ],

    // API key sources per provider: env variable or multiple env-var names
    // For multi-key support, use comma-separated env values.
    'api_keys' => [
        'google_gemini' => env('GOOGLE_GEMINI_API_KEY', ''),
        'openai' => env('OPENAI_API_KEY', ''),
        'anthropic' => env('ANTHROPIC_API_KEY', ''),
        'groq' => env('GROQ_API_KEY', ''),
        'mistral' => env('MISTRAL_API_KEY', ''),
        'openrouter' => env('OPENROUTER_API_KEY', ''),
        'cohere' => env('COHERE_API_KEY', ''),
        'huggingface' => env('HUGGINGFACE_API_KEY', ''),
        'cloudflare' => [
            'account_id' => env('CLOUDFLARE_ACCOUNT_ID', ''),
            'api_key' => env('CLOUDFLARE_API_KEY', ''),
        ],
        'vercel' => env('VERCEL_API_KEY', ''),
        'ollama' => env('OLLAMA_BASE_URL', 'http://localhost:11434'),
        'nvidia_nim' => env('NVIDIA_NIM_API_KEY', ''),
        'together_ai' => env('TOGETHER_AI_API_KEY', ''),
        'siliconflow' => env('SILICONFLOW_API_KEY', ''),
        'zhipu_ai' => env('ZHIPU_API_KEY', ''),
    ],

    // Named fallback chains: list of provider slugs in order
    'fallback_chains' => [
        'fast' => [
            ['provider' => 'groq', 'models' => ['llama3-70b-8192', 'llama3-8b-8192']],
            ['provider' => 'openrouter', 'models' => null],
            ['provider' => 'google_gemini', 'models' => ['gemini-2.5-flash', 'gemini-1.5-flash']],
            ['provider' => 'openai', 'models' => ['gpt-4o-mini']],
        ],
        'quality' => [
            ['provider' => 'openai', 'models' => ['gpt-4o']],
            ['provider' => 'anthropic', 'models' => ['claude-3-5-sonnet-20240620']],
            ['provider' => 'google_gemini', 'models' => ['gemini-2.5-pro']],
            ['provider' => 'openrouter', 'models' => ['anthropic/claude-3-opus']],
        ],
        'arabic' => [
            ['provider' => 'ollama', 'models' => ['llama3:70b']],
            ['provider' => 'groq', 'models' => ['llama3-8b-8192']],
            ['provider' => 'google_gemini', 'models' => ['gemini-2.5-flash']],
        ],
        'budget' => [
            ['provider' => 'groq', 'models' => ['llama3-8b-8192']],
            ['provider' => 'ollama', 'models' => null],
            ['provider' => 'mistral', 'models' => ['mistral-small-latest']],
        ],
    ],

    // Circuit breaker settings
    'circuit_breaker' => [
        'failure_threshold' => 5,
        'recovery_timeout' => 300, // 5 minutes in seconds
        'half_open_max_calls' => 1,
    ],

    // Cache settings
    'cache' => [
        'enabled' => true,
        'prefix' => 'aihub:',
        'ttl' => 14400, // 4 hours
        'exclude_patterns' => [], // regex patterns to exclude from cache
        'max_entries' => 10000,
    ],

    // Audit logging
    'audit' => [
        'enabled' => true,
        'retention_days' => 90,
    ],

    // Providers that support multiple API keys (comma-separated env vars)
    'multi_key_providers' => [
        'openai' => env('OPENAI_API_KEYS', ''),
        'anthropic' => env('ANTHROPIC_API_KEYS', ''),
        'google_gemini' => env('GOOGLE_GEMINI_API_KEYS', ''),
        'groq' => env('GROQ_API_KEYS', ''),
        // etc.
    ],

    // Default embedding model per provider
    'embedding_models' => [
        'google_gemini' => 'text-embedding-004',
        'openai' => 'text-embedding-3-small',
        'mistral' => 'mistral-embed',
        'cohere' => 'embed-english-v3.0',
        'anthropic' => null, // no embedding API
    ],
];
