<?php

namespace App\Filament\Resources\Categories;

use App\Enums\CategorySegment;
use App\Exceptions\DomainException;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Services\Admin\CatalogAdminService;
use App\Support\Dates\JalaliDate;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 2;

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
        return (string) __('admin.resources.category.label');
    }

    public static function getPluralModelLabel(): string
    {
        return (string) __('admin.resources.category.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label((string) __('admin.fields.title'))
                            ->required()
                            ->maxLength(150),

                        TextInput::make('slug')
                            ->label((string) __('admin.fields.slug'))
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),

                        Select::make('segment')
                            ->label((string) __('admin.fields.segment'))
                            ->options(collect(CategorySegment::cases())->mapWithKeys(
                                fn (CategorySegment $case): array => [$case->value => $case->label()]
                            )->all())
                            ->required(),

                        Select::make('parent_id')
                            ->label((string) __('admin.fields.parent'))
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->options(fn (?Model $record): array => Category::query()
                                ->when($record !== null, fn ($q) => $q->whereKeyNot($record->getKey()))
                                ->ordered()
                                ->pluck('title', 'id')
                                ->all()),

                        TextInput::make('display_order')
                            ->label((string) __('admin.fields.display_order'))
                            ->numeric()
                            ->default(0)
                            ->required(),

                        TextInput::make('icon_path')
                            ->label((string) __('admin.fields.icon_path'))
                            ->maxLength(255)
                            ->nullable(),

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
                TextColumn::make('title')
                    ->label((string) __('admin.fields.title'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('segment')
                    ->label((string) __('admin.fields.segment'))
                    ->badge()
                    ->formatStateUsing(fn (CategorySegment $state): string => $state->label()),

                TextColumn::make('parent.title')
                    ->label((string) __('admin.fields.parent'))
                    ->placeholder('-'),

                TextColumn::make('products_count')
                    ->label((string) __('admin.fields.products_count'))
                    ->counts('products')
                    ->sortable(),

                TextColumn::make('display_order')
                    ->label((string) __('admin.fields.display_order'))
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label((string) __('admin.fields.created_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDateTime($state))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('display_order')
            ->filters([
                SelectFilter::make('segment')
                    ->label((string) __('admin.filters.segment'))
                    ->options(collect(CategorySegment::cases())->mapWithKeys(
                        fn (CategorySegment $case): array => [$case->value => $case->label()]
                    )->all()),

                TernaryFilter::make('is_active')
                    ->label((string) __('admin.filters.active_status')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->requiresConfirmation()
                    ->action(function (Category $record): void {
                        try {
                            app(CatalogAdminService::class)->deleteCategory($record);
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
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
