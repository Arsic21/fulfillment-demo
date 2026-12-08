<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Shop;
use Closure;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// database/seeders/DemoSeeder.php; u DatabaseSeeder dodaj $this->call(DemoSeeder::class);
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Alpha (Shopify)', 'platform' => 'shopify',     'domain' => 'alpha-demo.myshopify.com'],
            ['name' => 'Beta (Woo)',      'platform' => 'woocommerce', 'domain' => 'beta.example.com'],
            ['name' => 'Gamma (ručno)',   'platform' => 'manual',      'domain' => 'gamma.local'],
        ] as $shop) {
            Shop::create($shop + ['webhook_secret' => 'woo-tajna']);
        }

        Category::insert(collect(range(1, 20))
            ->map(fn ($i) => ['name' => "Kategorija {$i}", 'created_at' => now(), 'updated_at' => now()])
            ->all());

        $this->bulk('products', 50_000, fn (int $i) => [
            'shop_id'      => $i % 3 + 1,
            'category_id'  => $i % 20 + 1,
            'sku'          => "SKU-{$i}",
            'name'         => ucfirst(fake()->words(3, true)),
            'description'  => fake()->paragraph(),
            'weight_grams' => random_int(100, 5000),
            'stock'        => random_int(0, 300),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        $statuses = ['new', 'picking', 'packed', 'shipped', 'shipped', 'shipped', 'cancelled'];

        $this->bulk('orders', 200_000, function (int $i) use ($statuses) {
            $created = now()->subMinutes(random_int(0, 525_600));   // poslednjih godinu dana

            return [
                'shop_id'       => $i % 3 + 1,
                'external_id'   => (string) $i,
                'status'        => $statuses[array_rand($statuses)],
                'customer_name' => fake()->name(),
                'country'       => fake()->randomElement(['RS', 'AT', 'DE', 'HR', 'SI']),
                'created_at'    => $created,
                'updated_at'    => $created,
            ];
        });

        // 200.000 stavki jednim SQL upitom (za vežbu nije bitno da li je proizvod iz istog shopa)
        DB::statement(<<<'SQL'
            INSERT INTO order_items (order_id, product_id, sku, quantity)
            SELECT o.id, p.id, p.sku, 1 + FLOOR(RAND() * 3)
            FROM orders o
            JOIN products p ON p.id = 1 + MOD(o.id * 7919, 50000)
            SQL);

    }

    private function bulk(string $table, int $total, Closure $row): void
    {
        for ($start = 1; $start <= $total; $start += 1000) {
            $rows = [];
            for ($i = $start; $i < min($start + 1000, $total + 1); $i++) {
                $rows[] = $row($i);
            }
            DB::table($table)->insert($rows);                // jedan INSERT sa 1.000 redova
        }
    }
}
