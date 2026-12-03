<?php

namespace App\Console\Commands;

use App\Models\Farm;
use App\Services\WeatherService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

#[Signature('farmflow:fetch-weather {--farm= : Only this farm id}')]
#[Description('Refresh the Open-Meteo forecast for every farm with coordinates')]
class FetchWeather extends Command
{
    public function handle(WeatherService $weather): int
    {
        $farms = Farm::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($this->option('farm'), fn ($query, $id) => $query->whereKey($id))
            ->get();

        $failures = 0;

        foreach ($farms as $farm) {
            try {
                $this->info("{$farm->name}: stored {$weather->fetch($farm)} hourly records.");
            } catch (Throwable $exception) {
                // Keep the previous forecast; the UI flags it stale after a few hours.
                report($exception);
                $this->warn("{$farm->name}: {$exception->getMessage()}");
                $failures++;
            }
        }

        return $failures > 0 && $failures === $farms->count() ? self::FAILURE : self::SUCCESS;
    }
}
