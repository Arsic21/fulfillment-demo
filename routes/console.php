<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orders:reconcile')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('orders:check-stale')->dailyAt('08:00')->timezone('Europe/Belgrade');
Schedule::command('webhooks:prune --days=30')->daily();
Schedule::command('reports:export')->dailyAt('06:00')->timezone('Europe/Belgrade');

Artisan::command('products:make-csv {rows=50000}', function (string $rows) {
    $path = Storage::path('products.csv');
    $f = fopen($path, 'w');
    fputcsv($f, ['sku', 'name', 'stock'], escape: '');

    for ($i = 1; $i <= (int) $rows; $i++) {
        fputcsv($f, ["CSV-{$i}", "Proizvod {$i}", random_int(0, 500)], escape: '');
    }

    fclose($f);
    $this->info("Napravljen {$path}");
})->purpose('Pravi test CSV sa proizvodima');