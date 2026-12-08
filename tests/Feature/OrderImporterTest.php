<?php

namespace Tests\Feature;

use App\Data\OrderData;
use App\Models\Product;
use App\Models\Shop;
use App\Services\OrderImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OrderImporterTest extends TestCase
{
    use RefreshDatabase;

    public function test_vezuje_stavku_za_proizvod_istog_shopa(): void
    {
        $shop = Shop::factory()->create();
        Product::factory()->create(['sku' => 'SKU-1']);                  // isti sku, tuđi shop
        $product = Product::factory()->for($shop)->create(['sku' => 'SKU-1', 'weight_grams' => 700]);

        $order = app(OrderImporter::class)->import($shop, new OrderData('A-1', 'Ana', 'RS', [
            ['sku' => 'SKU-1', 'quantity' => 2],
            ['sku' => 'NEPOZNAT', 'quantity' => 1],
        ]));

        $this->assertDatabaseHas('order_items', ['sku' => 'SKU-1', 'product_id' => $product->id]);
        $this->assertDatabaseHas('order_items', ['sku' => 'NEPOZNAT', 'product_id' => null]);
        $this->assertSame(1400, $order->weightGrams());
    }
}
