<?php

namespace App\Console\Commands;

use App\Services\IrrigationEngine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('farmflow:run-irrigation')]
#[Description('Expire stale commands, fire due schedules and evaluate every zone')]
class RunIrrigation extends Command
{
    public function handle(IrrigationEngine $engine): int
    {
        $result = $engine->tick();

        $this->info(sprintf(
            'expired %d commands, timed out %d runs, fired %d schedules, decisions: %s',
            $result['expired'],
            $result['timed_out'],
            $result['schedules'],
            collect($result['decisions'])->map(fn (int $count, string $action) => "{$action}={$count}")->implode(', ') ?: 'none',
        ));

        return self::SUCCESS;
    }
}
