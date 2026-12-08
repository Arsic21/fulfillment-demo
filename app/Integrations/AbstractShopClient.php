<?php

namespace App\Integrations;


use App\Models\Shop;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

abstract class AbstractShopClient implements ShopClient
{
    public function __construct(protected Shop $shop) {}

    protected function http(): PendingRequest              // naslednici je koriste i dodaju autentifikaciju
    {
        return Http::timeout(15)->retry(3, 500)->acceptJson();
    }

    protected function logCall(string $what, Response $response): void
    {
        Log::info("[{$this->shop->platform}] {$what}", [
            'shop'   => $this->shop->domain,
            'status' => $response->status(),
            'ms'     => $this->elapsedMs($response),
        ]);
    }

    private function elapsedMs(Response $response): ?int    // detalj samo ove klase
    {
        $seconds = $response->handlerStats()['total_time'] ?? null;

        return $seconds === null ? null : (int) round($seconds * 1000);
    }
}