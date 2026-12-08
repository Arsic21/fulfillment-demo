<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\Order;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ApiKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_pogresan_kljuc_vraca_401(): void
    {
        $this->getJson('/api/v1/orders', ['X-Api-Key' => 'sk_pogresan'])->assertUnauthorized();
    }

    public function test_klijent_vidi_samo_ordere_svog_shopa(): void
    {
        $shop = Shop::factory()->create();
        $mine = Order::factory()->for($shop)->create();
        Order::factory()->create();                                   // tuđi shop

        $this->getJson('/api/v1/orders', ['X-Api-Key' => ApiClient::issue($shop, 'Test')])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_upisuje_vreme_poslednjeg_koriscenja(): void
    {
        $key = ApiClient::issue(Shop::factory()->create(), 'Test');
        $this->travelTo('2026-11-15 12:00:00');

        $this->getJson('/api/v1/orders', ['X-Api-Key' => $key])->assertOk();

        $this->assertDatabaseHas('api_clients', ['last_used_at' => '2026-11-15 12:00:00']);
    }

    public function test_61_zahtev_u_minuti_vraca_429(): void
    {
        $headers = ['X-Api-Key' => ApiClient::issue(Shop::factory()->create(), 'Test')];
        $this->freezeTime();

        for ($i = 1; $i <= 60; $i++) {
            $this->getJson('/api/v1/orders', $headers)->assertOk();
        }

        $this->getJson('/api/v1/orders', $headers)->assertTooManyRequests();
    }

    public function test_neispravni_podaci_vracaju_422(): void
    {
        $key = ApiClient::issue(Shop::factory()->create(), 'Test');

        $this->postJson('/api/v1/orders', ['country' => 'SRB', 'items' => []], ['X-Api-Key' => $key])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['external_id', 'customer_name', 'country', 'items']);

        $this->assertDatabaseCount('orders', 0);
    }
}
