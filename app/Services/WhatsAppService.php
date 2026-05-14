<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    protected string $apiUrl;

    protected string $apiKey;

    protected string $session;

    public function __construct()
    {
        $this->apiUrl = rtrim(config('services.whatsapp.url'), '/');
        $this->apiKey = config('services.whatsapp.key');
        $this->session = config('services.whatsapp.session');
    }

    /**
     * Normalise phone number to international format (no + sign, no leading zero)
     * Automatically adds Egypt country code (20) when number starts with 0
     */
    protected function normalisePhone(string $phone): string
    {
        // If it already has a suffix (@lid, @g.us, @c.us), preserve it but clean the user part
        if (str_contains($phone, '@')) {
            [$user, $domain] = explode('@', $phone);
            $user = preg_replace('/[^0-9]/', '', $user);
            return $user . '@' . $domain;
        }

        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Egypt: 01x numbers -> 201x
        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = '2' . $phone;
        }
        
        // Default to @c.us if no suffix
        return $phone . '@c.us';
    }

    /**
     * Get chats overview from WAHA
     */
    public function getChats()
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->get($this->apiUrl."/api/{$this->session}/chats/overview", [
                'limit' => 50,
            ]);

            if ($response->failed()) {
                Log::error('WAHA API Error (getChats): '.$response->body());
                return [];
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Exception (getChats): '.$e->getMessage());
            return [];
        }
    }

    /**
     * Get messages for a specific chat
     */
    public function getMessages(string $chatId)
    {
        try {
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
            ])->get($this->apiUrl."/api/{$this->session}/chats/{$chatId}/messages", [
                'limit' => 50,
                'downloadMedia' => true,
            ]);

            if ($response->failed()) {
                Log::error('WAHA API Error (getMessages): '.$response->body());
                return [];
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Exception (getMessages): '.$e->getMessage());
            return [];
        }
    }

    /**
     * Send a text message via WAHA API
     */
    public function sendMessage(string $to, string $message)
    {
        try {
            $chatId = $this->normalisePhone($to);
            Log::info("WAHA: Sending text to {$chatId} (Original: {$to})");
            
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl.'/api/sendText', [
                'chatId' => $chatId,
                'text' => $message,
                'session' => $this->session,
            ]);

            Log::info("WAHA Response for {$chatId}: " . $response->status());

            if ($response->failed()) {
                Log::error('WAHA API Error (sendMessage): '.$response->body());
                return false;
            }

            return $response->json();
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Exception (sendMessage): '.$e->getMessage());
            return false;
        }
    }

    /**
     * Send an image via WAHA API
     */
    public function sendImage(string $to, string $url, string $caption = '')
    {
        try {
            $chatId = $this->normalisePhone($to);
            
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl.'/api/sendImage', [
                'chatId' => $chatId,
                'file' => ['url' => $url],
                'caption' => $caption,
                'session' => $this->session,
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Exception (sendImage): '.$e->getMessage());
            return false;
        }
    }

    /**
     * Send a file via WAHA API
     */
    public function sendFile(string $to, string $url, string $filename = '')
    {
        try {
            $chatId = $this->normalisePhone($to);
            
            $response = Http::withHeaders([
                'X-Api-Key' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->apiUrl.'/api/sendFile', [
                'chatId' => $chatId,
                'file' => ['url' => $url],
                'filename' => $filename,
                'session' => $this->session,
            ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('WhatsApp Service Exception (sendFile): '.$e->getMessage());
            return false;
        }
    }
}
