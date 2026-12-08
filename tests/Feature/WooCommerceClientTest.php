<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use App\Models\Shop;
use App\Integrations\ShopClientFactory;

final class WooCommerceClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_povlaci_sve_strane(): void
    {
        $order = fn (int $id) => [
            'id' => $id,
            'shipping' => ['first_name' => 'Ana', 'last_name' => 'A', 'country' => 'RS'],
            'line_items' => [['sku' => 'SKU-1', 'quantity' => 1]],
        ];

        Http::fake([
            'beta.example.com/wp-json/wc/v3/orders*' => Http::sequence()
                ->push([$order(1), $order(2)], 200, ['X-WP-TotalPages' => '2'])
                ->push([$order(3)], 200, ['X-WP-TotalPages' => '2']),
        ]);

        $shop = Shop::create(['name' => 'Beta', 'platform' => 'woocommerce', 'domain' => 'beta.example.com',
                              'api_key' => 'ck_test', 'api_secret' => 'cs_test']);

        $orders = ShopClientFactory::make($shop)->ordersCreatedSince(now()->subDay());

        $this->assertCount(3, $orders);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization')
            && str_contains($request->url(), 'per_page=100'));
    }
}