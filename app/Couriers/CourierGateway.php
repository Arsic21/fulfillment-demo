<?php

namespace App\Couriers;

use App\Models\Order;

interface CourierGateway
{
    /** @return array{trackingNumber: string, carrier: string} */
    public function createShipment(Order $order): array;
}