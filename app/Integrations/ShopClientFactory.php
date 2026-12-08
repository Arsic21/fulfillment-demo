<?php

namespace App\Integrations;

use App\Models\Shop;
use InvalidArgumentException;

final class ShopClientFactory
{
    public static function make(Shop $shop): ShopClient
    {
        return match ($shop->platform) {
            'shopify'       => new ShopifyClient($shop),
            'woocommerce'   => new WooCommerceClient($shop),
            'wix', 'manual' => new FakeShopClient($shop),   // Wix: isti obrazac, headeri Authorization i wix-site-id
            default         => throw new InvalidArgumentException("Nepoznata platforma: {$shop->platform}"),
        };
    }
}