<?php

namespace Tests\Feature;

use App\Integrations\ShopClientFactory;
use App\Models\Order;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class ShopifyClientTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();          // zahtev bez lažnog odgovora pada, ne ide na pravi Shopify
    }

    public function test_povlaci_sve_strane_preko_kursora(): void
    {
        $node = fn (int $id) => [
            'id'              => "gid://shopify/Order/{$id}",
            'shippingAddress' => ['firstName' => 'Marko', 'lastName' => 'M', 'countryCodeV2' => 'AT'],
            'lineItems'       => ['nodes' => [['sku' => 'SKU-1', 'quantity' => 2]]],
        ];

        Http::fake([
            'alpha-demo.myshopify.com/admin/api/*' => Http::sequence()
                ->push(['data' => ['orders' => [
                    'nodes'    => [$node(1), $node(2)],
                    'pageInfo' => ['hasNextPage' => true, 'endCursor' => 'kursor-1'],
                ]]])
                ->push(['data' => ['orders' => [
                    'nodes'    => [$node(3)],
                    'pageInfo' => ['hasNextPage' => false, 'endCursor' => null],
                ]]]),
        ]);

        $orders = ShopClientFactory::make($this->shop())->ordersCreatedSince(now()->subDay());

        $this->assertSame(['1', '2', '3'], array_map(fn ($o) => $o->externalId, $orders));
        $this->assertSame('AT', $orders[0]->country);
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request) => $request->hasHeader('X-Shopify-Access-Token', 'shpat_test')
            && $request['variables']['cursor'] === 'kursor-1');
    }

    public function test_user_errors_uz_http_200_bacaju_izuzetak(): void
    {
        Http::fake([
            'alpha-demo.myshopify.com/admin/api/*' => Http::sequence()
                ->push(['data' => ['order' => ['fulfillmentOrders' => ['nodes' => [
                    ['id' => 'gid://shopify/FulfillmentOrder/1', 'status' => 'OPEN'],
                ]]]]])
                ->push(['data' => ['fulfillmentCreate' => [
                    'fulfillment' => null,
                    'userErrors'  => [['field' => ['fulfillment'], 'message' => 'Fulfillment order is closed']],
                ]]]),
        ]);

        $order = new Order(['external_id' => '1001', 'carrier' => 'PostExpress', 'tracking_number' => 'PE123']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Fulfillment order is closed');

        ShopClientFactory::make($this->shop())->pushTracking($order);
    }

    private function shop(): Shop
    {
        return Shop::create(['name' => 'Alpha', 'platform' => 'shopify',
                             'domain' => 'alpha-demo.myshopify.com', 'api_key' => 'shpat_test']);
    }
}
