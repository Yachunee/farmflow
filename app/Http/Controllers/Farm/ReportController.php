<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\ReportRequest;
use App\Models\WateringLog;
use App\Services\WaterReport;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** Watering runs listed on the page; the CSV export has all of them. */
    public const RECENT_RUNS = 50;

    public function index(ReportRequest $request, WaterReport $report): Response
    {
        $farm = $request->user()->farm()->firstOrFail();
        $period = $report->period($farm, $request->filters());

        return Inertia::render('farm/reports', [
            'filters' => [
                'location_id' => $period['location_id'],
                'from' => $period['from']->setTimezone($farm->timezone)->toDateString(),
                'to' => $period['to']->setTimezone($farm->timezone)->toDateString(),
                'trigger' => $period['trigger'],
            ],
            'zones' => $farm->locations()->orderBy('name')->get(['id', 'name']),
            'flowRate' => (float) config('farmflow.flow_rate_lpm'),
            'report' => $report->summary($farm, $period),
            'runs' => $report->logs($farm, $period)
                ->with(['location:id,name', 'triggeredBy:id,name'])
                ->latest('start_time')
                ->limit(self::RECENT_RUNS)
                ->get()
                ->map(fn (WateringLog $log) => $this->row($log)),
        ]);
    }

    /**
     * Every watering run matching the filters as CSV, streamed so long ranges stay cheap.
     */
    public function export(ReportRequest $request, WaterReport $report): StreamedResponse
    {
        $farm = $request->user()->farm()->firstOrFail();
        $period = $report->period($farm, $request->filters());
        $logs = $report->logs($farm, $period)->with(['location:id,name', 'triggeredBy:id,name'])->oldest('start_time');
        $filename = sprintf('watering-%s-to-%s.csv',
            $period['from']->setTimezone($farm->timezone)->toDateString(),
            $period['to']->setTimezone($farm->timezone)->toDateString(),
        );

        return response()->streamDownload(function () use ($logs, $farm): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ["Started ({$farm->timezone})", 'Ended', 'Zone', 'Mode', 'Trigger', 'Status', 'Minutes', 'Liters', 'Started by'], escape: '');

            foreach ($logs->lazy() as $log) {
                $row = $this->row($log);
                fputcsv($out, array_map($this->safeCell(...), [
                    $log->start_time->setTimezone($farm->timezone)->format('Y-m-d H:i'),
                    $log->end_time?->setTimezone($farm->timezone)->format('Y-m-d H:i') ?? '',
                    $row['zone'],
                    $row['mode'],
                    $row['trigger'],
                    $row['status'],
                    $row['minutes'] ?? '',
                    $row['liters'] ?? '',
                    $row['by'] ?? '',
                ]), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{id: int, zone: string, mode: string, trigger: string, status: string, started_at: string, ended_at: string|null, minutes: float|null, liters: float|null, by: string|null}
     */
    private function row(WateringLog $log): array
    {
        return [
            'id' => $log->id,
            'zone' => $log->location->name,
            'mode' => $log->mode->value,
            'trigger' => (string) $log->trigger,
            'status' => $log->status,
            'started_at' => $log->start_time->toIso8601String(),
            'ended_at' => $log->end_time?->toIso8601String(),
            'minutes' => $log->end_time ? round($log->start_time->diffInSeconds($log->end_time) / 60, 1) : null,
            'liters' => $log->water_volume_liters === null ? null : (float) $log->water_volume_liters,
            'by' => $log->triggeredBy?->name,
        ];
    }

    /**
     * Stop spreadsheet apps from running user-entered text (zone or user names) as a formula.
     */
    private function safeCell(string|int|float $value): string|int|float
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
