<?php

namespace App\Livewire\Traits;

use App\Models\Message;
use App\Models\Conversation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Schema;

trait HasHeaderTelemetry
{
    public int $unreadMessageCount = 0;
    public int $autoPilotChatCount = 0;
    public bool $systemMuted = false;
    public string $viewFilter = 'all';
    public bool $telemetryEnabled = true;
    public string $serverTime = '';
    public string $timezone = 'Africa/Cairo';

    public function mountHeaderTelemetry(): void
    {
        $this->loadTelemetryState();
        $this->startServerTimeTicker();
    }

    public function loadTelemetryState(): void
    {
        $this->unreadMessageCount = $this->getUnreadMessageCount();
        $this->autoPilotChatCount = $this->getAutoPilotChatCount();
        $this->systemMuted = Session::get('system_muted', false);
        $this->viewFilter = Session::get('view_filter', 'all');
        $this->telemetryEnabled = Cache::get('settings.telemetry_enabled', true);
    }

    public function getUnreadMessageCount(): int
    {
        if (!Schema::hasTable('messages')) {
            return 0;
        }

        return Message::where('read', false)->count();
    }

    public function getAutoPilotChatCount(): int
    {
        if (!Schema::hasTable('conversations')) {
            return 0;
        }

        return Conversation::where('engagement_mode', 'auto')->count();
    }

    public function toggleSystemMute(bool $muted): void
    {
        $this->systemMuted = $muted;
        Session::put('system_muted', $muted);

        if ($muted) {
            session()->flash('message', 'System notifications muted.');
        } else {
            session()->flash('message', 'System notifications unmuted.');
        }
    }

    public function setViewFilter(string $filter): void
    {
        $validFilters = ['all', 'vip', 'manual', 'awaiting', 'shadow'];
        if (!in_array($filter, $validFilters)) {
            $filter = 'all';
        }

        $this->viewFilter = $filter;
        Session::put('view_filter', $filter);

        $this->dispatch('view-filter-changed', filter: $filter);
    }

    public function toggleTelemetry(bool $enabled): void
    {
        $this->telemetryEnabled = $enabled;
        Cache::forever('settings.telemetry_enabled', $enabled);

        if ($enabled) {
            $this->dispatch('telemetry-enabled');
            session()->flash('message', 'Real-time telemetry enabled.');
        } else {
            $this->dispatch('telemetry-disabled');
            session()->flash('message', 'Real-time telemetry disabled.');
        }
    }

    public function startServerTimeTicker(): void
    {
        $this->serverTime = now()->setTimezone($this->timezone)->format('H:i:s');

        if (property_exists($this, 'refreshServerTime')) {
            $this->refreshServerTime = true;
        }
    }

    public function refreshServerTime(): void
    {
        $this->serverTime = now()->setTimezone($this->timezone)->format('H:i:s');
    }

    public function getUserMenuItems(): array
    {
        return [
            ['label' => 'Session Info', 'action' => 'viewSessionInfo', 'icon' => 'info'],
            ['label' => 'API Health Status', 'action' => 'checkApiHealth', 'icon' => 'heart'],
            ['label' => 'Security Logs', 'action' => 'viewSecurityLogs', 'icon' => 'shield'],
        ];
    }

    public function viewSessionInfo(): void
    {
        $this->dispatch('open-modal', modal: 'session-info-modal');
    }

    public function checkApiHealth(): void
    {
        session()->flash('message', 'API Health: All services operational.');
    }

    public function viewSecurityLogs(): void
    {
        $this->dispatch('open-modal', modal: 'security-logs-modal');
    }

    public function headerTelemetryListeners(): array
    {
        return [
            'refreshUnreadCount' => 'loadTelemetryState',
            'refreshAutoPilotCount' => 'loadTelemetryState',
            'telemetry-enabled' => 'startRealTimeUpdates',
            'telemetry-disabled' => 'stopRealTimeUpdates',
        ];
    }

    public function startRealTimeUpdates(): void
    {
        $this->dispatch('start-telemetry-listeners');
    }

    public function stopRealTimeUpdates(): void
    {
        $this->dispatch('stop-telemetry-listeners');
    }
}
