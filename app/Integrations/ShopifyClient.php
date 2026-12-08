<?php

namespace App\Integrations;

use Carbon\CarbonInterface;
use App\Models\Order;
use App\Data\OrderData;
use RuntimeException;

final class ShopifyClient extends AbstractShopClient
{
    public function ordersCreatedSince(CarbonInterface $since): array
    {
        $orders = [];
        $cursor = null;

        do {
            $data = $this->graphql(<<<'GQL'
                query ($cursor: String, $q: String) {
                  orders(first: 50, after: $cursor, query: $q) {
                    nodes {
                      id
                      shippingAddress { firstName lastName countryCodeV2 }
                      lineItems(first: 50) { nodes { sku quantity } }
                    }
                    pageInfo { hasNextPage endCursor }
                  }
                }
                GQL, ['cursor' => $cursor, 'q' => "created_at:>'{$since->toIso8601ZuluString()}'"]);

            foreach ($data['orders']['nodes'] as $node) {
                $orders[] = OrderData::fromShopifyGraphql($node);
            }

            $page   = $data['orders']['pageInfo'];
            $cursor = $page['hasNextPage'] ? $page['endCursor'] : null;
        } while ($cursor !== null);

        return $orders;
    }

    public function pushTracking(Order $order): void
    {
        // 1) nađi fulfillment order, 2) napravi fulfillment sa tracking-om; kupac dobija mejl
        $data = $this->graphql(<<<'GQL'
            query ($id: ID!) {
              order(id: $id) { fulfillmentOrders(first: 5) { nodes { id status } } }
            }
            GQL, ['id' => "gid://shopify/Order/{$order->external_id}"]);

        $result = $this->graphql(<<<'GQL'
            mutation ($fulfillment: FulfillmentInput!) {
              fulfillmentCreate(fulfillment: $fulfillment) {
                fulfillment { id status }
                userErrors { field message }
              }
            }
            GQL, ['fulfillment' => [
                'lineItemsByFulfillmentOrder' => [
                    ['fulfillmentOrderId' => $data['order']['fulfillmentOrders']['nodes'][0]['id']],
                ],
                'trackingInfo'   => ['company' => $order->carrier, 'number' => $order->tracking_number],
                'notifyCustomer' => true,
            ]]);

        if ($errors = $result['fulfillmentCreate']['userErrors']) {   // greške stižu i uz HTTP 200
            throw new RuntimeException('Shopify: ' . json_encode($errors));
        }
    }

    private function graphql(string $query, array $variables): array
    {
        $response = $this->http()
            ->withHeaders(['X-Shopify-Access-Token' => $this->shop->api_key])
            ->post("https://{$this->shop->domain}/admin/api/" . config('fulfillment.shopify.api_version') . '/graphql.json', [
                'query'     => $query,
                'variables' => $variables,
            ])
            ->throw();

        $this->logCall('graphql', $response);

        if ($response->json('errors')) {
            throw new RuntimeException('GraphQL: ' . json_encode($response->json('errors')));
        }

        return $response->json('data');
    }
}
