<?php

namespace App\Filament\Widgets;

use App\Enums\CategorySegment;
use App\Services\Admin\DashboardMetricsService;
use Filament\Widgets\ChartWidget;

class CatalogSegmentChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    protected ?string $maxHeight = '240px';

    /**
     * Chart.js slice colors per market segment.
     *
     * @var array<string, string>
     */
    private const array SEGMENT_COLORS = [
        'industrial' => '#d97706',
        'automotive' => '#0ea5e9',
    ];

    public static function canView(): bool
    {
        return auth()->user()?->role?->isStaff() ?? false;
    }

    public function getHeading(): string
    {
        return (string) __('admin.widgets.catalog_segments');
    }

    public function getDescription(): string
    {
        return (string) __('admin.widgets.catalog_segments_desc');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
     */
    protected function getData(): array
    {
        $counts = app(DashboardMetricsService::class)->activeProductsBySegment();

        $labels = [];
        $colors = [];

        foreach (CategorySegment::cases() as $segment) {
            $labels[] = $segment->label();
            $colors[] = self::SEGMENT_COLORS[$segment->value] ?? '#94a3b8';
        }

        return [
            'datasets' => [
                [
                    'label' => (string) __('admin.widgets.active_products'),
                    'data' => array_values($counts),
                    'backgroundColor' => $colors,
                    'borderWidth' => 0,
                    'hoverOffset' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'cutout' => '72%',
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 16],
                ],
            ],
            'scales' => [
                'x' => ['display' => false],
                'y' => ['display' => false],
            ],
        ];
    }
}
