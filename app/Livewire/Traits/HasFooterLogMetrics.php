<?php

namespace App\Livewire\Traits;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use App\Models\AgentTask;

trait HasFooterLogMetrics
{
    public string $lastLogEntry = '';
    public string $lastJobTime = '0ms';
    public string $backupStatus = 'Unknown';
    public string $backupAge = 'Never';
    public int $failedJobsCount = 0;
    public string $logTickerText = '';

    public function mountFooterLogMetrics(): void
    {
        $this->collectLogMetrics();
        $this->startLogMonitor();
    }

    public function collectLogMetrics(): void
    {
        $this->lastLogEntry = $this->getLastLogEntry();
        $this->logTickerText = $this->lastLogEntry;
        $this->lastJobTime = $this->getLastJobExecutionTime();
        $this->backupStatus = $this->getBackupStatus();
        $this->backupAge = $this->getBackupAge();
        $this->failedJobsCount = $this->getFailedJobsCount();
    }

    public function getLastLogEntry(): string
    {
        try {
            $logPath = storage_path('logs/laravel.log');
            if (!file_exists($logPath)) {
                return 'No log file found';
            }

            $lines = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (empty($lines)) {
                return 'Log empty';
            }

            $lastLine = end($lines);
            $lastLine = trim($lastLine);

            if (strlen($lastLine) > 120) {
                $lastLine = substr($lastLine, 0, 117) . '...';
            }

            return $lastLine ?: 'Empty log line';
        } catch (\Exception $e) {
            return 'Log read error';
        }
    }

    public function getLastJobExecutionTime(): string
    {
        try {
            $lastJob = AgentTask::orderByDesc('created_at')->first();
            if ($lastJob && $lastJob->execution_time_ms) {
                return $lastJob->execution_time_ms . 'ms';
            }
            if ($lastJob && $lastJob->finished_at) {
                $duration = $lastJob->finished_at->diffInMilliseconds($lastJob->created_at);
                return $duration . 'ms';
            }
        } catch (\Exception $e) {
            // table may not exist
        }
        return 'N/A';
    }

    public function getBackupStatus(): string
    {
        try {
            $backupPath = 'backups/latest.zip';
            if (Storage::disk('local')->exists($backupPath)) {
                return 'OK';
            }
        } catch (\Exception $e) {
            // disk not configured
        }
        return 'Missing';
    }

    public function getBackupAge(): string
    {
        try {
            $backupPath = 'backups/latest.zip';
            if (Storage::disk('local')->exists($backupPath)) {
                $mtime = Storage::disk('local')->lastModified($backupPath);
                $age = now()->diff(now()->createFromTimestamp($mtime));

                if ($age->days > 0) {
                    return $age->days . 'd ago';
                } elseif ($age->hours > 0) {
                    return $age->hours . 'h ago';
                } elseif ($age->minutes > 0) {
                    return $age->minutes . 'm ago';
                } else {
                    return 'Just now';
                }
            }
        } catch (\Exception $e) {
            // disk not configured
        }
        return 'Never';
    }

    public function getFailedJobsCount(): int
    {
        try {
            return \Illuminate\Support\Facades\DB::table('failed_jobs')->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function startLogMonitor(): void
    {
        if (property_exists($this, 'refreshLogMetrics')) {
            $this->refreshLogMetrics = true;
        }
    }

    public function refreshLogMetrics(): void
    {
        $this->collectLogMetrics();
    }

    public function executeArtisanCommand(string $command, array $params = []): array
    {
        try {
            $exitCode = null;
            $output = null;

            if (!empty($params)) {
                Artisan::call($command, $params);
                $output = Artisan::output();
            } else {
                $exitCode = Artisan::call($command);
                $output = Artisan::output();
            }

            return [
                'success' => true,
                'output' => $output,
                'exit_code' => $exitCode ?? 0,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'output' => 'Error: ' . $e->getMessage(),
                'exit_code' => 1,
            ];
        }
    }

    public function getBackupStatusClass(): string
    {
        return match($this->backupStatus) {
            'OK' => 'text-green-400',
            'Missing' => 'text-red-400',
            default => 'text-yellow-400'
        };
    }

    public function getJobTimeClass(): string
    {
        $numeric = filter_var($this->lastJobTime, FILTER_SANITIZE_NUMBER_FLOAT);
        if ($numeric > 5000) {
            return 'text-red-400';
        } elseif ($numeric > 1000) {
            return 'text-yellow-400';
        }
        return 'text-green-400';
    }

    public function logMetricsListeners(): array
    {
        return [
            'refreshLogMetrics' => 'collectLogMetrics',
            'job-completed' => 'refreshJobMetrics',
            'backup-completed' => 'collectLogMetrics',
        ];
    }

    public function refreshJobMetrics(): void
    {
        $this->lastJobTime = $this->getLastJobExecutionTime();
        $this->failedJobsCount = $this->getFailedJobsCount();
    }
}
