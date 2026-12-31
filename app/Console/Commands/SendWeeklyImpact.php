<?php

namespace App\Console\Commands;

use App\Domain\Growth\Services\WeeklyImpact;
use Illuminate\Console\Command;

class SendWeeklyImpact extends Command
{
    protected $signature = 'platform:send-weekly';

    protected $description = 'Queue «أثر الأسبوعي» for confirmed subscribers whose seven days have passed';

    public function handle(WeeklyImpact $weekly): int
    {
        if (! config('platform.weekly_enabled')) {
            $this->info('Weekly sending is off (PLATFORM_WEEKLY_ENABLED).');

            return self::SUCCESS;
        }
        $this->info('Queued: '.$weekly->sendDue());

        return self::SUCCESS;
    }
}
