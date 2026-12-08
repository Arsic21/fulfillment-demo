<?php

namespace Tests\Feature;

use App\Jobs\ImportProductsCsv;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use ReflectionClass;
use Tests\TestCase;

final class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private const CSV = "sku,name,stock\nA-1,Prvi,5\nA-2,\"Drugi, veliki\",7\nA-3,Treći,0\n";

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        set_time_limit(0);          // import-slow spušta limit na 5 s za ceo PHPUnit proces
        parent::tearDown();
    }

    public function test_import_snima_fajl_i_salje_job_u_queue(): void
    {
        Queue::fake();
        $shop = Shop::factory()->create();

        $this->from('/products')
            ->post('/products/import', ['csv' => $this->upload(), 'shop_id' => $shop->id])
            ->assertRedirect('/products')
            ->assertSessionHas('ok');

        $files = Storage::disk('local')->files('imports');
        $this->assertCount(1, $files);
        Queue::assertPushed(ImportProductsCsv::class,
            fn (ImportProductsCsv $job) => $job->path === $files[0] && $job->shopId === $shop->id);
    }

    public function test_bez_fajla_vraca_gresku_za_csv(): void
    {
        Queue::fake();

        $this->post('/products/import', ['shop_id' => Shop::factory()->create()->id])
            ->assertSessionHasErrors('csv');

        Queue::assertNothingPushed();
    }

    public function test_nepostojeci_shop_vraca_gresku_za_shop_id(): void
    {
        Queue::fake();

        $this->post('/products/import', ['csv' => $this->upload(), 'shop_id' => 999])
            ->assertSessionHasErrors('shop_id');

        Queue::assertNothingPushed();
    }

    public function test_job_pravi_proizvode_iz_csv_a(): void
    {
        $shop = Shop::factory()->create();

        $this->runJob(self::CSV, $shop);

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['shop_id' => $shop->id, 'sku' => 'A-1', 'name' => 'Prvi', 'stock' => 5]);
        $this->assertDatabaseHas('products', ['sku' => 'A-2', 'name' => 'Drugi, veliki', 'stock' => 7]);
        $this->assertDatabaseHas('products', ['sku' => 'A-3', 'name' => 'Treći', 'stock' => 0]);
    }

    public function test_posle_uspesnog_importa_brise_fajl(): void
    {
        $this->runJob(self::CSV, Shop::factory()->create());

        Storage::disk('local')->assertMissing('imports/test.csv');
    }

    public function test_ponovni_import_menja_stanje_bez_duplikata(): void
    {
        $shop = Shop::factory()->create();

        $this->runJob(self::CSV, $shop);
        $this->runJob(str_replace('A-1,Prvi,5', 'A-1,Prvi,99', self::CSV), $shop);

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['sku' => 'A-1', 'stock' => 99]);
        $this->assertDatabaseHas('products', ['sku' => 'A-2', 'stock' => 7]);
    }

    public function test_ne_dira_proizvod_drugog_shopa_sa_istim_sku(): void
    {
        $other = Product::factory()->create(['sku' => 'A-1', 'name' => 'Tuđi', 'stock' => 42]);

        $this->runJob(self::CSV, Shop::factory()->create());

        $this->assertDatabaseHas('products', ['id' => $other->id, 'name' => 'Tuđi', 'stock' => 42]);
        $this->assertDatabaseCount('products', 4);
    }

    public function test_2500_redova_upisuje_sa_tri_insert_upita(): void
    {
        $shop = Shop::factory()->create();
        $csv = "sku,name,stock\n";
        for ($i = 1; $i <= 2500; $i++) {
            $csv .= "B-{$i},Proizvod {$i},1\n";
        }

        DB::enableQueryLog();
        $this->runJob($csv, $shop);

        $inserts = array_filter(DB::getQueryLog(), fn ($q) => str_starts_with($q['query'], 'insert'));
        $this->assertCount(3, $inserts);
        $this->assertDatabaseCount('products', 2500);
    }

    public function test_timeout_joba_je_manji_od_retry_after(): void
    {
        $timeout = (new ReflectionClass(ImportProductsCsv::class))
            ->getAttributes(Timeout::class)[0]->newInstance()->timeout;

        $this->assertLessThan(config('queue.connections.database.retry_after'), $timeout);
    }

    public function test_spora_verzija_upisuje_iste_proizvode(): void
    {
        $shop = Shop::factory()->create();

        $this->post('/products/import-slow', ['csv' => $this->upload(), 'shop_id' => $shop->id])
            ->assertSessionHas('ok', 'Gotovo');

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['shop_id' => $shop->id, 'sku' => 'A-2', 'stock' => 7]);
    }

    public function test_make_csv_pise_zaglavlje_i_redove(): void
    {
        $this->artisan('products:make-csv 5')->assertSuccessful();

        Storage::disk('local')->assertExists('products.csv');
        $lines = explode("\n", trim(Storage::disk('local')->get('products.csv')));
        $this->assertSame('sku,name,stock', $lines[0]);
        $this->assertCount(6, $lines);
    }

    private function upload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('products.csv', self::CSV);
    }

    private function runJob(string $csv, Shop $shop): void
    {
        Storage::put('imports/test.csv', $csv);

        (new ImportProductsCsv('imports/test.csv', $shop->id))->handle();
    }
}
