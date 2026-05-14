<?php

namespace App\Actions\Contacts;

use App\Services\VectorService;
use Illuminate\Support\Facades\Log;

class ForgetMemory
{
    public function __construct(protected VectorService $vector) {}

    /**
     * Delete a specific memory from the vector database.
     */
    public function execute(string $memoryId): bool
    {
        try {
            $success = (bool) $this->vector->delete([$memoryId]);
            
            if ($success) {
                Log::info("Memory '{$memoryId}' forgotten successfully.");
            }

            return $success;
        } catch (\Exception $e) {
            Log::error("Failed to forget memory: " . $e->getMessage());
            return false;
        }
    }
}
