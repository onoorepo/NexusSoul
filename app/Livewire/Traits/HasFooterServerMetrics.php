<?php

namespace App\Livewire\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use App\Services\WahaService;

trait HasFooterServerMetrics
{
    public array $cpuHistory = [];
    public float $ramUsagePercent = 0;
    public int $ramUsedMb = 0;
    public int $ramTotalMb = 0;
    public string $redisMemoryUsed = '0 MB';
    public int $activeQueueWorkers = 0;
    public array $loadAverage = [0, 0, 0];
    public int $wahaPingMs = 0;
    public bool $wahaHealthy = false;
    public int $webhooksPerMinute = 0;
    public string $activeLidSession = 'None';
    public int $pendingOutboundMessages = 0;
    public int $wahaRateLimitRemaining = 0;
    public int $wahaRateLimitMax = 0;

    public function mountFooterServerMetrics(): void
    {
        $this->collectServerMetrics();
        $this->startMetricsTicker();
    }

    public function collectServerMetrics(): void
    {
        $this->cpuHistory = $this->getCpuHistory();
        $this->ramUsagePercent = $this->getRamUsagePercent();
        $this->ramUsedMb = $this->getRamUsedMb();
        $this->ramTotalMb = $this->getRamTotalMb();
        $this->redisMemoryUsed = $this->getRedisMemoryUsed();
        $this->activeQueueWorkers = $this->getActiveQueueWorkers();
        $this->loadAverage = $this->getLoadAverage();
        $this->collectWahaMetrics();
    }

    public function getCpuHistory(): array
    {
        $key = 'metrics:cpu:history';
        $history = Cache::get($key, []);

        if (empty($history)) {
            $load = sys_getloadavg();
            $current = $load[0] ?? 0;
            $history = array_fill(0, 60, $current);
        } else {
            $load = sys_getloadavg();
            $current = $load[0] ?? 0;
            array_shift($history);
            $history[] = $current;
        }

        Cache::put($key, $history, now()->addMinutes(2));
        return $history;
    }

    public function getRamUsagePercent(): float
    {
        if (function_exists('memory_get_usage')) {
            $used = memory_get_usage(true);
            $total = $this->getTotalMemoryMb() * 1024 * 1024;
            return round(($used / $total) * 100, 1);
        }
        return 0;
    }

    public function getRamUsedMb(): int
    {
        return function_exists('memory_get_usage') ? round(memory_get_usage(true) / 1024 / 1024) : 0;
    }

    public function getRamTotalMb(): int
    {
        return $this->getTotalMemoryMb();
    }

    public function getTotalMemoryMb(): int
    {
        $free = 0;
        $total = 0;
        if (is_readable('/proc/meminfo')) {
            $meminfo = file_get_contents('/proc/meminfo');
            preg_match('/MemTotal:\s+(\d+)\s+kB/', $meminfo, $totalMatches);
            preg_match('/MemFree:\s+(\d+)\s+kB/', $meminfo, $freeMatches);
            $total = isset($totalMatches[1]) ? (int)$totalMatches[1] / 1024 : 0;
            $free = isset($freeMatches[1]) ? (int)$freeMatches[1] / 1024 : 0;
        }
        return max($total, 4096);
    }

    public function getRedisMemoryUsed(): string
    {
        try {
            $info = Redis::info('memory');
            $used = $info['used_memory_human'] ?? '0 B';
            return $used;
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    public function getActiveQueueWorkers(): int
    {
        try {
            $workers = Cache::get('horizon:workers', []);
            return is_array($workers) ? count($workers) : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getLoadAverage(): array
    {
        $load = sys_getloadavg();
        return [
            round($load[0] ?? 0, 2),
            round($load[1] ?? 0, 2),
            round($load[2] ?? 0, 2),
        ];
    }

    public function collectWahaMetrics(): void
    {
        try {
            $start = microtime(true);
            $response = Http::timeout(2)->get(config('services.waha.url', 'http://wa:3000') . '/health');
            $this->wahaPingMs = round((microtime(true) - $start) * 1000);
            $this->wahaHealthy = $response->successful();
        } catch (\Exception $e) {
            $this->wahaPingMs = 0;
            $this->wahaHealthy = false;
        }

        $this->webhooksPerMinute = $this->getWebhooksPerMinute();
        $this->activeLidSession = $this->getActiveLidSession();
        $this->pendingOutboundMessages = $this->getPendingOutboundCount();
        $this->wahaRateLimitRemaining = $this->getWahaRateLimitRemaining();
        $this->wahaRateLimitMax = $this->getWahaRateLimitMax();
    }

    public function getWebhooksPerMinute(): int
    {
        $key = 'stats:webhooks:per_min';
        $count = Redis::get($key);
        return $count ? (int)$count : 0;
    }

    public function getActiveLidSession(): string
    {
        try {
            $response = Http::timeout(2)->get(config('services.waha.url', 'http://wa:3000') . '/sessions/active');
            if ($response->successful()) {
                $data = $response->json();
                return $data['name'] ?? $data['session'] ?? 'Active';
            }
        } catch (\Exception $e) {
            // fall through
        }
        return 'None';
    }

    public function getPendingOutboundCount(): int
    {
        try {
            $queueName = config('services.waha.queue', 'wa:outbound');
            $length = Redis::llen("queue:{$queueName}");
            return $length ?: 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getWahaRateLimitRemaining(): int
    {
        try {
            $response = Http::timeout(2)->get(config('services.waha.url', 'http://wa:3000') . '/health');
            $remaining = $response->header('X-RateLimit-Remaining');
            return $remaining ? (int)$remaining : 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getWahaRateLimitMax(): int
    {
        try {
            $response = Http::timeout(2)->get(config('services.waha.url', 'http://wa:3000') . '/health');
            $limit = $response->header('X-RateLimit-Limit');
            return $limit ? (int)$limit : 100;
        } catch (\Exception $e) {
            return 100;
        }
    }

    public function startMetricsTicker(): void
    {
        if (property_exists($this, 'refreshMetrics')) {
            $this->refreshMetrics = true;
        }
    }

    public function refreshMetrics(): void
    {
        $this->collectServerMetrics();
    }

    public function serverMetricsListeners(): array
    {
        return [
            'refreshServerMetrics' => 'collectServerMetrics',
            'waha-health-check' => 'collectWahaMetrics',
        ];
    }
}
