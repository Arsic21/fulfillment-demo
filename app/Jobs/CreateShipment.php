<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Tries;
use App\Models\Order;
use App\Couriers\CourierGateway;

#[Tries(3)]
#[Backoff([30, 120])]

final class CreateShipment implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    public function handle(CourierGateway $courier): void  // container daje isti SoapCourierGateway
    {
        if (in_array($this->order->status, ['shipped', 'cancelled'], true)) {
            return;                                        // već poslato ili otkazano: bez pošiljke
        }

        $shipment = $courier->createShipment($this->order);

        $this->order->update([
            'status'          => 'shipped',
            'carrier'         => $shipment['carrier'],
            'tracking_number' => $shipment['trackingNumber'],
            'shipped_at'      => now(),
        ]);

        PushTrackingToShop::dispatch($this->order);
    }
}
