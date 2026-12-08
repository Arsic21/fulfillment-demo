<?php

namespace App\Console\Commands;

use App\Models\WebhookCall;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('webhooks:prune {--days=30}')]
#[Description('Obriši stare obrađene webhook-ove')]
final class PruneWebhookCalls extends Command
{
    public function handle(): int
    {
        $deleted = WebhookCall::where('status', 'processed')
            ->where('processed_at', '<', now()->subDays((int) $this->option('days')))
            ->delete();

        $this->info("Obrisano: {$deleted}");

        return self::SUCCESS;
    }
}