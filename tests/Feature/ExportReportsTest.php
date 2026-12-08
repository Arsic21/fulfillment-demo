<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ExportReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_broji_samo_ordere_tog_dana(): void
    {
        Storage::fake('local');
        $shop = Shop::factory()->create(['name' => 'Alpha']);
        $this->orderAt($shop, '2026-11-14 23:59:59');
        $this->orderAt($shop, '2026-11-15 00:00:00');
        $this->orderAt($shop, '2026-11-15 23:59:59');
        $this->orderAt($shop, '2026-11-16 00:00:00');

        $this->artisan('reports:export --date=2026-11-15')->assertSuccessful();

        $this->assertSame("shop,status,broj\nAlpha,new,2\n", Storage::get('exports/orders-2026-11-15.csv'));
    }

    public function test_redovi_su_sortirani_po_shopu_pa_po_statusu(): void
    {
        Storage::fake('local');
        $beta = Shop::factory()->create(['name' => 'Beta']);
        $alpha = Shop::factory()->create(['name' => 'Alpha (Shopify)']);
        $this->orderAt($beta, '2026-11-15 10:00:00', 'new');
        $this->orderAt($alpha, '2026-11-15 10:00:00', 'shipped');
        $this->orderAt($alpha, '2026-11-15 11:00:00', 'new');

        $this->artisan('reports:export --date=2026-11-15')->assertSuccessful();

        $this->assertSame(
            "shop,status,broj\n\"Alpha (Shopify)\",new,1\n\"Alpha (Shopify)\",shipped,1\nBeta,new,1\n",
            Storage::get('exports/orders-2026-11-15.csv')
        );
    }

    public function test_bez_datuma_uzima_juce(): void
    {
        Storage::fake('local');
        $this->travelTo('2026-11-16 12:00:00');
        $this->orderAt(Shop::factory()->create(['name' => 'Alpha']), '2026-11-15 12:00:00');

        $this->artisan('reports:export')->assertSuccessful();

        $this->assertStringContainsString('Alpha,new,1', Storage::get('exports/orders-2026-11-15.csv'));
    }

    public function test_neispravan_datum_vraca_2_i_ne_pravi_fajl(): void
    {
        Storage::fake('local');

        $this->artisan('reports:export --date=juce')->assertExitCode(2);

        $this->assertSame([], Storage::allFiles());
    }

    public function test_neuspeo_upis_vraca_1_sa_porukom(): void
    {
        Storage::shouldReceive('put')->once()->andReturnFalse();

        $this->artisan('reports:export --date=2026-11-15')
            ->expectsOutputToContain('Ne mogu da snimim')
            ->assertExitCode(1);
    }

    private function orderAt(Shop $shop, string $createdAt, string $status = 'new'): void
    {
        Order::factory()->for($shop)->create(['status' => $status, 'created_at' => $createdAt]);
    }
}
