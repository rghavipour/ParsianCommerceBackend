<?php

namespace App\Filament\Widgets;

use App\Enums\SmsStatus;
use App\Exceptions\DomainException;
use App\Models\SmsLog;
use App\Services\Sms\SmsService;
use App\Support\Dates\JalaliDate;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class RecentSmsLogsWidget extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    public static function canView(): bool
    {
        return auth()->user()?->role?->isStaff() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading((string) __('admin.widgets.recent_sms'))
            ->description((string) __('admin.widgets.recent_sms_desc'))
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleLeftRight)
            ->emptyStateHeading((string) __('admin.widgets.recent_sms_empty'))
            ->emptyStateDescription((string) __('admin.widgets.recent_sms_empty_desc'))
            ->query(fn (): Builder => SmsLog::query()->latest('id'))
            ->defaultPaginationPageOption(5)
            ->paginationPageOptions([5, 10])
            ->columns([
                TextColumn::make('mobile')
                    ->label((string) __('admin.fields.mobile'))
                    ->copyable(),

                TextColumn::make('template_name')
                    ->label((string) __('admin.fields.template_name')),

                TextColumn::make('status')
                    ->label((string) __('admin.fields.status'))
                    ->badge()
                    ->color(fn (SmsStatus $state): string => match ($state) {
                        SmsStatus::Sent => 'success',
                        SmsStatus::Pending => 'warning',
                        SmsStatus::Failed => 'danger',
                    })
                    ->formatStateUsing(fn (SmsStatus $state): string => $state->label()),

                TextColumn::make('created_at')
                    ->label((string) __('admin.fields.created_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->color('gray'),
            ])
            ->recordActions([
                Action::make('retry')
                    ->label((string) __('admin.actions.retry_sms'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->visible(fn (SmsLog $record): bool => $record->status === SmsStatus::Failed)
                    ->requiresConfirmation()
                    ->modalDescription((string) __('admin.actions.retry_sms_confirm'))
                    ->action(function (SmsLog $record): void {
                        try {
                            app(SmsService::class)->retryFailed($record);

                            Notification::make()
                                ->success()
                                ->title((string) __('admin.notifications.sms_retried'))
                                ->send();
                        } catch (DomainException $exception) {
                            Notification::make()
                                ->danger()
                                ->title($exception->getMessage())
                                ->send();
                        }
                    }),
            ]);
    }
}
