<?php

namespace App\Tools;

use Laravel\Ai\Tool;
use App\Services\WhatsAppService;

class WhatsAppTool extends Tool
{
    protected $whatsapp;

    public function __construct(WhatsAppService $whatsapp)
    {
        $this->whatsapp = $whatsapp;
    }

    /**
     * Send a WhatsApp message to a specific number
     */
    public function handle(string $phone, string $message): array
    {
        $result = $this->whatsapp->sendMessage($phone, $message);

        return [
            'success' => $result ? true : false,
            'recipient' => $phone
        ];
    }
}
