<?php

namespace App\Services;
use App\Models\Shop;
use App\Data\OrderData;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\Product;

final class OrderImporter
{
    public function import(Shop $shop, OrderData $data): Order
    {
        return DB::transaction(function () use ($shop, $data) {
            $order = Order::firstOrCreate(
                ['shop_id' => $shop->id, 'external_id' => $data->externalId],
                ['customer_name' => $data->customerName, 'country' => $data->country]
            );

            if ($order->wasRecentlyCreated) {
                // bez product_id težina pošiljke je 0, a "Prodato" ne broji stavku
                $productIds = Product::where('shop_id', $shop->id)
                    ->whereIn('sku', array_column($data->items, 'sku'))
                    ->pluck('id', 'sku');                      // 1 upit za sve stavke

                $order->items()->createMany(array_map(
                    fn (array $item) => $item + ['product_id' => $productIds[$item['sku']] ?? null],
                    $data->items
                ));
            }

            return $order;
        });
    }
}