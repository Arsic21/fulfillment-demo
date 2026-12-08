<?php

namespace Tests\Feature;

use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ReconcileOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_drugo_pokretanje_ne_upisuje_iste_ordere(): void
    {
        Http::preventStrayRequests();
        $order = fn (int $id) => [
            'id' => $id,
            'shipping' => ['first_name' => 'Ana', 'last_name' => 'A', 'country' => 'RS'],
            'line_items' => [['sku' => 'SKU-1', 'quantity' => 1]],
        ];
        Http::fake(['beta.example.com/*' => Http::response([$order(1), $order(2)], 200, ['X-WP-TotalPages' => '1'])]);
        $shop = Shop::factory()->create(['name' => 'Beta', 'platform' => 'woocommerce', 'domain' => 'beta.example.com',
            'api_key' => 'ck_test', 'api_secret' => 'cs_test']);

        $this->artisan('orders:reconcile')->expectsOutputToContain('Beta: 2 novih ordera')->assertSuccessful();
        $this->assertNotNull($shop->refresh()->last_synced_at);

        $this->artisan('orders:reconcile')->expectsOutputToContain('Beta: 0 novih ordera')->assertSuccessful();
        $this->assertDatabaseCount('orders', 2);
    }
}
