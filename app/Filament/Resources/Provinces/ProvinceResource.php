<?php

namespace App\Filament\Resources\Provinces;

use App\Enums\UserRole;
use App\Filament\Resources\Provinces\Pages\CreateProvince;
use App\Filament\Resources\Provinces\Pages\EditProvince;
use App\Filament\Resources\Provinces\Pages\ListProvinces;
use App\Filament\Resources\Provinces\RelationManagers\CitiesRelationManager;
use App\Models\Province;
use App\Services\Admin\GeographyAdminService;
use App\Support\Dates\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProvinceResource extends Resource
{
    protected static ?string $model = Province::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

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
        return (string) __('admin.navigation_groups.geography');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.resources.province.label');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('admin.resources.province.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label((string) __('admin.fields.name'))
                            ->required()
                            ->maxLength(100),

                        TextInput::make('slug')
                            ->label((string) __('admin.fields.slug'))
                            ->required()
                            ->maxLength(100)
                            ->unique(ignoreRecord: true),

                        TextInput::make('sort_order')
                            ->label((string) __('admin.fields.sort_order'))
                            ->numeric()
                            ->default(0)
                            ->required(),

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
                TextColumn::make('name')
                    ->label((string) __('admin.fields.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label((string) __('admin.fields.slug'))
                    ->searchable()
                    ->toggleable(),

                TextColumn::make('cities_count')
                    ->label((string) __('admin.fields.cities_count'))
                    ->counts('cities')
                    ->sortable(),

                TextColumn::make('sort_order')
                    ->label((string) __('admin.fields.sort_order'))
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label((string) __('admin.fields.updated_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label((string) __('admin.filters.active_status')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggle_active')
                    ->label((string) __('admin.actions.toggle_active'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->requiresConfirmation()
                    ->action(function (Province $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                        app(GeographyAdminService::class)->clearPublicCache($record->id);
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            CitiesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProvinces::route('/'),
            'create' => CreateProvince::route('/create'),
            'edit' => EditProvince::route('/{record}/edit'),
        ];
    }
}
