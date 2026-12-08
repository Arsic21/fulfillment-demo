<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\ApiClient;
use App\Models\Shop;

final class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_bez_kljuca_vraca_401(): void
    {
        $this->getJson('/api/v1/orders')->assertUnauthorized();
    }

    public function test_isti_order_dvaput_vraca_201_pa_200(): void
    {
        $shop = Shop::create(['name' => 'Test', 'platform' => 'manual', 'domain' => 'test.local']);
        $key  = ApiClient::issue($shop, 'Test');
        $body = ['external_id' => 'A-1', 'customer_name' => 'Ana', 'country' => 'RS',
                 'items' => [['sku' => 'X', 'quantity' => 1]]];

        $this->postJson('/api/v1/orders', $body, ['X-Api-Key' => $key])->assertCreated();
        $this->postJson('/api/v1/orders', $body, ['X-Api-Key' => $key])->assertOk();
        $this->assertDatabaseCount('orders', 1);
    }
}
