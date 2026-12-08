<?php

namespace App\Data;
use Illuminate\Support\Str;

final readonly class OrderData {
    public function __construct(
        public string $externalId,
        public string $customerName,
        public string $country,
        public array $items,                         // [['sku' => '...', 'quantity' => 2], ...]
    ) {
    }

    public static function fromShopify(array $p): self          // Shopify webhook
    {
        return new self(
            externalId: (string) $p['id'],
            customerName: trim(($p['shipping_address']['first_name'] ?? '') . ' ' . ($p['shipping_address']['last_name'] ?? '')),
            country: $p['shipping_address']['country_code'] ?? 'XX',
            items: array_map(fn($li) => ['sku' => (string) $li['sku'], 'quantity' => $li['quantity']], $p['line_items']),
        );
    }

    public static function fromShopifyGraphql(array $node): self  // Shopify GraphQL upit
    {
        return new self(
            externalId: Str::afterLast($node['id'], '/'),         // "gid://shopify/Order/123" → "123"
            customerName: trim(($node['shippingAddress']['firstName'] ?? '') . ' ' . ($node['shippingAddress']['lastName'] ?? '')),
            country: $node['shippingAddress']['countryCodeV2'] ?? 'XX',
            items: array_map(fn($li) => ['sku' => (string) $li['sku'], 'quantity' => $li['quantity']], $node['lineItems']['nodes']),
        );
    }

    public static function fromWoo(array $p): self              // Woo webhook i REST
    {
        return new self(
            externalId: (string) $p['id'],
            customerName: trim($p['shipping']['first_name'] . ' ' . $p['shipping']['last_name']),
            country: $p['shipping']['country'] ?: 'XX',
            items: array_map(fn($li) => ['sku' => (string) $li['sku'], 'quantity' => $li['quantity']], $p['line_items']),
        );
    }

    public static function fromApi(array $v): self              // naš REST API
    {
        return new self($v['external_id'], $v['customer_name'], $v['country'], $v['items']);
    }
}
