<?php

namespace Tests\Unit;

use App\Data\OrderData;
use PHPUnit\Framework\TestCase;

final class OrderDataTest extends TestCase
{
    public function test_iz_shopify_payloada(): void
    {
        $data = OrderData::fromShopify([
            'id' => 1001,
            'shipping_address' => ['first_name' => 'Marko', 'last_name' => 'Marković', 'country_code' => 'AT'],
            'line_items' => [['sku' => 'SKU-1', 'quantity' => 2, 'title' => 'višak']],
        ]);

        $this->assertData($data, '1001', 'Marko Marković', 'AT');
    }

    public function test_iz_woo_payloada(): void
    {
        $data = OrderData::fromWoo([
            'id' => 2001,
            'shipping' => ['first_name' => 'Ana', 'last_name' => 'Anić', 'country' => ''],
            'line_items' => [['sku' => 'SKU-1', 'quantity' => 2]],
        ]);

        $this->assertData($data, '2001', 'Ana Anić', 'XX');          // prazna država postaje XX
    }

    public function test_iz_api_payloada(): void
    {
        $data = OrderData::fromApi([
            'external_id' => 'A-1', 'customer_name' => 'Pera Perić', 'country' => 'RS',
            'items' => [['sku' => 'SKU-1', 'quantity' => 2]],
        ]);

        $this->assertData($data, 'A-1', 'Pera Perić', 'RS');
    }

    private function assertData(OrderData $data, string $id, string $name, string $country): void
    {
        $this->assertSame($id, $data->externalId);
        $this->assertSame($name, $data->customerName);
        $this->assertSame($country, $data->country);
        $this->assertSame([['sku' => 'SKU-1', 'quantity' => 2]], $data->items);
    }
}
