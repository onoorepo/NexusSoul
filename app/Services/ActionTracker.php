<?php

namespace App\Services;

class ActionTracker
{
    public string $actionId;
    public string $type;
    public string $description;
    public int $percent;
    public ?string $detail;
    public float $startTime;
    public ?float $estimatedDuration;

    public function __construct(
        string $actionId,
        string $type,
        string $description,
        ?float $estimatedDuration = null
    ) {
        $this->actionId = $actionId;
        $this->type = $type;
        $this->description = $description;
        $this->percent = 0;
        $this->detail = null;
        $this->startTime = microtime(true);
        $this->estimatedDuration = $estimatedDuration;
    }

    public function toArray(): array
    {
        return [
            'actionId' => $this->actionId,
            'type' => $this->type,
            'description' => $this->description,
            'percent' => $this->percent,
            'detail' => $this->detail,
            'startTime' => $this->startTime,
            'estimatedDuration' => $this->estimatedDuration,
            'elapsed' => microtime(true) - $this->startTime,
        ];
    }
}