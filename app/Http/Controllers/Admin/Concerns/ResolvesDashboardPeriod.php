<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

trait ResolvesDashboardPeriod
{
    protected function dashboardRangeOptions(): array
    {
        return [
            '7d' => 'Last 7 days',
            'month' => 'This month',
            'quarter' => 'This quarter',
            'year' => 'This year',
            'lifetime' => 'Lifetime',
            'custom' => 'Custom range',
        ];
    }

    protected function resolveDashboardPeriod(Request $request, string $defaultRange = 'month'): array
    {
        $range = $request->query('range');
        $hasCustomDates = $request->filled('from') || $request->filled('to');
        $today = Carbon::today();

        // Preset ranges (including lifetime) always win over leftover from/to
        // query params so a prior custom pick cannot override "Lifetime".
        $presetRanges = ['today', '7d', 'week', 'month', 'quarter', 'year', 'lifetime', 'all'];

        if ($range === 'custom' || (! $range && $hasCustomDates)) {
            $from = $request->filled('from')
                ? Carbon::parse($request->query('from'))->startOfDay()
                : $today->copy()->startOfMonth();
            $to = $request->filled('to')
                ? Carbon::parse($request->query('to'))->endOfDay()
                : $today->copy()->endOfMonth();

            if ($from->gt($to)) {
                [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
            }

            return [$from, $to, 'custom'];
        }

        if ($range && ! in_array($range, $presetRanges, true) && $hasCustomDates) {
            $range = 'custom';

            return $this->resolveDashboardPeriod(
                $request->duplicate(array_merge($request->query(), ['range' => 'custom'])),
                $defaultRange
            );
        }

        switch ($range) {
            case 'today':
                $from = $today->copy()->startOfDay();
                $to = $today->copy()->endOfDay();
                break;
            case 'week':
                $from = $today->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
                $to = $today->copy()->endOfDay();
                break;
            case '7d':
                $from = $today->copy()->subDays(6)->startOfDay();
                $to = $today->copy()->endOfDay();
                break;
            case 'quarter':
                $from = $today->copy()->startOfQuarter();
                $to = $today->copy()->endOfDay();
                break;
            case 'year':
                $from = $today->copy()->startOfYear();
                $to = $today->copy()->endOfDay();
                break;
            case 'lifetime':
            case 'all':
                $from = Carbon::parse('2000-01-01')->startOfDay();
                $to = $today->copy()->endOfDay();
                $range = 'lifetime';
                break;
            case 'month':
                $from = $today->copy()->startOfMonth();
                $to = $today->copy()->endOfDay();
                $range = 'month';
                break;
            default:
                $range = in_array($defaultRange, ['today', '7d', 'week', 'month', 'quarter', 'year', 'lifetime'], true)
                    ? $defaultRange
                    : 'month';

                return $this->resolveDashboardPeriod(
                    $request->duplicate(['range' => $range]),
                    $defaultRange
                );
        }

        return [$from, $to, $range];
    }

    protected function dashboardPeriodLabel(Carbon $from, Carbon $to, ?string $range = null): string
    {
        if (in_array($range, ['lifetime', 'all'], true) || $from->year <= 2000) {
            return 'Lifetime through ' . $to->format('d M Y');
        }

        return $from->format('d M Y') . ' – ' . $to->format('d M Y');
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    protected function resolvePriorPeriod(Carbon $from, Carbon $to, string $range, string $compareMode = 'prior'): array
    {
        if ($compareMode === 'yoy') {
            $priorFrom = $from->copy()->subYear();
            $priorTo = $to->copy()->subYear();

            return [$priorFrom, $priorTo, $range];
        }

        $days = max(1, $from->diffInDays($to) + 1);
        $priorTo = $from->copy()->subDay()->endOfDay();
        $priorFrom = $priorTo->copy()->subDays($days - 1)->startOfDay();

        return [$priorFrom, $priorTo, $range];
    }
}
