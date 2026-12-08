<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_raspored_ima_cetiri_zadatka(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();       // učitava routes/console.php
        $events = app(Schedule::class)->events();

        $this->assertCount(4, $events);
        $this->assertEvent($events, 'orders:reconcile', '*/15 * * * *');
        $this->assertEvent($events, 'orders:check-stale', '0 8 * * *', 'Europe/Belgrade');
        $this->assertEvent($events, 'webhooks:prune --days=30', '0 0 * * *');
        $this->assertEvent($events, 'reports:export', '0 6 * * *', 'Europe/Belgrade');
    }

    private function assertEvent(array $events, string $command, string $expression, ?string $timezone = null): void
    {
        $event = collect($events)->first(fn (Event $e) => str_ends_with($e->command, $command));

        $this->assertNotNull($event, "Nema zadatka {$command}");
        $this->assertSame($expression, $event->expression);

        if ($timezone !== null) {
            $this->assertSame($timezone, $event->timezone);
        }
    }
}
