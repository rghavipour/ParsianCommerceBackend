<?php

namespace App\Filament\Widgets;

use App\Enums\SmsStatus;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Provinces\ProvinceResource;
use App\Filament\Resources\SmsLogs\SmsLogResource;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\SmsLog;
use App\Services\Admin\DashboardMetricsService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatalogOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->role?->isStaff() ?? false;
    }

    protected function getHeading(): ?string
    {
        return (string) __('admin.widgets.catalog_health');
    }

    protected function getDescription(): ?string
    {
        return (string) __('admin.widgets.catalog_health_desc');
    }

    protected function getStats(): array
    {
        $metrics = app(DashboardMetricsService::class);

        $failedSmsCount = SmsLog::query()
            ->where('status', SmsStatus::Failed->value)
            ->count();

        return [
            $this->decorate(
                Stat::make((string) __('admin.widgets.active_products'), number_format(Product::query()->active()->count()))
                    ->icon(Heroicon::OutlinedCube)
                    ->description((string) __('admin.widgets.active_products_desc'))
                    ->chart(array_values($metrics->dailyProductCreations()))
                    ->chartColor('primary'),
                tone: 'primary',
                url: ProductResource::canAccess() ? ProductResource::getUrl('index') : null,
            ),

            $this->decorate(
                Stat::make((string) __('admin.widgets.active_categories'), number_format(Category::query()->active()->count()))
                    ->icon(Heroicon::OutlinedTag)
                    ->description((string) __('admin.widgets.active_categories_desc')),
                tone: 'info',
                url: CategoryResource::canAccess() ? CategoryResource::getUrl('index') : null,
            ),

            $this->decorate(
                Stat::make((string) __('admin.widgets.active_cities'), number_format(City::query()->active()->count()))
                    ->icon(Heroicon::OutlinedMapPin)
                    ->description((string) __('admin.widgets.active_cities_desc')),
                tone: 'success',
                url: ProvinceResource::canAccess() ? ProvinceResource::getUrl('index') : null,
            ),

            $this->decorate(
                Stat::make((string) __('admin.widgets.failed_sms'), number_format($failedSmsCount))
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->description((string) __('admin.widgets.failed_sms_desc'))
                    ->descriptionColor($failedSmsCount > 0 ? 'danger' : 'gray')
                    ->chart(array_values($metrics->dailySmsCounts(SmsStatus::Failed)))
                    ->chartColor($failedSmsCount > 0 ? 'danger' : 'gray'),
                tone: $failedSmsCount > 0 ? 'danger' : 'gray',
                url: SmsLogResource::canAccess() ? SmsLogResource::getUrl('index') : null,
            ),
        ];
    }

    /**
     * Attach the design-system tone marker and optional drill-down link to a stat card.
     */
    private function decorate(Stat $stat, string $tone, ?string $url): Stat
    {
        return $stat
            ->url($url)
            ->extraAttributes([
                'class' => 'parsian-stat',
                'data-tone' => $tone,
            ]);
    }
}
