<?php

namespace App\Console\Commands;

use App\Integrations\ShopClientFactory;
use App\Models\Shop;
use App\Services\OrderImporter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:reconcile {--shop= : samo jedan shop (ID)}')]
#[Description('Povuci ordere koje webhook nije doneo')]
final class ReconcileOrders extends Command
{
    public function handle(OrderImporter $importer): int
    {
        $shops = Shop::query()
            ->whereIn('platform', ['shopify', 'woocommerce'])
            ->whereNotNull('api_key')                      // samo shopovi koje stvarno možeš da pozoveš
            ->when($this->option('shop'), fn ($q, $id) => $q->whereKey($id))
            ->get();

        foreach ($shops as $shop) {
            $startedAt = now();
            $since = ($shop->last_synced_at ?? now()->subDay())->copy()->subMinutes(5);   // malo preklapanja

            $new = 0;
            foreach (ShopClientFactory::make($shop)->ordersCreatedSince($since) as $data) {
                $new += $importer->import($shop, $data)->wasRecentlyCreated ? 1 : 0;
            }

            $shop->update(['last_synced_at' => $startedAt]);   // vreme POČETKA, ne kraja
            $this->info("{$shop->name}: {$new} novih ordera");
        }

        return self::SUCCESS;
    }
}