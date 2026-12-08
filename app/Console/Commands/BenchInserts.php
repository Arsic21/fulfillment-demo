<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('bench:inserts {--rows=50000} {--indexes : dodaj 5 indeksa} {--single : red po red}')]
#[Description('Meri koliko traje upis sa indeksima i bez njih')]
final class BenchInserts extends Command
{
    public function handle(): int
    {
        Schema::dropIfExists('bench_orders');                 // svaki put kreće od prazne tabele

        Schema::create('bench_orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('shop_id');
            $t->string('external_id');
            $t->string('status');
            $t->char('country', 2);
            $t->timestamps();

            if ($this->option('indexes')) {
                $t->unique(['shop_id', 'external_id']);
                $t->index(['status', 'created_at']);
                $t->index(['shop_id', 'status', 'created_at']);
                $t->index('country');
                $t->index('updated_at');
            }
        });

        $rows = (int) $this->option('rows');
        $now  = now();
        $make = fn (int $i) => [
            'shop_id' => $i % 3 + 1, 'external_id' => (string) $i, 'status' => 'new',
            'country' => 'RS', 'created_at' => $now, 'updated_at' => $now,
        ];

        $start = microtime(true);

        if ($this->option('single')) {
            for ($i = 1; $i <= $rows; $i++) {
                DB::table('bench_orders')->insert($make($i));                 // poseban INSERT i commit za svaki red
            }
        } else {
            foreach (array_chunk(range(1, $rows), 1000) as $chunk) {
                DB::table('bench_orders')->insert(array_map($make, $chunk));  // 1.000 redova jednim INSERT-om
            }
        }

        $this->info(sprintf('%s redova za %.2f s', number_format($rows, 0, ',', '.'), microtime(true) - $start));

        return self::SUCCESS;
    }
}