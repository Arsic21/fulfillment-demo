<?php

namespace App\Integrations;
use Carbon\CarbonInterface;
use App\Models\Order;
use App\Data\OrderData;
use Illuminate\Support\Facades\Log;

final class FakeShopClient extends AbstractShopClient
{
    public function ordersCreatedSince(CarbonInterface $since): array
    {
        return [];
    }

    public function pushTracking(Order $order): void
    {
        Log::info("[fake] tracking {$order->tracking_number} za order {$order->external_id}");
    }
}