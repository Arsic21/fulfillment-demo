<?php

namespace Tests\Feature;

use App\Integrations\FakeShopClient;
use App\Integrations\ShopClientFactory;
use App\Integrations\ShopifyClient;
use App\Integrations\WooCommerceClient;
use App\Models\Shop;
use Tests\TestCase;

final class ShopClientFactoryTest extends TestCase
{
    public function test_bira_klijenta_prema_platformi(): void
    {
        $expected = [
            'shopify' => ShopifyClient::class,
            'woocommerce' => WooCommerceClient::class,
            'wix' => FakeShopClient::class,
            'manual' => FakeShopClient::class,
        ];

        foreach ($expected as $platform => $class) {
            $this->assertInstanceOf($class, ShopClientFactory::make(new Shop(['platform' => $platform])));
        }
    }
}
