<?php

namespace App\Filament\Clusters\Products\Resources\ProductResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Components\Group;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TestdrivesRelationManager extends RelationManager
{
    protected static ?string $title = 'Test Drives';

    protected static string $relationship = 'testdrives';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TimePicker::make('time_from')
                    ->required(),
                Forms\Components\TimePicker::make('time_to')
                    ->required(),
                Forms\Components\TextInput::make('duration')
                    ->label('Total time (hrs)')
                    ->numeric()
                    ->required(),
                Forms\Components\TextInput::make('price')
                    ->numeric()
                    ->required(),

                Forms\Components\Repeater::make('addons')
                    ->relationship('addons')
                    ->schema([
                        Forms\Components\TextInput::make('price_per_person')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('price_per_meal')
                            ->numeric()
                            ->required(),
                        Forms\Components\TextInput::make('max_persons')
                            ->numeric()
                            ->required(),
                    ])
                    ->columnSpanFull()
                    ->columns(3)
                    ->maxItems(1)
            ])
            ->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID'),
                Tables\Columns\TextColumn::make('time_from')
                    ->time(),
                Tables\Columns\TextColumn::make('time_to')
                    ->time(),
                Tables\Columns\TextColumn::make('duration')
                    ->label('Total time (hrs)'),
                Tables\Columns\TextColumn::make('price'),

                Tables\Columns\TextColumn::make('addons.price_per_person')
                    ->label('Add-ons')
                    ->formatStateUsing(
                        function (string $state, $record): string {
                            $addons = $record->addons;
                            $str = '';
                            foreach ($addons as $addon) {
                                $str .= '<strong>Extra Person:</strong> BDT ' . $addon->price_per_person . ' per head ';
                                $str .= '(Max. ' . $addon->max_persons . ' persons)';
                                $str .= '<br>';
                                $str .= '<strong>Meal Combo:</strong> BDT ' . $addon->price_per_meal . ' per head ';
                                $str .= '<br>';
                                $str .= '<br>';
                            }

                            return $str;
                        }
                    )
                    ->wrap()
                    ->html(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
