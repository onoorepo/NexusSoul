<?php

namespace App\Services;

use App\Models\AiAuditLog; // We'll create model if needed
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * AiAuditLogger: Comprehensive audit logging for AI Hub requests.
 *
 * Logs every request/response with cost, tokens, latency, cache hit, errors.
 */
class AiAuditLogger
{
    /**
     * Log an incoming request (before execution).
     *
     * @param string $sessionId Unique request/session identifier
     * @param string $provider Provider slug
     * @param string $model Model ID
     * @param array $requestData Payload (sanitized)
     * @param int|null $apiKeyId
     */
    public function logRequest(string $sessionId, string $provider, string $model, array $requestData, ?int $apiKeyId = null): void
    {
        if (!config('ai-hub.audit.enabled', true)) {
            return;
        }
        try {
            DB::table('ai_audit_logs')->insert([
                'session_id' => $sessionId,
                'provider' => $provider,
                'model' => $model,
                'api_key_id' => $apiKeyId,
                'request_payload' => json_encode($requestData),
                'created_at' => now(),
            ]);
        } catch (\Exception $e) {
            Log::error('AiAuditLogger: Failed to log request: ' . $e->getMessage());
        }
    }

    /**
     * Log successful response.
     */
    public function logResponse(string $sessionId, array $responseData, int $tokensIn, int $tokensOut, int $latencyMs, ?float $costMicroCents = null, bool $cacheHit = false): void
    {
        if (!config('ai-hub.audit.enabled', true)) {
            return;
        }
        try {
            DB::table('ai_audit_logs')
                ->where('session_id', $sessionId)
                ->update([
                    'response_payload' => json_encode($responseData),
                    'tokens_in' => $tokensIn,
                    'tokens_out' => $tokensOut,
                    'latency_ms' => $latencyMs,
                    'cost_micro_cents' => $costMicroCents,
                    'cache_hit' => $cacheHit,
                    'updated_at' => now(),
                ]);
        } catch (\Exception $e) {
            Log::error('AiAuditLogger: Failed to log response: ' . $e->getMessage());
        }
    }

    /**
     * Log a failure.
     */
    public function logFailure(string $sessionId, string $error, string $errorType = null): void
    {
        if (!config('ai-hub.audit.enabled', true)) {
            return;
        }
        try {
            DB::table('ai_audit_logs')
                ->where('session_id', $sessionId)
                ->update([
                    'error' => substr($error, 0, 65535),
                    'error_type' => $errorType,
                    'updated_at' => now(),
                ]);
        } catch (\Exception $e) {
            Log::error('AiAuditLogger: Failed to log failure: ' . $e->getMessage());
        }
    }

    /**
     * Get usage report grouped by provider/model for a date range.
     */
    public function getUsageReport(?string $from = null, ?string $to = null): array
    {
        $query = DB::table('ai_audit_logs')
            ->select('provider', 'model', DB::raw('COUNT(*) as requests'), DB::raw('SUM(tokens_in) as tokens_in'), DB::raw('SUM(tokens_out) as tokens_out'), DB::raw('SUM(latency_ms) as total_latency'))
            ->whereNotNull('response_payload');

        if ($from) $query->where('created_at', '>=', $from);
        if ($to) $query->where('created_at', '<=', $to);

        return $query->groupBy('provider', 'model')->get()->toArray();
    }

    /**
     * Get daily cost for the last N days.
     */
    public function getDailyCostReport(int $days = 30): array
    {
        return DB::table('ai_audit_logs')
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(cost_micro_cents) / 1000000 as cost_cents')
            )
            ->whereNotNull('cost_micro_cents')
            ->where('created_at', '>=', now()->subDays($days))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get()
            ->toArray();
    }

    /**
     * Get monthly cost.
     */
    public function getMonthlyCostReport(int $months = 12): array
    {
        return DB::table('ai_audit_logs')
            ->select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as month'),
                DB::raw('SUM(cost_micro_cents) / 1000000 as cost_cents')
            )
            ->whereNotNull('cost_micro_cents')
            ->where('created_at', '>=', now()->subMonths($months))
            ->groupBy(DB::raw('DATE_FORMAT(created_at, "%Y-%m")'))
            ->orderBy('month')
            ->get()
            ->toArray();
    }

    /**
     * Purge logs older than retention period.
     */
    public function purgeOldLogs(?int $retentionDays = null): int
    {
        $retention = $retentionDays ?? config('ai-hub.audit.retention_days', 90);
        $deleted = DB::table('ai_audit_logs')
            ->where('created_at', '<', now()->subDays($retention))
            ->delete();
        return $deleted;
    }
}
