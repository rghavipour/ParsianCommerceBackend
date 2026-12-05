<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Support\Dates\JalaliDate;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestProductsWidget extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['default' => 'full', 'lg' => 1];

    public static function canView(): bool
    {
        return ProductResource::canAccess();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading((string) __('admin.widgets.latest_products'))
            ->description((string) __('admin.widgets.latest_products_desc'))
            ->query(fn (): Builder => Product::query()->latest('id'))
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->limit(5))
            ->recordUrl(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record]))
            ->emptyStateIcon(Heroicon::OutlinedCube)
            ->emptyStateHeading((string) __('admin.widgets.latest_products_empty'))
            ->columns([
                TextColumn::make('code')
                    ->label((string) __('admin.fields.code'))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('name')
                    ->label((string) __('admin.fields.name'))
                    ->weight('medium')
                    ->wrap(),

                IconColumn::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label((string) __('admin.fields.created_at'))
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatDate($state))
                    ->color('gray'),
            ]);
    }
}
