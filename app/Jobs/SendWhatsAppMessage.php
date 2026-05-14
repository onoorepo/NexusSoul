<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\WhatsAppService;
use App\Models\Message;

class SendWhatsAppMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $to;
    public string $type;
    public ?string $body;
    public ?string $url;
    public ?string $filename;
    public ?int $dbMessageId;

    /**
     * Create a new job instance.
     */
    public function __construct(string $to, ?string $body = null, string $type = 'text', ?string $url = null, ?string $filename = null, ?int $dbMessageId = null)
    {
        $this->to = $to;
        $this->body = $body;
        $this->type = $type;
        $this->url = $url;
        $this->filename = $filename;
        $this->dbMessageId = $dbMessageId;
    }

    /**
     * Execute the job.
     */
    public function handle(WhatsAppService $service): void
    {
        \App\Events\SystemLogEvent::dispatch("Sending WhatsApp {$this->type} to {$this->to}...", rand(30, 70));
        
        $result = false;
        
        if ($this->type === 'image') {
            $result = $service->sendImage($this->to, $this->url, $this->body ?? '');
        } elseif ($this->type === 'file') {
            $result = $service->sendFile($this->to, $this->url, $this->filename ?? '');
        } else {
            $result = $service->sendMessage($this->to, $this->body ?? '');
        }
        
        if ($result && $this->dbMessageId) {
            $remoteId = is_array($result) ? ($result['id'] ?? null) : null;
            if ($remoteId) {
                Message::where('id', $this->dbMessageId)->update(['remote_id' => $remoteId]);
                \App\Events\MessageReceived::dispatch(Message::find($this->dbMessageId)->conversation_id);
            }
        }
        
        \App\Events\SystemLogEvent::dispatch("WhatsApp {$this->type} sent successfully to {$this->to}", 100);
    }
}
