<?php

namespace App\Filament\Resources\Units;

use App\Filament\Resources\Units\Pages\ManageUnits;
use App\Models\Unit;
use App\Services\Admin\CatalogAdminService;
use App\Services\Catalog\UnitService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UnitResource extends Resource
{
    protected static ?string $model = Unit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function canAccess(): bool
    {
        return auth()->user()?->role?->canManageCatalog() ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return (string) __('admin.navigation_groups.catalog');
    }

    public static function getModelLabel(): string
    {
        return (string) __('admin.resources.unit.label');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('admin.resources.unit.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label((string) __('admin.fields.title'))
                    ->required()
                    ->maxLength(50),

                TextInput::make('symbol')
                    ->label((string) __('admin.fields.symbol'))
                    ->maxLength(20)
                    ->nullable(),

                Toggle::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label((string) __('admin.fields.title'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('symbol')
                    ->label((string) __('admin.fields.symbol'))
                    ->placeholder('-'),

                TextColumn::make('products_count')
                    ->label((string) __('admin.fields.products_count'))
                    ->counts('products')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn () => UnitService::clearCache()),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->action(function (Unit $record): void {
                        $deleted = app(CatalogAdminService::class)->deleteOrDeactivateUnit($record);

                        if (! $deleted) {
                            Notification::make()
                                ->warning()
                                ->title((string) __('admin.notifications.unit_in_use_deactivated'))
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUnits::route('/'),
        ];
    }
}
