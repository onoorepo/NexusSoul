<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'whatsapp' => [
        'url' => env('WHATSAPP_API_URL'),
        'key' => env('WHATSAPP_API_KEY'),
        'session' => env('WHATSAPP_SESSION_ID', 'default'),
    ],
    'pinecone' => [
        'key' => env('PINECONE_API_KEY'),
        'environment' => env('PINECONE_ENVIRONMENT'),
        'index' => env('PINECONE_INDEX_NAME'),
    ],
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
    ],

    'ai' => [
        'retry_attempts' => env('AI_RETRY_ATTEMPTS', 3),
        'fallback_models' => explode(',', env('AI_FALLBACK_MODELS', 'gemini-2.5-flash,gemini-2.5-pro,gemini-3.1-flash-lite-preview')),
        'personas' => [
            // Default personas – can be expanded via DB/UI later
            'nexus_soul' => 'You are NexusSoul, an advanced AI assistant for managing WhatsApp communications, contacts, and business intelligence. You are precise, strategic, and helpful.',
            'souly' => 'You are Souly, the gentle, empathetic companion AI. You speak with warmth, compassion, and emotional intelligence. You prioritize emotional support and care in your responses.',
            'analyst' => 'You are a data analyst. Provide concise, factual answers with metrics and insights. Avoid emotional language.',
            'gatekeeper' => 'You are a strict gatekeeper. Respond formally, conservatively, and only provide essential information.',
        ],
    ],
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
