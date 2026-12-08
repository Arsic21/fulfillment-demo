<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProductsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_prikazuje_sku_naziv_kategoriju_shop_i_prodato(): void
    {
        $product = Product::factory()
            ->for(Shop::factory()->state(['name' => 'Gamma shop']))
            ->for(Category::factory()->state(['name' => 'Alati']))
            ->create(['sku' => 'SKU-1', 'name' => 'Čekić']);
        OrderItem::factory()->create(['product_id' => $product->id, 'quantity' => 7]);

        $this->get('/products')
            ->assertOk()
            ->assertSeeInOrder(['<td>SKU-1</td>', '<td>Čekić</td>', '<td>Alati</td>', '<td>Gamma shop</td>', '<td>7</td>'], false);
    }

    public function test_sabira_prodate_komade(): void
    {
        $sold = Product::factory()->create(['name' => 'A prodavan']);
        Product::factory()->create(['name' => 'B neprodavan']);
        OrderItem::factory()->create(['product_id' => $sold->id, 'quantity' => 2]);
        OrderItem::factory()->create(['product_id' => $sold->id, 'quantity' => 3]);

        $response = $this->get('/products')->assertOk();

        $response->assertSeeInOrder(['A prodavan', '<td>5</td>', 'B neprodavan', '<td>0</td>'], false);
    }

    public function test_broj_upita_ne_zavisi_od_broja_proizvoda(): void
    {
        Product::factory()->count(5)->create();
        $withFive = count($this->queriesFor('/products'));

        Product::factory()->count(35)->create();
        $withForty = count($this->queriesFor('/products'));

        $this->assertSame($withFive, $withForty);
    }

    public function test_glavni_upit_ne_bira_opis(): void
    {
        Product::factory()->create();

        $main = collect($this->queriesFor('/products'))
            ->pluck('query')
            ->first(fn (string $sql) => str_contains($sql, 'from "products"') && str_contains($sql, 'order by "name"'));

        $this->assertNotNull($main);
        $this->assertStringNotContainsString('description', $main);
        $this->assertStringNotContainsString('select *', $main);
    }

    public function test_pretraga_trazi_samo_po_pocetku_naziva(): void
    {
        Product::factory()->create(['name' => 'Abakus']);
        Product::factory()->create(['name' => 'Kabl']);

        $this->get('/products?q=Ab')
            ->assertOk()
            ->assertSee('Abakus')
            ->assertDontSee('Kabl');
    }

    public function test_link_za_drugu_stranu_zadrzava_pretragu(): void
    {
        Product::factory()->count(60)->sequence(fn ($s) => ['name' => "Ab {$s->index}"])->create();

        $this->get('/products?q=Ab')
            ->assertOk()
            ->assertSee('q=Ab&amp;page=2', false);
    }

    private function queriesFor(string $url): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->get($url)->assertOk();
        $log = DB::getQueryLog();

        DB::disableQueryLog();

        return $log;
    }
}
