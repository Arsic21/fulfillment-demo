<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrdersWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_odgovor_ima_headere_za_merenje(): void
    {
        $response = $this->get('/orders')->assertOk();

        $this->assertMatchesRegularExpression('/^\d+ms$/', $response->headers->get('X-Response-Time'));
        $this->assertMatchesRegularExpression('/^\d+$/', $response->headers->get('X-Query-Count'));
    }

    public function test_filter_po_statusu(): void
    {
        Order::factory()->create(['external_id' => 'NOVI-1', 'status' => 'new']);
        Order::factory()->create(['external_id' => 'SPAKOVAN-1', 'status' => 'packed']);

        $this->get('/orders?status=packed')->assertSee('SPAKOVAN-1')->assertDontSee('NOVI-1');
    }

    public function test_filter_po_shopu(): void
    {
        $order = Order::factory()->create(['external_id' => 'MOJ-1']);
        Order::factory()->create(['external_id' => 'TUDJI-1']);

        $this->get("/orders?shop={$order->shop_id}")->assertSee('MOJ-1')->assertDontSee('TUDJI-1');
    }

    public function test_broj_upita_ne_raste_sa_brojem_ordera(): void
    {
        Order::factory()->count(3)->create();
        $few = $this->get('/orders')->assertOk()->headers->get('X-Query-Count');

        Order::factory()->count(20)->create();
        $many = $this->get('/orders')->assertOk()->headers->get('X-Query-Count');

        $this->assertSame($few, $many);
    }

    public function test_nepostojeci_order_vraca_404(): void
    {
        $this->get('/orders/999')->assertNotFound();
    }

    public function test_dozvoljene_promene_statusa(): void
    {
        $order = Order::factory()->create();

        foreach (['picking', 'packed', 'cancelled'] as $status) {
            $this->post("/orders/{$order->id}/status", ['status' => $status])->assertSessionHasNoErrors();
            $this->assertSame($status, $order->refresh()->status);
        }
    }

    public function test_status_shipped_ne_moze_rucno(): void
    {
        $order = Order::factory()->create();

        $this->post("/orders/{$order->id}/status", ['status' => 'shipped'])->assertSessionHasErrors('status');

        $this->assertSame('new', $order->refresh()->status);
    }

    public function test_poslat_order_ne_menja_status(): void
    {
        $order = Order::factory()->create(['status' => 'shipped']);

        $this->post("/orders/{$order->id}/status", ['status' => 'picking'])->assertSessionHasErrors('status');

        $this->assertSame('shipped', $order->refresh()->status);
    }
}
