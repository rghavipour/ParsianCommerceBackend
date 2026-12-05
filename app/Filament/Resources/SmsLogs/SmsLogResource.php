<?php

namespace App\Filament\Resources\SmsLogs;

use App\Enums\SmsStatus;
use App\Exceptions\DomainException;
use App\Filament\Resources\SmsLogs\Pages\ListSmsLogs;
use App\Models\SmsLog;
use App\Services\Sms\SmsService;
use App\Support\Dates\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SmsLogResource extends Resource
{
    protected static ?string $model = SmsLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'mobile';

    public static function canAccess(): bool
    {
        return auth()->user()?->role?->isStaff() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getNavigationGroup(): ?string
    {
        return (string) __('admin.navigation_groups.monitoring');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.resources.sms_log.label');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('admin.resources.sms_log.plural');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('mobile')
                            ->label((string) __('admin.fields.mobile')),

                        TextEntry::make('template_name')
                            ->label((string) __('admin.fields.template_name')),

                        TextEntry::make('status')
                            ->label((string) __('admin.fields.status'))
                            ->badge()
                            ->color(fn (SmsStatus $state): string => match ($state) {
                                SmsStatus::Sent => 'success',
                                SmsStatus::Pending => 'warning',
                                SmsStatus::Failed => 'danger',
                            })
                            ->formatStateUsing(fn (SmsStatus $state): string => $state->label()),

                        TextEntry::make('retry_count')
                            ->label((string) __('admin.fields.retry_count')),

                        TextEntry::make('sent_at')
                            ->label((string) __('admin.fields.sent_at'))
                            ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                            ->placeholder('-'),

                        TextEntry::make('created_at')
                            ->label((string) __('admin.fields.created_at'))
                            ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state)),

                        KeyValueEntry::make('params')
                            ->label((string) __('admin.fields.params'))
                            ->columnSpanFull(),

                        TextEntry::make('error_details')
                            ->label((string) __('admin.fields.error_details'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label((string) __('admin.fields.id'))
                    ->sortable(),

                TextColumn::make('mobile')
                    ->label((string) __('admin.fields.mobile'))
                    ->searchable()
                    ->copyable(),

                TextColumn::make('template_name')
                    ->label((string) __('admin.fields.template_name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label((string) __('admin.fields.status'))
                    ->badge()
                    ->color(fn (SmsStatus $state): string => match ($state) {
                        SmsStatus::Sent => 'success',
                        SmsStatus::Pending => 'warning',
                        SmsStatus::Failed => 'danger',
                    })
                    ->formatStateUsing(fn (SmsStatus $state): string => $state->label()),

                TextColumn::make('retry_count')
                    ->label((string) __('admin.fields.retry_count'))
                    ->sortable(),

                TextColumn::make('error_details')
                    ->label((string) __('admin.fields.error_details'))
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('sent_at')
                    ->label((string) __('admin.fields.sent_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label((string) __('admin.fields.created_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label((string) __('admin.filters.sms_status'))
                    ->options(collect(SmsStatus::cases())->mapWithKeys(
                        fn (SmsStatus $case): array => [$case->value => $case->label()]
                    )->all()),

                SelectFilter::make('template_name')
                    ->label((string) __('admin.fields.template_name'))
                    ->options(fn (): array => SmsLog::query()
                        ->distinct()
                        ->orderBy('template_name')
                        ->pluck('template_name', 'template_name')
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make(),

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

    public static function getPages(): array
    {
        return [
            'index' => ListSmsLogs::route('/'),
        ];
    }
}
