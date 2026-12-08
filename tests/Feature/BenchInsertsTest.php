<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class BenchInsertsTest extends TestCase
{
    use RefreshDatabase;

    public function test_grupni_upis_bez_indeksa(): void
    {
        $this->bench('--rows=50', 50);

        $this->assertFalse(Schema::hasIndex('bench_orders', ['status', 'created_at']));
    }

    public function test_grupni_upis_sa_indeksima(): void
    {
        $this->bench('--rows=50 --indexes', 50);

        $this->assertTrue(Schema::hasIndex('bench_orders', ['status', 'created_at']));
    }

    public function test_upis_red_po_red(): void
    {
        $this->bench('--single --rows=20', 20);
    }

    private function bench(string $options, int $expected): void
    {
        $this->artisan("bench:inserts {$options}")
            ->expectsOutputToContain('redova za')
            ->assertExitCode(0);

        $this->assertSame($expected, DB::table('bench_orders')->count());
    }
}
