<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\WebhookCall;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_check_stale_broji_zaglavljene_ordere(): void
    {
        $old = now()->subDays(3);
        Order::factory()->create(['status' => 'new', 'created_at' => $old]);
        Order::factory()->create(['status' => 'packed', 'created_at' => $old]);
        Order::factory()->create(['status' => 'shipped', 'created_at' => $old]);    // nije otvoren
        Order::factory()->create(['status' => 'new']);                              // nije star

        $this->artisan('orders:check-stale --days=2')
            ->expectsOutputToContain('Zaglavljenih ordera: 2')
            ->assertSuccessful();
    }

    public function test_prune_brise_samo_stare_obradjene_pozive(): void
    {
        $this->makeCall('stari-obradjen', 'processed', now()->subDays(31));
        $this->makeCall('novi-obradjen', 'processed', now()->subDays(29));
        $this->makeCall('stari-neuspeo', 'failed', now()->subDays(31));

        $this->artisan('webhooks:prune --days=30')->assertSuccessful();

        $this->assertEqualsCanonicalizing(['novi-obradjen', 'stari-neuspeo'], WebhookCall::pluck('delivery_id')->all());
    }

    private function makeCall(string $id, string $status, mixed $processedAt): void
    {
        WebhookCall::create([
            'platform' => 'shopify', 'shop_domain' => 'a.example.com', 'delivery_id' => $id,
            'payload' => [], 'status' => $status, 'processed_at' => $processedAt,
        ]);
    }
}
