<?php

namespace App\Http\Controllers\Webhook; 

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Actions\MessageRouterAction;

class WhatsAppWebhookController extends Controller
{
    protected MessageRouterAction $router;

    public function __construct(MessageRouterAction $router)
    {
        $this->router = $router;
    }

    public function handle(Request $request)
    {
        $data = $request->all();
        $event = $data['event'] ?? '';
        $payload = $data['payload'] ?? [];

        if ($event === 'message' && !empty($payload)) {
            // Dispatch to background job for processing
            \App\Jobs\SyncWhatsAppMessageJob::dispatch($payload);
        }

        return response()->json(['status' => 'success'], 200);
    }
}
