<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class PerformanceIndexesTest extends TestCase
{
    use RefreshDatabase;

    public function test_indeksi_za_performanse_postoje(): void
    {
        $this->assertTrue(Schema::hasIndex('orders', ['status', 'created_at']));
        $this->assertTrue(Schema::hasIndex('products', ['name']));
    }
}
