<?php

namespace Modules\Ordering\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Gate;
use Modules\Ordering\Support\SalesReport;

/**
 * When guests order, by hour of the day (M15), for administrators.
 */
class BusiestHours extends ChartWidget
{
    private const int DAYS = 30;

    protected static ?int $sort = 30;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Busiest hours';

    protected ?string $description = 'Orders placed in each hour of the day, over the last 30 days.';

    protected ?array $options = [
        'plugins' => ['legend' => ['display' => false]],
        'scales' => [
            'x' => ['grid' => ['display' => false]],
            'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
        ],
    ];

    public static function canView(): bool
    {
        return Gate::allows('view-reports');
    }

    /**
     * The chart in words, for screen readers.
     */
    public function getChartAssistiveContent(): string
    {
        $data = $this->getCachedData();

        return collect($data['datasets'][0]['data'])
            ->filter()
            ->map(fn (int $orders, int $hour): string => "{$data['labels'][$hour]}: {$orders}")
            ->whenEmpty(fn ($lines) => $lines->push('No orders'))
            ->implode(', ');
    }

    protected function getType(): string
    {
        return 'bar';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $ordersByHour = (new SalesReport)->ordersByHour(self::DAYS);

        return [
            'datasets' => [[
                'label' => 'Orders',
                'data' => array_values($ordersByHour),
                // The panel's purple, solid: Filament's own fill is too pale to see without a border.
                'backgroundColor' => '#a855f7',
                'borderWidth' => 0,
                'borderRadius' => 4,
            ]],
            'labels' => array_map(fn (int $hour): string => sprintf('%02d:00', $hour), array_keys($ordersByHour)),
        ];
    }
}
