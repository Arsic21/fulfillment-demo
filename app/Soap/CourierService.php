<?php

namespace App\Soap;
use SoapFault;

final class CourierService
{
    public function createShipment(string $orderRef, string $country, int $weightGrams): array
    {
        if ($weightGrams > config('fulfillment.courier.max_weight_grams')) {
            throw new SoapFault('Client', 'Paket je teži od 31,5 kg');
        }

        return [
            'trackingNumber' => 'SMS' . strtoupper(bin2hex(random_bytes(5))),
            'carrier'        => 'FakeExpress',
        ];
    }
}