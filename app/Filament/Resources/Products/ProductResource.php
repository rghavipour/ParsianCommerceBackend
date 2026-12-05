<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\Admin\CatalogAdminService;
use App\Support\Dates\JalaliDate;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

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
        return (string) __('admin.resources.product.label');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('admin.resources.product.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('product_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make((string) __('admin.tabs.basic_info'))
                            ->schema([
                                TextInput::make('name')
                                    ->label((string) __('admin.fields.name'))
                                    ->required()
                                    ->maxLength(200)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set, ?Model $record): void {
                                        if ($record === null && is_string($state) && $state !== '') {
                                            $set('slug', Str::slug($state, '-', null) ?: Str::lower(Str::random(8)));
                                        }
                                    }),

                                TextInput::make('slug')
                                    ->label((string) __('admin.fields.slug'))
                                    ->required()
                                    ->maxLength(200)
                                    ->unique(ignoreRecord: true),

                                TextInput::make('code')
                                    ->label((string) __('admin.fields.code'))
                                    ->maxLength(50)
                                    ->nullable(),

                                Toggle::make('is_active')
                                    ->label((string) __('admin.fields.is_active'))
                                    ->default(true),

                                Textarea::make('description')
                                    ->label((string) __('admin.fields.description'))
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ])->columns(2),

                        Tab::make((string) __('admin.tabs.specs'))
                            ->schema([
                                KeyValue::make('specs')
                                    ->label((string) __('admin.fields.specs'))
                                    ->keyLabel((string) __('admin.fields.spec_key'))
                                    ->valueLabel((string) __('admin.fields.spec_value'))
                                    ->reorderable()
                                    ->columnSpanFull(),
                            ]),

                        Tab::make((string) __('admin.tabs.categories'))
                            ->schema([
                                Select::make('category_ids')
                                    ->label((string) __('admin.fields.categories'))
                                    ->multiple()
                                    ->searchable()
                                    ->preload()
                                    ->options(fn (): array => Category::query()->active()->ordered()->pluck('title', 'id')->all())
                                    ->required()
                                    ->dehydrated(false),

                                Select::make('primary_category_id')
                                    ->label((string) __('admin.fields.primary_category'))
                                    ->searchable()
                                    ->preload()
                                    ->options(fn (): array => Category::query()->active()->ordered()->pluck('title', 'id')->all())
                                    ->required()
                                    ->dehydrated(false),
                            ])->columns(2),

                        Tab::make((string) __('admin.tabs.units'))
                            ->schema([
                                Repeater::make('unit_rows')
                                    ->label((string) __('admin.fields.units'))
                                    ->dehydrated(false)
                                    ->minItems(1)
                                    ->defaultItems(1)
                                    ->schema([
                                        Select::make('unit_id')
                                            ->label((string) __('admin.fields.unit'))
                                            ->options(fn (): array => Unit::query()->active()->pluck('title', 'id')->all())
                                            ->required(),

                                        TextInput::make('conversion_rate')
                                            ->label((string) __('admin.fields.conversion_rate'))
                                            ->numeric()
                                            ->default(1)
                                            ->minValue(0.0001)
                                            ->required(),

                                        Toggle::make('is_default')
                                            ->label((string) __('admin.fields.is_default'))
                                            ->default(false),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label((string) __('admin.fields.code'))
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('name')
                    ->label((string) __('admin.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('categories.title')
                    ->label((string) __('admin.fields.categories'))
                    ->badge()
                    ->separator(','),

                IconColumn::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->boolean()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label((string) __('admin.fields.created_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label((string) __('admin.filters.active_status'))
                    ->trueLabel((string) __('admin.filters.only_active'))
                    ->falseLabel((string) __('admin.filters.only_inactive')),

                SelectFilter::make('categories')
                    ->label((string) __('admin.filters.category'))
                    ->relationship('categories', 'title'),

                TrashedFilter::make()
                    ->label((string) __('admin.filters.trashed')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->using(fn (Product $record) => app(CatalogAdminService::class)->softDeleteProduct($record)),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('activate')
                        ->label((string) __('admin.actions.activate_selected'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => true])),

                    BulkAction::make('deactivate')
                        ->label((string) __('admin.actions.deactivate_selected'))
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['is_active' => false])),

                    DeleteBulkAction::make()
                        ->using(function (Collection $records): void {
                            $service = app(CatalogAdminService::class);
                            $records->each(fn (Product $product) => $service->softDeleteProduct($product));
                        }),

                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
