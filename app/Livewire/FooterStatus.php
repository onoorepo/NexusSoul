<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\AiApiKey;
use App\Models\AiProvider;
use App\Services\AiHubOrchestratorService;
use App\Services\AiAuditLogger;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class FooterStatus extends Component
{
    public function render()
    {
        // Database status
        $dbStatus = true;
        try { 
            DB::connection()->getPdo(); 
        } catch (\Exception $e) { 
            $dbStatus = false; 
        }

        // Redis status
        $redisStatus = true;
        try {
            Redis::connect('127.0.0.1', 6379);
            Redis::ping();
        } catch (\Exception $e) { 
            $redisStatus = false; 
        }

        // AI Hub status - check if at least one active provider with keys exists
        $aiHubStatus = false;
        $totalKeys = 0;
        $activeKeys = 0;
        $cooldownKeys = 0;
        
        try {
            // Count total keys across all providers
            $totalKeys = AiApiKey::count();
            
            // Count active (is_active = true) keys
            $activeKeys = AiApiKey::where('is_active', true)->count();
            
            // Count keys currently in cooldown
            $cooldownKeys = AiApiKey::where('is_active', true)
                ->whereNotNull('cooldown_until')
                ->where('cooldown_until', '>', now())
                ->count();
            
            // AI Hub is considered "healthy" if we have at least one active key not in cooldown
            $aiHubStatus = ($activeKeys - $cooldownKeys) > 0;
        } catch (\Exception $e) {
            // Table doesn't exist or other error
            $aiHubStatus = false;
        }

        // Get active providers count
        $activeProviders = 0;
        try {
            $activeProviders = AiProvider::where('is_active', true)->count();
        } catch (\Exception $e) {
            $activeProviders = 0;
        }

        // Pusher status
        $pusherStatus = !empty(config('broadcasting.connections.pusher.key'));

        // Pinecone status
        $pineconeStatus = !empty(config('services.pinecone.key'));

        // Waha (WhatsApp) status - assume true if configured
        $wahaStatus = !empty(config('services.whatsapp.token'));

        return view('livewire.footer-status', [
            'dbStatus' => $dbStatus,
            'redisStatus' => $redisStatus,
            'pusherStatus' => $pusherStatus,
            'pineconeStatus' => $pineconeStatus,
            'aiHubStatus' => $aiHubStatus,
            'aiCooldownCount' => $cooldownKeys,
            'wahaStatus' => $wahaStatus,
        ]);
    }
}
