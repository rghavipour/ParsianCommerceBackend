<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Services\Admin\UserAdminService;
use App\Support\Dates\JalaliDate;
use App\Support\Text\PersianNormalizer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'mobile';

    public static function canAccess(): bool
    {
        return auth()->user()?->role === UserRole::Admin;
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
        return (string) __('admin.navigation_groups.users');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.resources.user.label');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('admin.resources.user.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('mobile')
                            ->label((string) __('admin.fields.mobile'))
                            ->required()
                            ->maxLength(15)
                            ->regex('/^09[0-9]{9}$/')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (?string $state, Set $set): mixed => $set('mobile', PersianNormalizer::normalizeMobile($state)))
                            ->dehydrateStateUsing(fn (?string $state): ?string => PersianNormalizer::normalizeMobile($state))
                            ->unique(ignoreRecord: true),

                        TextInput::make('name')
                            ->label((string) __('admin.fields.name'))
                            ->maxLength(150)
                            ->nullable(),

                        TextInput::make('email')
                            ->label((string) __('admin.fields.email'))
                            ->email()
                            ->maxLength(255)
                            ->nullable()
                            ->unique(ignoreRecord: true),

                        Select::make('role')
                            ->label((string) __('admin.fields.role'))
                            ->options(collect(UserRole::cases())->mapWithKeys(
                                fn (UserRole $case): array => [$case->value => $case->label()]
                            )->all())
                            ->default(UserRole::Customer->value)
                            ->required(),

                        TextInput::make('password')
                            ->label((string) __('admin.fields.password'))
                            ->password()
                            ->revealable()
                            ->minLength(8)
                            ->maxLength(255)
                            ->nullable()
                            ->dehydrated(fn (?string $state): bool => filled($state)),

                        Toggle::make('is_active')
                            ->label((string) __('admin.fields.is_active'))
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('mobile')
                    ->label((string) __('admin.fields.mobile'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('name')
                    ->label((string) __('admin.fields.name'))
                    ->searchable()
                    ->placeholder('-'),

                TextColumn::make('email')
                    ->label((string) __('admin.fields.email'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('role')
                    ->label((string) __('admin.fields.role'))
                    ->badge()
                    ->color(fn (UserRole $state): string => match ($state) {
                        UserRole::Admin => 'danger',
                        UserRole::Finance => 'warning',
                        UserRole::Vendor => 'info',
                        UserRole::Customer => 'gray',
                    })
                    ->formatStateUsing(fn (UserRole $state): string => $state->label()),

                TextColumn::make('tokens_count')
                    ->label((string) __('admin.fields.tokens_count'))
                    ->counts('tokens')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label((string) __('admin.fields.created_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('role')
                    ->label((string) __('admin.filters.role'))
                    ->options(collect(UserRole::cases())->mapWithKeys(
                        fn (UserRole $case): array => [$case->value => $case->label()]
                    )->all()),

                TernaryFilter::make('is_active')
                    ->label((string) __('admin.filters.active_status')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('revoke_tokens')
                    ->label((string) __('admin.actions.revoke_tokens'))
                    ->icon(Heroicon::OutlinedArrowRightOnRectangle)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription((string) __('admin.actions.revoke_tokens_confirm'))
                    ->action(function (User $record): void {
                        $count = app(UserAdminService::class)->revokeAllTokens($record);

                        Notification::make()
                            ->success()
                            ->title((string) __('admin.notifications.tokens_revoked', ['count' => $count]))
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
