<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Storage;
use SplFileObject;

#[Timeout(600)] // mora biti manje od retry_after (700 s), inače queue pokrene isti job dvaput
#[Tries(1)] // ako padne, ide u failed_jobs; queue:retry je bezbedan jer je upsert idempotentan
final class ImportProductsCsv implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $path, public int $shopId) {}

    public function handle(): void
    {
        $file = new SplFileObject(Storage::path($this->path));
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);
        $file->setCsvControl(',', '"', '');

        $batch = [];

        foreach ($file as $line => $row) {
            if ($line === 0 || count($row) < 3) {
                continue;                                   // zaglavlje i neispravni redovi
            }

            $batch[] = ['shop_id' => $this->shopId, 'sku' => $row[0], 'name' => $row[1], 'stock' => (int) $row[2]];

            if (count($batch) === 1000) {
                Product::upsert($batch, ['shop_id', 'sku'], ['name', 'stock']);   // 1 upit za 1.000 redova
                $batch = [];
            }
        }

        if ($batch !== []) {
            Product::upsert($batch, ['shop_id', 'sku'], ['name', 'stock']);
        }

        Storage::delete($this->path);   // samo posle uspeha: pao job zadržava fajl za queue:retry
    }
}
