<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class SystemInstructionService
{
    protected string $redisStore = 'redis';
    protected string $cacheKey = 'nexus:system_instructions:current';
    protected string $versionKey = 'nexus:system_instructions:version';
    protected string $etagKey = 'nexus:system_instructions:etag';
    protected string $updatedAtKey = 'nexus:system_instructions:last_updated';

protected function redis(): \Illuminate\Cache\Repository
     {
         return Cache::store($this->redisStore);
     }

    public function getCurrent(): string
    {
        $current = $this->redis()->get($this->cacheKey);

        if (is_string($current) && $current !== '') {
            return $current;
        }

        return $this->refreshFromFallback();
    }

    public function setCurrent(string $prompt): void
    {
        $this->redis()->forever($this->cacheKey, $prompt);
        $this->redis()->forever($this->versionKey, now()->timestamp);
        $this->redis()->forever($this->etagKey, md5($prompt));
        $this->redis()->forever($this->updatedAtKey, now()->toISOString());

        Cache::forever('settings.system_prompt', $prompt);
    }

    public function invalidate(): void
    {
        $this->redis()->forget($this->cacheKey);
        $this->redis()->forget($this->versionKey);
        $this->redis()->forget($this->etagKey);
        $this->redis()->forget($this->updatedAtKey);
    }

    public function getVersion(): ?int
    {
        return $this->redis()->get($this->versionKey);
    }

    public function getEtag(): ?string
    {
        return $this->redis()->get($this->etagKey);
    }

    public function getLastUpdated(): ?string
    {
        return $this->redis()->get($this->updatedAtKey);
    }

    public function getMetadata(): array
    {
        return [
            'version' => $this->getVersion(),
            'etag' => $this->getEtag(),
            'updated_at' => $this->getLastUpdated(),
        ];
    }

    protected function refreshFromFallback(): string
    {
        $fallback = Cache::get('settings.system_prompt', 'You are NexusSoul, an advanced AI assistant.');
        $this->setCurrent($fallback);
        return $fallback;
    }
}
