<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use App\Services\OrderImporter;
use App\Data\OrderData;
use App\Models\WebhookCall;
use App\Models\Shop;
use Throwable;

#[Tries(5)]
#[Backoff([10, 60, 300])]     

final class ProcessWebhookCall implements ShouldQueue
{
    use Queueable;

    public function __construct(public WebhookCall $call) {}

    public function handle(OrderImporter $importer): void   // Laravel ubaci OrderImporter sam
    {
        $shop = Shop::where('domain', $this->call->shop_domain)->firstOrFail();

        $data = match ($this->call->platform) {
            'shopify'     => OrderData::fromShopify($this->call->payload),
            'woocommerce' => OrderData::fromWoo($this->call->payload),
        };

        $importer->import($shop, $data);

        $this->call->update(['status' => 'processed', 'processed_at' => now(), 'error' => null]);
    }

    public function failed(Throwable $e): void              // posle poslednjeg neuspelog pokušaja
    {
        $this->call->update(['status' => 'failed', 'error' => $e->getMessage()]);
    }
}

