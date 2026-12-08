<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('orders:check-stale {--days=2}')]
#[Description('Prijavi ordere koji predugo čekaju')]
final class CheckStaleOrders extends Command
{
    public function handle(): int
    {
        $days  = (int) $this->option('days');
        $stale = Order::open()->where('created_at', '<', now()->subDays($days))->count();

        if ($stale > 0) {
            Log::warning("{$stale} ordera čeka duže od {$days} dana");
        }

        $this->info("Zaglavljenih ordera: {$stale}");

        return self::SUCCESS;
    }
}