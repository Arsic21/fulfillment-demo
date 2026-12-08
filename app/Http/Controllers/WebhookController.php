<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WebhookCall;
use App\Jobs\ProcessWebhookCall;

final class WebhookController extends Controller {
    public function __invoke(Request $request, string $platform) {
        [$shopDomain, $topic, $deliveryId] = match ($platform) {
            'shopify' => [
                $request->header('X-Shopify-Shop-Domain'),
                $request->header('X-Shopify-Topic'),
                $request->header('X-Shopify-Webhook-Id'),
            ],
            'woocommerce' => [
                parse_url((string) $request->header('X-WC-Webhook-Source'), PHP_URL_HOST),
                $request->header('X-WC-Webhook-Topic'),
                $request->header('X-WC-Webhook-Delivery-ID'),
            ],
        };

        $call = WebhookCall::firstOrCreate(
            ['platform' => $platform, 'delivery_id' => (string) $deliveryId],
            ['shop_domain' => (string) $shopDomain, 'topic' => $topic, 'payload' => $request->json()->all()]
        );

        if ($call->wasRecentlyCreated) {                 // duplikat: već je u obradi ili obrađen
            ProcessWebhookCall::dispatch($call);
        }

        return response('', 200);
    }
}
