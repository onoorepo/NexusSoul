<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Webhook\WhatsAppWebhookController;


Route::post('/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle']);
Route::post('/waha/webhook', [WhatsAppWebhookController::class, 'handle']);

// Debug endpoint - logs raw WAHA payload to laravel.log
Route::post('/waha/debug', function (Request $request) {
    \Illuminate\Support\Facades\Log::info('WAHA_DEBUG_PAYLOAD', $request->all());
    return response()->json(['logged' => true]);
});
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('tasks')->group(function () {
    Route::post('{id}/control', [App\Http\Controllers\Api\AgentTaskController::class, 'control']);
    Route::get('{id}/registry', [App\Http\Controllers\Api\AgentTaskController::class, 'registry']);
    Route::get('{id}', [App\Http\Controllers\Api\AgentTaskController::class, 'show']);
});
Route::post('/log-error', function (Illuminate\Http\Request $request) {
    Log::error('Client-side error: ' . json_encode($request->all()));
    return response()->json(['status' => 'logged']);
});

Route::prefix('hub/contacts')->group(function () {
    // Composite
    Route::get('{id}/profile', [App\Http\Controllers\Api\ContactApiController::class, 'profile']);
    Route::get('{id}/agent-context', [App\Http\Controllers\Api\ContactApiController::class, 'agentContext']);
    
    // Atomic Retrieval
    Route::get('{id}/info', [App\Http\Controllers\Api\ContactApiController::class, 'info']);
    Route::get('{id}/memories', [App\Http\Controllers\Api\ContactApiController::class, 'memories']);
    Route::get('{id}/rules', [App\Http\Controllers\Api\ContactApiController::class, 'rules']);
    Route::get('{id}/notes', [App\Http\Controllers\Api\ContactApiController::class, 'notes']);
    
    // Actions
    Route::post('{id}/attribute', [App\Http\Controllers\Api\ContactApiController::class, 'updateAttribute']);
    Route::post('{id}/memorize', [App\Http\Controllers\Api\ContactApiController::class, 'memorize']);
    Route::post('{id}/append', [App\Http\Controllers\Api\ContactApiController::class, 'append']);
});

// ========== AI Hub API ==========
// All /ai/* endpoints require authentication
Route::middleware('auth:sanctum')->prefix('ai')->group(function () {
    // List all available providers
    Route::get('/providers', function () {
        $providers = collect(config('ai-hub.providers', []))->map(function ($class, $slug) {
            return ['slug' => $slug, 'name' => (new $class(''))->getName()];
        })->values();
        return response()->json($providers);
    });

    // List models for a provider
    Route::get('/models/{provider}', function (string $provider) {
        $service = app(\App\Services\AiModelSyncService::class);
        // Use provider's own listModels directly if no DB sync yet
        $config = config("ai-hub.providers.{$provider}");
        if (!$config) {
            return response()->json(['error' => 'Unknown provider'], 404);
        }
        // Resolve a key to instantiate
        $key = config("ai-hub.api_keys.{$provider}", '');
        if (is_array($key)) $key = $key['api_key'] ?? '';
        else $key = explode(',', (string)$key)[0] ?? '';
        $instance = new $config($key);
        $models = $instance->listModels();
        return response()->json($models);
    });

    // Generate content (single request)
    Route::post('/generate', function (Illuminate\Http\Request $request) {
        $service = app(\App\Services\AiHubOrchestratorService::class);
        $messages = $request->input('messages', []);
        $provider = $request->input('provider');
        $model = $request->input('model');
        $chain = $request->input('chain');
        $options = $request->input('options', []);
        $response = $service->execute($messages, $provider, $model, $chain, $options);
        if ($response->isSuccess()) {
            return response()->json($response);
        }
        return response()->json(['error' => $response->error], 400);
    });

    // Compare across multiple models
    Route::post('/compare', function (Illuminate\Http\Request $request) {
        $service = app(\App\Services\AiHubOrchestratorService::class);
        $prompt = $request->input('prompt');
        $targets = $request->input('targets', []); // ['provider:model', ...]
        $options = $request->input('options', []);
        $results = [];
        foreach ($targets as $target) {
            [$provider, $model] = explode(':', $target, 2);
            $key = Str::uuid()->toString();
            $results[$target] = $service->execute(
                [['role' => 'user', 'content' => $prompt]],
                $provider,
                $model,
                null,
                $options,
                $key
            );
        }
        return response()->json($results);
    });

    // Usage report (admin)
    Route::get('/usage', function (Illuminate\Http\Request $request) {
        $audit = app(\App\Services\AiAuditLogger::class);
        $from = $request->query('from');
        $to = $request->query('to');
        $report = $audit->getUsageReport($from, $to);
        return response()->json($report);
    });

    // Cost report
    Route::get('/cost', function (Illuminate\Http\Request $request) {
        $audit = app(\App\Services\AiAuditLogger::class);
        $days = (int)($request->query('days', 30));
        $report = $audit->getDailyCostReport($days);
        return response()->json($report);
    });

    // Cache management (clear all)
    Route::post('/cache/clear', function () {
        $cache = app(\App\Services\AiCacheManager::class);
        $cache->clear();
        return response()->json(['status' => 'cache cleared']);
    });
});
