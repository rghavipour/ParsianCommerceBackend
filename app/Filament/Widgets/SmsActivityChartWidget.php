<?php

namespace App\Filament\Widgets;

use App\Enums\SmsStatus;
use App\Services\Admin\DashboardMetricsService;
use App\Support\Dates\JalaliDate;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SmsActivityChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    protected ?string $maxHeight = '240px';

    private const int WINDOW_DAYS = 14;

    /**
     * Chart.js line colors per delivery status, aligned with the panel's semantic palette.
     *
     * @var array<string, string>
     */
    private const array STATUS_COLORS = [
        'sent' => '#10b981',
        'pending' => '#f59e0b',
        'failed' => '#f43f5e',
    ];

    public static function canView(): bool
    {
        return auth()->user()?->role?->isStaff() ?? false;
    }

    public function getHeading(): string
    {
        return (string) __('admin.widgets.sms_activity');
    }

    public function getDescription(): string
    {
        return (string) __('admin.widgets.sms_activity_desc', ['days' => self::WINDOW_DAYS]);
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array{datasets: list<array<string, mixed>>, labels: list<string>}
     */
    protected function getData(): array
    {
        $series = app(DashboardMetricsService::class)->dailySmsCountsByStatus(self::WINDOW_DAYS);

        $labels = array_map(
            fn (string $day): string => (string) JalaliDate::formatDateTime(Carbon::parse($day, 'UTC'), 'd MMM'),
            array_keys($series[SmsStatus::Sent->value]),
        );

        $datasets = [];

        foreach (SmsStatus::cases() as $status) {
            $color = self::STATUS_COLORS[$status->value];

            $datasets[] = [
                'label' => $status->label(),
                'data' => array_values($series[$status->value]),
                'borderColor' => $color,
                'backgroundColor' => $color.'1a',
                'pointBackgroundColor' => $color,
                'pointRadius' => 0,
                'pointHoverRadius' => 4,
                'borderWidth' => 2,
                'tension' => 0.35,
                'fill' => $status === SmsStatus::Sent,
            ];
        }

        return [
            'datasets' => $datasets,
            'labels' => $labels,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getOptions(): array
    {
        return [
            'interaction' => ['intersect' => false, 'mode' => 'index'],
            'plugins' => [
                'legend' => [
                    'position' => 'bottom',
                    'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'padding' => 16],
                ],
            ],
            'scales' => [
                'x' => [
                    'grid' => ['display' => false],
                    'ticks' => ['maxRotation' => 0, 'autoSkip' => true, 'maxTicksLimit' => 7],
                ],
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
        ];
    }
}
