<?php

namespace Tests\Feature;

use App\Couriers\CourierGateway;
use App\Jobs\CreateShipment;
use App\Jobs\PushTrackingToShop;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use App\Soap\CourierService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use SoapFault;
use Tests\TestCase;

final class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();

        // lažni kurir: ista logika kao SOAP server, ali bez mreže
        $this->app->instance(CourierGateway::class, new class implements CourierGateway
        {
            public function createShipment(Order $order): array
            {
                return (new CourierService)->createShipment($order->external_id, $order->country, $order->weightGrams());
            }
        });
    }

    public function test_pravi_posiljku_i_javlja_shopu(): void
    {
        Bus::fake([PushTrackingToShop::class]);
        $order = Order::factory()->create();

        CreateShipment::dispatchSync($order);

        $order->refresh();
        $this->assertSame('shipped', $order->status);
        $this->assertSame('FakeExpress', $order->carrier);
        $this->assertStringStartsWith('SMS', $order->tracking_number);
        $this->assertNotNull($order->shipped_at);
        Bus::assertDispatched(PushTrackingToShop::class, fn ($job) => $job->order->is($order));
    }

    public function test_pretezak_paket_obara_job(): void
    {
        Bus::fake([PushTrackingToShop::class]);
        $order = Order::factory()->create();
        $product = Product::factory()->create(['weight_grams' => 16000]);
        OrderItem::factory()->create(['order_id' => $order->id, 'product_id' => $product->id, 'quantity' => 2]);   // 32 kg

        try {
            CreateShipment::dispatchSync($order);
            $this->fail('Očekivan SoapFault');
        } catch (SoapFault $e) {
            $this->assertStringContainsString('31,5 kg', $e->getMessage());
        }

        $this->assertSame('new', $order->refresh()->status);
        Bus::assertNotDispatched(PushTrackingToShop::class);
    }

    public function test_otkazan_order_se_ne_salje(): void
    {
        Bus::fake([PushTrackingToShop::class]);
        $order = Order::factory()->create(['status' => 'cancelled']);

        CreateShipment::dispatchSync($order);

        $this->assertSame('cancelled', $order->refresh()->status);
        Bus::assertNotDispatched(PushTrackingToShop::class);
    }

    public function test_salje_tracking_broj_u_shop(): void
    {
        Http::fake(['beta.example.com/*' => Http::response([])]);
        $shop = Shop::factory()->create(['platform' => 'woocommerce', 'domain' => 'beta.example.com',
            'api_key' => 'ck_test', 'api_secret' => 'cs_test']);
        $order = Order::factory()->for($shop)->create(['external_id' => '55', 'carrier' => 'FakeExpress',
            'tracking_number' => 'SMS123']);

        PushTrackingToShop::dispatchSync($order);

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/orders/55/notes')
            && str_contains($r['note'], 'SMS123'));
        Http::assertSent(fn (Request $r) => $r->method() === 'PUT' && $r['status'] === 'completed');
    }

    public function test_soap_servis_vraca_tracking_broj(): void
    {
        $shipment = (new CourierService)->createShipment('A-1', 'RS', 31500);      // tačno na granici

        $this->assertSame('FakeExpress', $shipment['carrier']);
        $this->assertMatchesRegularExpression('/^SMS[0-9A-F]{10}$/', $shipment['trackingNumber']);
    }

    public function test_soap_servis_odbija_pretezak_paket(): void
    {
        $this->expectException(SoapFault::class);
        $this->expectExceptionMessage('Paket je teži od 31,5 kg');

        (new CourierService)->createShipment('A-1', 'RS', 31501);
    }
}
