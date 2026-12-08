<?php

namespace App\Integrations;

use App\Data\OrderData;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;

final class WooCommerceClient extends AbstractShopClient
{
    public function ordersCreatedSince(CarbonInterface $since): array
    {
        $orders = [];
        $page = 1;

        do {
            $response = $this->woo()->get("{$this->baseUrl()}/orders", [
                'after'    => $since->toIso8601String(),       // filtrira po datumu kreiranja
                'per_page' => 100,                             // više od 100 Woo ne dozvoljava
                'page'     => $page,
            ])->throw();

            $this->logCall('orders', $response);

            foreach ($response->json() as $row) {
                $orders[] = OrderData::fromWoo($row);
            }

            $totalPages = (int) $response->header('X-WP-TotalPages');
        } while ($page++ < $totalPages);

        return $orders;
    }

    public function pushTracking(Order $order): void
    {
        // Woo nema polje za tracking: beleška koju kupac dobije mejlom, pa status completed
        $this->woo()->post("{$this->baseUrl()}/orders/{$order->external_id}/notes", [
            'note'          => "Poslato: {$order->carrier}, broj za praćenje {$order->tracking_number}",
            'customer_note' => true,
        ])->throw();

        $this->woo()->put("{$this->baseUrl()}/orders/{$order->external_id}", ['status' => 'completed'])->throw();
    }

    private function woo(): PendingRequest
    {
        return $this->http()->withBasicAuth($this->shop->api_key, $this->shop->api_secret);
    }

    private function baseUrl(): string
    {
        return "https://{$this->shop->domain}/wp-json/wc/v3";
    }
}
