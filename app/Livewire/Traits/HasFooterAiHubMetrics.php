<?php

namespace App\Livewire\Traits;

use App\Models\AiAuditLog;
use App\Models\Vector;
use App\Models\AiApiKey;
use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\PineconeService;

trait HasFooterAiHubMetrics
{
    public int $aiHubLatencyMs = 0;
    public bool $pineconeHealthy = false;
    public float $latestCosineScore = 0.0;
    public int $memoryDecayCount = 0;
    public float $vectorCacheHitRate = 0.0;
    public float $dailyTokenCost = 0.0;
    public float $keyPoolDepletionPercent = 0.0;
    public float $monthlyTokenBudgetUsed = 0.0;
    public int $keysInCooldown = 0;
    public string $cooldownTimer = '00:00';
    public bool $finOpsEmergency = false;
    public float $dailyBudgetThreshold = 0.0;
    public int $activeProviders = 0;

    public function mountFooterAiHubMetrics(): void
    {
        $this->collectAiHubMetrics();
        $this->startAiHubTicker();
    }

    public function collectAiHubMetrics(): void
    {
        $this->aiHubLatencyMs = $this->getAiHubLatencyMs();
        $this->pineconeHealthy = $this->getPineconeHealth();
        $this->latestCosineScore = $this->getLatestCosineScore();
        $this->memoryDecayCount = $this->getMemoryDecayCount();
        $this->vectorCacheHitRate = $this->getVectorCacheHitRate();
        $this->dailyTokenCost = $this->getDailyTokenCost();
        $this->keyPoolDepletionPercent = $this->getKeyPoolDepletionPercent();
        $this->monthlyTokenBudgetUsed = $this->getMonthlyTokenBudgetUsed();
        $this->keysInCooldown = $this->getKeysInCooldown();
        $this->cooldownTimer = $this->getCooldownTimer();
        $this->finOpsEmergency = $this->checkFinOpsEmergency();
        $this->activeProviders = $this->getActiveProvidersCount();
    }

    public function getAiHubLatencyMs(): int
    {
        $lastLog = AiAuditLog::orderByDesc('created_at')->first();
        if ($lastLog && $lastLog->duration_ms) {
            return (int) $lastLog->duration_ms;
        }
        return 0;
    }

    public function getPineconeHealth(): bool
    {
        try {
            $pinecone = app(PineconeService::class);
            $health = $pinecone->health();
            return $health === 'healthy' || $health === true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getLatestCosineScore(): float
    {
        $lastLog = AiAuditLog::orderByDesc('created_at')->first();
        if ($lastLog && $lastLog->cosine_similarity !== null) {
            return round($lastLog->cosine_similarity * 100, 2);
        }
        return 0.0;
    }

    public function getMemoryDecayCount(): int
    {
        if (!Schema::hasTable('vectors')) {
            return 0;
        }

        return Vector::where('decay_flag', true)->count();
    }

    public function getVectorCacheHitRate(): float
    {
        try {
            $hits = Redis::get('stats:cache:hits') ?? 0;
            $misses = Redis::get('stats:cache:misses') ?? 0;
            $total = (int)$hits + (int)$misses;

            if ($total === 0) {
                return 0.0;
            }

            return round(((int)$hits / $total) * 100, 2);
        } catch (\Exception $e) {
            return 0.0;
        }
    }

    public function getDailyTokenCost(): float
    {
        $today = now()->toDateString();
        $cacheKey = "finops:daily_cost:{$today}";

        $cost = Cache::get($cacheKey);
        if ($cost !== null) {
            return (float) $cost;
        }

        if (!Schema::hasTable('ai_audit_logs')) {
            return 0.0;
        }

        $logs = AiAuditLog::whereDate('created_at', $today)->get();

        $totalCost = 0.0;
        foreach ($logs as $log) {
            if ($log->model_id && $log->tokens_total) {
                $model = AiModel::where('model_id', $log->model_id)->first();
                if ($model && isset($model->pricing['per_1k_tokens'])) {
                    $pricePer1k = $model->pricing['per_1k_tokens'];
                    $costForLog = ($log->tokens_total / 1000) * $pricePer1k;
                    $totalCost += $costForLog;
                }
            }
        }

        Cache::put($cacheKey, $totalCost, now()->addHours(6));
        return round($totalCost, 4);
    }

    public function getKeyPoolDepletionPercent(): float
    {
        if (!Schema::hasTable('ai_api_keys')) {
            return 0.0;
        }

        $total = AiApiKey::count();
        if ($total === 0) {
            return 0.0;
        }

        $active = AiApiKey::where('is_active', true)->count();
        $depletion = (($total - $active) / $total) * 100;

        return round($depletion, 2);
    }

    public function getMonthlyTokenBudgetUsed(): float
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();
        $cacheKey = "finops:monthly_budget:" . now()->format('Y-m');

        $tokensUsed = Cache::get($cacheKey);
        if ($tokensUsed !== null) {
            $this->monthlyTokenBudgetUsed = round(($tokensUsed / 1000000) * 100, 2);
            return $this->monthlyTokenBudgetUsed;
        }

        if (!Schema::hasTable('ai_audit_logs')) {
            return 0.0;
        }

        $tokens = AiAuditLog::whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum(DB::raw('COALESCE(tokens_in, 0) + COALESCE(tokens_out, 0)'));

        Cache::put($cacheKey, $tokens, now()->addHours(6));
        $this->monthlyTokenBudgetUsed = round(($tokens / 1000000) * 100, 2);
        return $this->monthlyTokenBudgetUsed;
    }

    public function getKeysInCooldown(): int
    {
        if (!Schema::hasTable('ai_api_keys')) {
            return 0;
        }

        return AiApiKey::where('is_active', true)
            ->whereNotNull('cooldown_until')
            ->where('cooldown_until', '>', now())
            ->count();
    }

    public function getCooldownTimer(): string
    {
        $cooldownKey = AiApiKey::where('is_active', true)
            ->whereNotNull('cooldown_until')
            ->where('cooldown_until', '>', now())
            ->orderBy('cooldown_until')
            ->first();

        if (!$cooldownKey) {
            return '00:00';
        }

        $remaining = now()->diffInSeconds($cooldownKey->cooldown_until);
        if ($remaining <= 0) {
            return '00:00';
        }

        $minutes = floor($remaining / 60);
        $seconds = $remaining % 60;
        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    public function checkFinOpsEmergency(): bool
    {
        $this->dailyBudgetThreshold = config('finops.daily_budget_threshold_usd', 100.0);
        $currentCost = $this->getDailyTokenCost();
        return $currentCost >= $this->dailyBudgetThreshold;
    }

    protected function getActiveProvidersCount(): int
    {
        if (!Schema::hasTable('ai_providers')) {
            return 0;
        }

        return AiProvider::where('is_active', true)->count();
    }

    public function startAiHubTicker(): void
    {
        if (property_exists($this, 'refreshAiHubMetrics')) {
            $this->refreshAiHubMetrics = true;
        }
    }

    public function refreshAiHubMetrics(): void
    {
        $this->collectAiHubMetrics();
    }

    public function aiHubMetricsListeners(): array
    {
        return [
            'refreshAiHubMetrics' => 'collectAiHubMetrics',
            'ai-call-completed' => 'refreshLatency',
            'pinecone-status-changed' => 'collectAiHubMetrics',
        ];
    }

    public function refreshLatency(): void
    {
        $this->aiHubLatencyMs = $this->getAiHubLatencyMs();
    }
}
