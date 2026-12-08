<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('reports:export {--date= : YYYY-MM-DD, podrazumevano juče}')]
#[Description('Snima CSV sa brojem ordera po shopu i statusu za jedan dan')]
final class ExportReports extends Command
{
    public function handle(): int
    {
        $date = $this->option('date') ?: now()->subDay()->toDateString();   // dan po UTC-u, kao created_at u bazi

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $this->error('Datum mora biti u formatu YYYY-MM-DD.');

            return self::INVALID;
        }

        $next = Carbon::parse($date)->addDay()->toDateString();

        $rows = Order::query()
            ->join('shops', 'shops.id', '=', 'orders.shop_id')
            ->where('orders.created_at', '>=', $date)          // opseg, a ne whereDate():
            ->where('orders.created_at', '<', $next)           // DATE(kolona) ne može da koristi indeks
            ->groupBy('shops.name', 'orders.status')
            ->orderBy('shops.name')
            ->orderBy('orders.status')
            ->select('shops.name as shop', 'orders.status', DB::raw('COUNT(*) as broj'))
            ->get();

        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['shop', 'status', 'broj'], escape: '');
        foreach ($rows as $row) {
            fputcsv($out, [$row->shop, $row->status, $row->broj], escape: '');   // navodnici kad polje ima razmak ili zarez
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $path = "exports/orders-{$date}.csv";

        if (! Storage::put($path, $csv)) {                   // put() po defaultu vraća false, ne baca grešku
            $this->error("Ne mogu da snimim {$path}: proveri dozvole za storage/app/private/exports");

            return self::FAILURE;
        }

        $this->info('Snimljeno: '.Storage::path($path)." ({$rows->count()} redova)");

        return self::SUCCESS;
    }
}
