<?php

namespace App\Filament\Resources\Shop;

use App\Filament\Resources\Shop\DiscountCouponResource\Pages;
use App\Filament\Resources\Shop\DiscountCouponResource\RelationManagers;
use App\Models\Shop\Discount;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DiscountCouponResource extends Resource
{
    protected static ?string $model = Discount::class;

    protected static ?string $label = 'Discount Coupon';

    protected static ?string $navigationGroup = 'Shop';

    //protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 4;

    public static function getNavigationIcon(): string
    {
        return asset('icons/discount_icon.svg');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                            ->maxLength(50)
                            ->required(),

                Forms\Components\TextInput::make('code')
                    ->maxLength(10)
                    ->unique(ignoreRecord: true)
                    ->required(),

                Forms\Components\TextInput::make('amount')
                ->numeric()
                ->required(),

                /* Forms\Components\TextInput::make('max_amount')
                ->numeric()
                ->required(), */

                Forms\Components\DateTimePicker::make('active_from')
                    ->required(),

                Forms\Components\DateTimePicker::make('expire_at')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
        ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')
                ->sortable()
                ->searchable(),

                Tables\Columns\TextColumn::make('code')
                ->sortable()
                ->searchable(),

                Tables\Columns\TextColumn::make('amount')
                ->numeric()
                ->sortable()
                ->searchable(),

                Tables\Columns\TextColumn::make('active_from')
                ->sortable()
                ->searchable(),

                Tables\Columns\TextColumn::make('expire_at')
                ->sortable()
                ->searchable()
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListDiscountCoupons::route('/'),
            'create' => Pages\CreateDiscountCoupon::route('/create'),
            'edit' => Pages\EditDiscountCoupon::route('/{record}/edit'),
        ];
    }
}
