<?php

namespace App\Filament\Resources\Shop;

use App\Filament\Resources\Shop\ShippingChargeResource\Pages;
use App\Filament\Resources\Shop\ShippingChargeResource\RelationManagers;
use App\Models\Shop\ShippingCharge;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ShippingChargeResource extends Resource
{
    protected static ?string $model = ShippingCharge::class;

    protected static ?string $slug = 'shop/shipping-charge';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationGroup = 'Shop';

    //protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 4;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function getNavigationIcon(): string
    {
        return asset('icons/shipping_icon.svg');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('inside_dhaka')
                ->numeric()
                //->maxLength(10)
                ->required(),
                Forms\Components\TextInput::make('outside_dhaka')
                ->numeric()
                //->maxLength(10)
                ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                ->sortable()
                ->searchable(),

                Tables\Columns\TextColumn::make('charge')
                ->sortable()
                ->searchable()
            ])
            ->filters([
                //
            ])
            ->actions([
                //Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShippingCharges::route('/'),
            'create' => Pages\CreateShippingCharge::route('/create'),
            'edit' => Pages\EditShippingCharge::route('/{record}/edit'),
        ];
    }
}
