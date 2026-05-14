<?php

namespace App\Livewire\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Artisan;
use Livewire\Component;

trait HasCrisisControl
{
    // Crisis Control toggle states
    public bool $aiKillSwitch = false;
    public bool $copilotForce = false;
    public bool $shadowMode = false;
    public bool $dndMode = false;
    public bool $emergencyThrottle = false;

    // Two-step confirmation flags (UI state per toggle)
    public bool $confirmKillSwitch = false;
    public bool $confirmCopilot = false;
    public bool $confirmShadow = false;
    public bool $confirmDnd = false;
    public bool $confirmThrottle = false;
    public bool $confirmRestartHorizon = false;
    public bool $confirmClearCache = false;

    /**
     * Initialize crisis control state from cache.
     * Call from component mount().
     */
    public function mountCrisisControl(): void
    {
        $this->aiKillSwitch       = Cache::get('settings.ai_kill_switch', false);
        $this->copilotForce       = Cache::get('settings.copilot_force', false);
        $this->shadowMode         = Cache::get('settings.shadow_mode', false);
        $this->dndMode            = Cache::get('settings.focus_mode', false);
        $this->emergencyThrottle  = Cache::get('settings.emergency_throttle', false);
    }

    /**
     * Toggle AI Kill Switch (emergency stop).
     * Requires two-step confirmation to prevent accidental activation.
     */
    public function toggleAiKillSwitch(): void
    {
        if (!$this->confirmKillSwitch) {
            $this->confirmKillSwitch = true;
            return;
        }

        $this->aiKillSwitch = !$this->aiKillSwitch;
        Cache::forever('settings.ai_kill_switch', $this->aiKillSwitch);

        $status = $this->aiKillSwitch ? 'STOPPED' : 'RUNNING';
        session()->flash('message', "AI_KILL_SWITCH: All AI processes {$status}.");
        $this->confirmKillSwitch = false;
    }

    /**
     * Toggle Master Copilot Force mode.
     */
    public function toggleCopilotForce(): void
    {
        if (!$this->confirmCopilot) {
            $this->confirmCopilot = true;
            return;
        }

        $this->copilotForce = !$this->copilotForce;
        Cache::forever('settings.copilot_force', $this->copilotForce);

        $status = $this->copilotForce ? 'ENABLED' : 'DISABLED';
        session()->flash('message', "COPILOT_FORCE: Manual override mode {$status}.");
        $this->confirmCopilot = false;
    }

    /**
     * Toggle Shadow Mode (RLHF control — records but does not execute).
     */
    public function toggleShadowMode(): void
    {
        if (!$this->confirmShadow) {
            $this->confirmShadow = true;
            return;
        }

        $this->shadowMode = !$this->shadowMode;
        Cache::forever('settings.shadow_mode', $this->shadowMode);

        $status = $this->shadowMode ? 'ACTIVE' : 'INACTIVE';
        session()->flash('message', "SHADOW_MODE: RLHF observation {$status}.");
        $this->confirmShadow = false;
    }

    /**
     * Toggle Focus / Do-Not-Disturb mode (mutes system-wide notifications).
     */
    public function toggleDndMode(): void
    {
        if (!$this->confirmDnd) {
            $this->confirmDnd = true;
            return;
        }

        $this->dndMode = !$this->dndMode;
        Cache::forever('settings.focus_mode', $this->dndMode);

        $status = $this->dndMode ? 'MUTED' : 'UNMUTED';
        session()->flash('message', "FOCUS_MODE: System notifications {$status}.");
        $this->confirmDnd = false;
    }

    /**
     * Toggle Emergency Throttle (safe-mode API usage — rate-limited).
     */
    public function toggleEmergencyThrottle(): void
    {
        if (!$this->confirmThrottle) {
            $this->confirmThrottle = true;
            return;
        }

        $this->emergencyThrottle = !$this->emergencyThrottle;
        Cache::forever('settings.emergency_throttle', $this->emergencyThrottle);

        $status = $this->emergencyThrottle ? 'ACTIVE' : 'NORMAL';
        session()->flash('message', "EMERGENCY_THROTTLE: API rate-limiting {$status}.");
        $this->confirmThrottle = false;
    }

    /**
     * Restart Laravel Horizon queue worker.
     * Executes: `php artisan horizon:restart`
     */
    public function restartHorizon(): void
    {
        if (!$this->confirmRestartHorizon) {
            $this->confirmRestartHorizon = true;
            return;
        }

        try {
            Artisan::call('horizon:restart');
            $output = Artisan::output();
            session()->flash('message', 'HORIZON_RESTART: Queue workers restarting. ' . trim($output));
        } catch (\Exception $e) {
            session()->flash('error', 'HORIZON_RESTART_FAILED: ' . $e->getMessage());
        } finally {
            $this->confirmRestartHorizon = false;
        }
    }

    /**
     * Clear application cache.
     * Executes: `php artisan cache:clear`
     */
    public function clearAppCache(): void
    {
        if (!$this->confirmClearCache) {
            $this->confirmClearCache = true;
            return;
        }

        try {
            Artisan::call('cache:clear');
            session()->flash('message', 'CACHE_CLEAR: All application cache flushed.');
        } catch (\Exception $e) {
            session()->flash('error', 'CACHE_CLEAR_FAILED: ' . $e->getMessage());
        } finally {
            $this->confirmClearCache = false;
        }
    }
}
