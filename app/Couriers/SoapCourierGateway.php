<?php

namespace App\Couriers;
use SoapClient;
use App\Models\Order;

final class SoapCourierGateway implements CourierGateway
{
    private SoapClient $client;

    public function __construct(string $location)
    {
        $this->client = new SoapClient(null, [             // null = bez WSDL-a
            'location'           => $location,
            'uri'                => 'urn:fake-courier',
            'trace'              => true,                  // __getLastRequest() za debug
            'exceptions'         => true,
            'connection_timeout' => 10,
        ]);
    }

    public function createShipment(Order $order): array
    {
        return $this->client->createShipment($order->external_id, $order->country, $order->weightGrams());
    }
}