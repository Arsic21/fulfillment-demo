<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WebhookCall;
use App\Jobs\ProcessWebhookCall;

class WebhookCallController extends Controller {
    public function replay(WebhookCall $call) {
        $call->update(['status' => 'pending', 'error' => null]);
        ProcessWebhookCall::dispatch($call);

        return back()->with('ok', 'Webhook je ponovo u queue-u.');
    }

    public function index() {
        return view('webhooks.index', ['calls' => WebhookCall::latest()->paginate(50)]);
    }
}
