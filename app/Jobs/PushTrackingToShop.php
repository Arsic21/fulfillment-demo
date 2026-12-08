<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use App\Models\Order;
use App\Integrations\ShopClientFactory;

#[Tries(5)]
#[Backoff([60, 300, 900])]


final class PushTrackingToShop implements ShouldQueue {
    use Queueable;

    public function __construct(public Order $order) {
    }

    public function handle(): void {
        ShopClientFactory::make($this->order->shop)->pushTracking($this->order);
    }
}
