<?php

namespace App\Livewire\Traits;

use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Http;
use App\Models\DeepWorkSession;
use App\Models\AiAuditLog;

trait HasFooterQuickActions
{
    public bool $pomodoroActive = false;
    public int $pomodoroMinutes = 25;
    public int $pomodoroSeconds = 0;
    public bool $globalAudioMuted = false;
    public int $distractionCount = 0;
    public string $musicStatus = 'Not playing';
    public string $copiedItem = '';
    public string $gitStatus = 'unknown';
    public bool $scratchpadOpen = false;
    public string $scratchpadContent = '';
    public string $systemIp = '';
    public string $lastAiOutput = '';
    public string $webhookUrl = '';
    public array $shortcuts = [
        'sidebarCollapsed' => false,
        'websocketConnected' => true,
        'pollingRate' => '5s',
        'sessionCountdown' => 'active',
        'uiGlowEnabled' => true,
    ];
    public array $envBadges = [];

    public function mountFooterQuickActions(): void
    {
        $this->loadQuickState();
        $this->systemIp = $this->getSystemIp();
        $this->webhookUrl = config('services.waha.webhook_url', '');
        $this->lastAiOutput = $this->getLastAiOutput();
        $this->loadEnvBadges();
        $this->startPomodoroTicker();
    }

    public function loadQuickState(): void
    {
        $this->globalAudioMuted = Session::get('global_audio_muted', false);
        $this->distractionCount = Session::get('distraction_count', 0);
        $this->scratchpadContent = Cache::get('scratchpad_content', '');
        $this->shortcuts = Cache::get('ui_shortcuts', $this->shortcuts);

        $activeSession = DeepWorkSession::where('user_id', auth()->id())
            ->where('ended_at', null)
            ->first();
        $this->pomodoroActive = (bool) $activeSession;
        if ($activeSession) {
            $this->pomodoroMinutes = $activeSession->remaining_minutes ?? 25;
            $this->pomodoroSeconds = $activeSession->remaining_seconds ?? 0;
        }

        $this->gitStatus = $this->getGitStatus();
    }

    public function togglePomodoro(): void
    {
        if ($this->pomodoroActive) {
            $this->stopPomodoro();
        } else {
            $this->startPomodoro();
        }
    }

    public function startPomodoro(): void
    {
        $session = DeepWorkSession::create([
            'user_id' => auth()->id(),
            'duration_minutes' => 25,
            'remaining_minutes' => 25,
            'remaining_seconds' => 0,
            'started_at' => now(),
        ]);

        $this->pomodoroActive = true;
        $this->pomodoroMinutes = 25;
        $this->pomodoroSeconds = 0;

        session()->flash('message', 'Pomodoro started — 25 min focus session.');
    }

    public function stopPomodoro(): void
    {
        $session = DeepWorkSession::where('user_id', auth()->id())
            ->where('ended_at', null)
            ->first();

        if ($session) {
            $session->update(['ended_at' => now()]);
        }

        $this->pomodoroActive = false;
        $this->pomodoroMinutes = 25;
        $this->pomodoroSeconds = 0;

        session()->flash('message', 'Pomodoro stopped.');
    }

    public function tickPomodoro(): void
    {
        if (!$this->pomodoroActive) {
            return;
        }

        if ($this->pomodoroSeconds > 0) {
            $this->pomodoroSeconds--;
        } elseif ($this->pomodoroMinutes > 0) {
            $this->pomodoroMinutes--;
            $this->pomodoroSeconds = 59;
        } else {
            $this->pomodoroActive = false;
            $this->dispatch('pomodoro-complete');
            session()->flash('message', 'Pomodoro complete! Take a break.');
        }
    }

    public function toggleGlobalAudio(): void
    {
        $this->globalAudioMuted = !$this->globalAudioMuted;
        Session::put('global_audio_muted', $this->globalAudioMuted);

        if ($this->globalAudioMuted) {
            session()->flash('message', 'Global audio muted.');
        } else {
            session()->flash('message', 'Global audio unmuted.');
        }
    }

    public function getGitStatus(): string
    {
        try {
            $process = Process::run('git status --porcelain');
            $output = trim($process->output());

            if (empty($output)) {
                return 'clean';
            }

            $lines = explode("\n", $output);
            $total = count(array_filter($lines, fn($l) => strlen($l) >= 2));

            return "{$total} changed";
        } catch (\Exception $e) {
            return 'error';
        }
    }

    public function refreshGitStatus(): void
    {
        $this->gitStatus = $this->getGitStatus();
    }

    public function trackDistraction(): void
    {
        $this->distractionCount++;
        Session::put('distraction_count', $this->distractionCount);
    }

    public function getMusicStatus(): string
    {
        return $this->musicStatus;
    }

    public function refreshMusicStatus(): void
    {
        try {
            if (config('services.spotify.enabled')) {
                $token = Cache::get('spotify:access_token');
                if ($token) {
                    $response = Http::withToken($token)
                        ->get('https://api.spotify.com/v1/me/player/currently-playing');

                    if ($response->successful()) {
                        $data = $response->json();
                        $track = $data['item'] ?? [];
                        $this->musicStatus = $track['name'] ?? 'Not playing';
                    } else {
                        $this->musicStatus = 'Not playing';
                    }
                }
            }
        } catch (\Exception $e) {
            $this->musicStatus = 'Error';
        }
    }

    public function copyToClipboard(string $item): void
    {
        $text = match ($item) {
            'ip' => $this->systemIp,
            'ai_output' => $this->lastAiOutput,
            'webhook' => $this->webhookUrl,
            default => '',
        };

        if ($text) {
            $this->copiedItem = $text;
            $this->dispatch('copy-to-clipboard', text: $text);
            session()->flash('message', "Copied: {$text}");
        }
    }

    public function toggleScratchpad(): void
    {
        $this->scratchpadOpen = !$this->scratchpadOpen;
    }

    public function saveScratchpad(string $content = null): void
    {
        $this->scratchpadContent = $content ?? $this->scratchpadContent;
        Cache::forever('scratchpad_content', $this->scratchpadContent);
        session()->flash('message', 'Scratchpad saved.');
    }

    public function clearScratchpad(): void
    {
        $this->scratchpadContent = '';
        Cache::forget('scratchpad_content');
        session()->flash('message', 'Scratchpad cleared.');
    }

    public function toggleShortcut(string $key): void
    {
        if (isset($this->shortcuts[$key])) {
            $this->shortcuts[$key] = !$this->shortcuts[$key];
            Cache::forever('ui_shortcuts', $this->shortcuts);

            $this->dispatch('shortcut-toggled', key: $key, value: $this->shortcuts[$key]);
        }
    }

    public function getSystemIp(): string
    {
        try {
            $ip = gethostbyname(gethostname());
            return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
        } catch (\Exception $e) {
            return '127.0.0.1';
        }
    }

    public function getLastAiOutput(): string
    {
        try {
            $log = AiAuditLog::orderByDesc('created_at')->first();
            return $log && $log->response_preview
                ? substr($log->response_preview, 0, 100)
                : 'No recent AI output';
        } catch (\Exception $e) {
            return 'N/A';
        }
    }

    public function loadEnvBadges(): void
    {
        $this->envBadges = [
            'App_Env' => config('app.env', 'production'),
            'Debug_Mode' => config('app.debug', false) ? 'ON' : 'OFF',
            'SSL_Age' => $this->getSslAge(),
            'Firewall_Status' => $this->getFirewallStatus(),
            'DB_Lock_Status' => $this->getDbLockStatus(),
        ];
    }

    public function getSslAge(): string
    {
        try {
            $certPath = config('ssl.cert_path', '/etc/ssl/certs/ssl-cert-snakeoil.pem');
            if (file_exists($certPath)) {
                $certInfo = openssl_x509_parse(file_get_contents($certPath));
                if ($certInfo && isset($certInfo['validTo_time_t'])) {
                    $validTo = $certInfo['validTo_time_t'];
                    $daysLeft = ceil(($validTo - time()) / 86400);
                    return "{$daysLeft}d";
                }
            }
        } catch (\Exception $e) {
            // fall through
        }
        return 'N/A';
    }

    public function getFirewallStatus(): string
    {
        try {
            $result = Process::run('ufw status');
            $output = $result->output();
            if (is_string($output) && str_contains($output, 'active')) {
                return 'Active';
            }
        } catch (\Exception $e) {
            // fall through
        }
        return 'Inactive';
    }

    public function getDbLockStatus(): string
    {
        try {
            $result = \Illuminate\Support\Facades\DB::select('SHOW ENGINE INNODB STATUS');
            if ($result && isset($result[0]->Status) && str_contains($result[0]->Status, 'LOCK')) {
                return 'Locked';
            }
        } catch (\Exception $e) {
            // fall through
        }
        return 'OK';
    }

    public function startPomodoroTicker(): void
    {
        if (property_exists($this, 'tickPomodoroClock')) {
            $this->tickPomodoroClock = true;
        }
    }

    public function tickPomodoroClock(): void
    {
        $this->tickPomodoro();
    }

    public function quickActionsListeners(): array
    {
        return [
            'refreshQuickActions' => 'loadQuickState',
            'distraction-detected' => 'trackDistraction',
            'music-update' => 'refreshMusicStatus',
            'refreshGitStatus' => 'refreshGitStatus',
        ];
    }
}
