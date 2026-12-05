<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\SmsLogs\SmsLogResource;
use App\Support\Dates\JalaliDate;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class DashboardHeroWidget extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.dashboard-hero';

    public static function canView(): bool
    {
        return auth()->user()?->role?->isStaff() ?? false;
    }

    /**
     * @return array{
     *     headline: string,
     *     role: string,
     *     today: string,
     *     actions: list<array{label: string, url: string, icon: string|BackedEnum, primary: bool}>
     * }
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        return [
            'headline' => (string) __('admin.dashboard.headline', [
                'greeting' => $this->resolveGreeting(),
                'name' => (string) $user?->name,
            ]),
            'role' => (string) $user?->role?->label(),
            'today' => (string) JalaliDate::formatDateTime(Carbon::now(), 'EEEE d MMMM yyyy'),
            'actions' => $this->resolveQuickActions(),
        ];
    }

    private function resolveGreeting(): string
    {
        $hour = (int) Carbon::now('Asia/Tehran')->format('G');

        return (string) match (true) {
            $hour < 12 => __('admin.dashboard.greeting_morning'),
            $hour < 17 => __('admin.dashboard.greeting_afternoon'),
            default => __('admin.dashboard.greeting_evening'),
        };
    }

    /**
     * @return list<array{label: string, url: string, icon: string|BackedEnum, primary: bool}>
     */
    private function resolveQuickActions(): array
    {
        $actions = [];

        if (ProductResource::canAccess() && ProductResource::canCreate()) {
            $actions[] = [
                'label' => (string) __('admin.dashboard.quick_new_product'),
                'url' => ProductResource::getUrl('create'),
                'icon' => Heroicon::OutlinedPlus,
                'primary' => true,
            ];
        }

        if (CategoryResource::canAccess()) {
            $actions[] = [
                'label' => (string) __('admin.dashboard.quick_categories'),
                'url' => CategoryResource::getUrl('index'),
                'icon' => Heroicon::OutlinedTag,
                'primary' => false,
            ];
        }

        if (SmsLogResource::canAccess()) {
            $actions[] = [
                'label' => (string) __('admin.dashboard.quick_sms_logs'),
                'url' => SmsLogResource::getUrl('index'),
                'icon' => Heroicon::OutlinedChatBubbleLeftRight,
                'primary' => false,
            ];
        }

        return $actions;
    }
}
