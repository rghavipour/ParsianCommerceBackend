<?php

namespace App\Filament\Resources\Provinces\RelationManagers;

use App\Enums\UserRole;
use App\Models\City;
use App\Models\Province;
use App\Services\Admin\GeographyAdminService;
use App\Support\Dates\JalaliDate;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CitiesRelationManager extends RelationManager
{
    protected static string $relationship = 'cities';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->role === UserRole::Admin;
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return (string) __('admin.resources.city.plural');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label((string) __('admin.fields.name'))
                    ->required()
                    ->maxLength(100),

                TextInput::make('sort_order')
                    ->label((string) __('admin.fields.sort_order'))
                    ->numeric()
                    ->default(0)
                    ->required(),

                Toggle::make('is_active')
                    ->label((string) __('admin.fields.is_active'))
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel((string) __('admin.resources.city.label'))
            ->pluralModelLabel((string) __('admin.resources.city.plural'))
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label((string) __('admin.fields.name'))
                    ->searchable()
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
            ->headerActions([
                CreateAction::make()
                    ->after(function (): void {
                        /** @var Province $owner */
                        $owner = $this->getOwnerRecord();
                        app(GeographyAdminService::class)->clearPublicCache($owner->id);
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(fn (City $record) => app(GeographyAdminService::class)->clearPublicCache($record->province_id)),

                Action::make('toggle_active')
                    ->label((string) __('admin.actions.toggle_active'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->requiresConfirmation()
                    ->action(function (City $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                        app(GeographyAdminService::class)->clearPublicCache($record->province_id);
                    }),
            ]);
    }
}
