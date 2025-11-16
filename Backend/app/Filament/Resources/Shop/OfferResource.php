<?php

namespace App\Filament\Resources\Shop;

use App\Filament\Resources\Shop\OfferResource\Pages;
use App\Filament\Resources\Shop\OfferResource\RelationManagers;
use App\Models\Shop\Offer;
use Filament\Forms;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class OfferResource extends Resource
{
    protected static ?string $model = Offer::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Shop';

    protected static ?int $navigationSort = 5;

    protected static function createAnother()
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('title')
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn(string $operation, $state, Forms\Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null)
                    ->required(),

                Forms\Components\TextInput::make('slug')
                    ->disabled()
                    ->dehydrated()
                    ->required()
                    ->maxLength(255)
                    ->unique(Offer::class, 'slug', ignoreRecord: true),

                SpatieMediaLibraryFileUpload::make('media')
                    ->label('Image (1320 * 592)')
                    ->collection('offer-image')
                    ->panelLayout('grid'),

                Group::make()
                    ->schema([
                        Forms\Components\TextInput::make('sort')
                            ->numeric()
                            ->default(1),

                        Forms\Components\Toggle::make('is_visible')
                            ->label('Visible to customers.')
                            ->inline(false)
                            ->default(true),
                    ])
                    ->columns(2),

                RichEditor::make('content')->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated(false)
            ->defaultSort('sort', 'asc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('Image')
                    ->collection('offer-image'),
                TextColumn::make('title'),
                TextColumn::make('sort'),
                Tables\Columns\IconColumn::make('is_visible')
                    ->label('Visibility'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Last Update')
                    ->dateTime(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                /* Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]), */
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
            'index' => Pages\ListOffers::route('/'),
            'create' => Pages\CreateOffer::route('/create'),
            'edit' => Pages\EditOffer::route('/{record}/edit'),
        ];
    }
}
