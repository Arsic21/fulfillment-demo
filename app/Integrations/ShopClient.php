<?php

namespace App\Integrations;

use Carbon\CarbonInterface;
use App\Models\Order;
use App\Data\OrderData;

interface ShopClient
{
    /** @return list<OrderData> */
    public function ordersCreatedSince(CarbonInterface $since): array;

    public function pushTracking(Order $order): void;
}
