<?php

namespace Tests\Feature;

use App\Jobs\ProcessWebhookCall;
use App\Models\Shop;
use App\Models\WebhookCall;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class WebhookTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('fulfillment.shopify.client_secret', 'tajna');
    }

    public function test_shopify_sa_ispravnim_potpisom_pravi_order(): void
    {
        $this->shopifyShop();

        $this->shopify('dostava-1')->assertOk();

        $this->assertDatabaseHas('webhook_calls', ['delivery_id' => 'dostava-1', 'status' => 'processed']);
        $this->assertDatabaseHas('orders', ['external_id' => '1001', 'customer_name' => 'Marko Marković']);
        $this->assertDatabaseHas('order_items', ['sku' => 'SKU-1', 'quantity' => 2]);
    }

    public function test_shopify_sa_pogresnim_potpisom_vraca_401(): void
    {
        $this->shopifyShop();

        $this->shopify('dostava-1', secret: 'pogresna')->assertUnauthorized();

        $this->assertDatabaseCount('webhook_calls', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_isti_delivery_id_dvaput_pravi_jedan_order(): void
    {
        $this->shopifyShop();

        $this->shopify('dostava-1')->assertOk();
        $this->shopify('dostava-1')->assertOk();

        $this->assertDatabaseCount('webhook_calls', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_woo_sa_tajnom_svog_shopa_vraca_200(): void
    {
        $this->wooShop('beta.example.com', 'tajna-beta');

        $this->woo('beta.example.com', 'tajna-beta')->assertOk();

        $this->assertDatabaseHas('orders', ['external_id' => '2001']);
    }

    public function test_woo_sa_tudjom_tajnom_vraca_401(): void
    {
        $this->wooShop('beta.example.com', 'tajna-beta');
        $this->wooShop('delta.example.com', 'tajna-delta');

        $this->woo('beta.example.com', 'tajna-delta')->assertUnauthorized();

        $this->assertDatabaseCount('webhook_calls', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_neuspeo_webhook_se_posle_replay_a_obradi(): void
    {
        $call = WebhookCall::create([
            'platform' => 'shopify', 'shop_domain' => 'alpha-demo.myshopify.com',
            'delivery_id' => 'dostava-1', 'payload' => $this->shopifyPayload(),
        ]);

        try {
            ProcessWebhookCall::dispatch($call);          // sync queue pozove failed() pa baci grešku dalje
            $this->fail('Očekivana greška: shop ne postoji');
        } catch (ModelNotFoundException) {
        }

        $this->assertSame('failed', $call->refresh()->status);
        $this->assertNotEmpty($call->error);

        $this->shopifyShop();
        $this->post("/webhooks/{$call->id}/replay")->assertRedirect();

        $this->assertSame('processed', $call->refresh()->status);
        $this->assertNull($call->error);
        $this->assertDatabaseCount('orders', 1);
    }

    private function shopifyShop(): Shop
    {
        return Shop::factory()->create(['platform' => 'shopify', 'domain' => 'alpha-demo.myshopify.com']);
    }

    private function wooShop(string $domain, string $secret): Shop
    {
        return Shop::factory()->create(['platform' => 'woocommerce', 'domain' => $domain, 'webhook_secret' => $secret]);
    }

    private function shopifyPayload(): array
    {
        return [
            'id' => 1001,
            'shipping_address' => ['first_name' => 'Marko', 'last_name' => 'Marković', 'country_code' => 'RS'],
            'line_items' => [['sku' => 'SKU-1', 'quantity' => 2]],
        ];
    }

    private function shopify(string $deliveryId, string $secret = 'tajna'): TestResponse
    {
        $body = json_encode($this->shopifyPayload());

        return $this->webhook('/api/webhooks/shopify', $body, [
            'X-Shopify-Hmac-Sha256' => base64_encode(hash_hmac('sha256', $body, $secret, true)),
            'X-Shopify-Shop-Domain' => 'alpha-demo.myshopify.com',
            'X-Shopify-Topic' => 'orders/create',
            'X-Shopify-Webhook-Id' => $deliveryId,
        ]);
    }

    private function woo(string $domain, string $secret): TestResponse
    {
        $body = json_encode([
            'id' => 2001,
            'shipping' => ['first_name' => 'Ana', 'last_name' => 'Anić', 'country' => 'RS'],
            'line_items' => [['sku' => 'SKU-1', 'quantity' => 1]],
        ]);

        return $this->webhook('/api/webhooks/woocommerce', $body, [
            'X-WC-Webhook-Signature' => base64_encode(hash_hmac('sha256', $body, $secret, true)),
            'X-WC-Webhook-Source' => "https://{$domain}/",
            'X-WC-Webhook-Topic' => 'order.created',
            'X-WC-Webhook-Delivery-ID' => 'woo-1',
        ]);
    }

    private function webhook(string $url, string $body, array $headers): TestResponse
    {
        // potpis se računa nad sirovim telom, zato šaljemo string, a ne niz
        $server = $this->transformHeadersToServerVars($headers + ['Content-Type' => 'application/json']);

        return $this->call('POST', $url, server: $server, content: $body);
    }
}
