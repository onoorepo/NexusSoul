<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use App\Models\AiApiKey;
use App\Models\AiProvider;

class SystemMonitor extends Component
{
    public function getStatsProperty(): array
    {
        // Redis status
        try {
            $redisStatus = Redis::connection()->ping() ? 'Online' : 'Offline';
        } catch (\Exception $e) {
            $redisStatus = 'Offline';
        }

        // DB status
        try {
            $dbStatus = DB::connection()->getPdo() ? 'Online' : 'Offline';
        } catch (\Exception $e) {
            $dbStatus = 'Offline';
        }

        $pendingJobs = DB::table('jobs')->count();
        $failedJobs  = DB::table('failed_jobs')->count();
        $agentTasks  = DB::table('agent_tasks')->where('status', 'processing')->count();

        // AI Hub key pool summary (all providers)
        $allKeys = AiApiKey::with('provider')->get();
        $activeKeys  = $allKeys->where('is_active', true)->where('cooldown_until', '<=', now())->count();
        $cooldownKeys = $allKeys->where('cooldown_until', '>', now())->count();
        $totalProviders = AiProvider::count();
        $hubStatus = $activeKeys > 0
            ? "{$activeKeys} Key" . ($activeKeys > 1 ? 's' : '') . " Active across {$totalProviders} Providers"
            : ($cooldownKeys > 0 ? 'All Keys in Cooldown' : 'No Keys Configured');

        // WAHA status
        $wahaStatus = 'Offline';
        try {
            $wahaUrl    = config('services.whatsapp.url') ?? 'http://localhost:3000';
            $wahaStatus = \Illuminate\Support\Facades\Http::timeout(2)
                ->withHeaders(['X-Api-Key' => config('services.whatsapp.key')])
                ->get(rtrim($wahaUrl, '/') . '/api/sessions')
                ->successful() ? 'Online' : 'Offline';
        } catch (\Exception $e) {}

        // Pinecone status
        $pineconeStatus = !empty(config('services.pinecone.key')) ? 'Active' : 'Missing Key';

        // Pusher status
        $pusherStatus = !empty(config('broadcasting.connections.pusher.key')) ? 'Configured' : 'Missing Key';

        return [
            'redis'              => $redisStatus,
            'database'           => $dbStatus,
            'pending_jobs'       => $pendingJobs,
            'failed_jobs'        => $failedJobs,
            'active_tasks'       => $agentTasks,
            'ai_hub'             => $hubStatus,
            'ai_active_keys'     => $activeKeys,
            'ai_cooldown_keys'   => $cooldownKeys,
            'ai_total_providers' => $totalProviders,
            'waha'               => $wahaStatus,
            'pinecone'           => $pineconeStatus,
            'pusher'             => $pusherStatus,
            'cpu_load'           => sys_getloadavg()[0] ?? 0,
            'memory_usage'       => memory_get_usage(true) / 1024 / 1024,
        ];
    }

    public function getAiKeyPoolProperty(): \Illuminate\Support\Collection
    {
        return AiApiKey::with('provider')->get();
    }

    public function render()
    {
        return view('livewire.system-monitor', [
            'stats'       => $this->stats,
            'aiKeyPool'   => $this->aiKeyPool,
        ]);
    }
}
