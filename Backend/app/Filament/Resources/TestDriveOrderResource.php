<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\TestDriveOrderResource\Pages;
use App\Filament\Resources\TestDriveOrderResource\RelationManagers;
use App\Filament\Resources\TestDriveOrderResource\Widgets\TestDriveOrderStats;
use App\Models\Shop\TestDriveOrder;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TestDriveOrderResource extends Resource
{
    protected static ?string $model = TestDriveOrder::class;

    protected static ?string $navigationGroup = 'Shop';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('')
                    ->schema([
                        Forms\Components\TextInput::make('name')->required(),
                        Forms\Components\TextInput::make('phone')->required(),
                        Forms\Components\ToggleButtons::make('status')
                            ->inline()
                            ->options(OrderStatus::class)
                            ->required()
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('email'),
                        Forms\Components\TextInput::make('nid'),
                        Forms\Components\DatePicker::make('order_date')
                            ->label('Test Date')
                            ->required(),
                        Forms\Components\TimePicker::make('start_time')
                            ->required(),
                        Forms\Components\TextInput::make('duration')
                            ->required()
                            ->label('Duration (hrs)')
                            ->numeric(),
                        Forms\Components\TextInput::make('testdrive_price')
                            ->required()
                            ->numeric(),

                        Forms\Components\Section::make('Addons')
                            ->schema([
                                Forms\Components\TextInput::make('extra_persons'),
                                Forms\Components\TextInput::make('price_per_person'),
                                Forms\Components\TextInput::make('price_per_meal'),
                                Forms\Components\TextInput::make('addon_total_price')
                                    ->readOnly(),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('total_price')
                            ->readOnly(),
                    ])
                    ->columns(2)
                    ->columnSpan(['lg' => fn(?TestDriveOrder $record) => $record === null ? 3 : 2]),

                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Placeholder::make('created_at')
                            ->label('Created at')
                            ->content(fn(TestDriveOrder $record): ?string => $record->created_at?->diffForHumans()),

                        Forms\Components\Placeholder::make('updated_at')
                            ->label('Last modified at')
                            ->content(fn(TestDriveOrder $record): ?string => $record->updated_at?->diffForHumans()),
                    ])
                    ->columnSpan(['lg' => 1])
                    ->hidden(fn (?TestDriveOrder $record) => $record === null),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            //->recordUrl(null)
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('phone')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email address')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nid')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('order_date')
                    ->label('Test Date')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_time')
                    ->time('h:i a')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('duration')
                    ->label('Time (hrs)')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('addon.id')
                    ->formatStateUsing(
                        function (string $state, $record): string {
                            $addon = $record->addon;
                            $str = '';
                            //foreach ($addons as $addon) {
                            $str .= $addon->price_per_person . ' per head, <br>';
                            $str .= $addon->price_per_meal . ' per meal ';
                            //}

                            return $str;
                        }
                    )
                    ->html(),

                Tables\Columns\TextColumn::make('extra_persons')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_price')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Order Date')
                    ->dateTime('Y-m-d, h:i a')
                    ->toggleable(),

            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\Filter::make('filter')
                    ->form([
                        Forms\Components\DatePicker::make('order_date')
                            ->label('Test date')
                            ->placeholder(fn($state): string => ''),

                    ])->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['order_date'] ?? null,
                                fn(Builder $query, $date): Builder => $query->whereDate('order_date', '=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['order_date'] ?? null) {
                            $indicators['order_date'] = 'Test date ' . Carbon::parse($data['order_date'])->toFormattedDateString();
                        }

                        return $indicators;
                    }),

                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('created_from')
                            ->placeholder(fn($state): string => 'Dec 18, ' . now()->subYear()->format('Y')),
                        Forms\Components\DatePicker::make('created_until')
                            ->placeholder(fn($state): string => now()->format('M d, Y')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['created_from'] ?? null,
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['created_until'] ?? null,
                                fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['created_from'] ?? null) {
                            $indicators['created_from'] = 'Order from ' . Carbon::parse($data['created_from'])->toFormattedDateString();
                        }
                        if ($data['created_until'] ?? null) {
                            $indicators['created_until'] = 'Order until ' . Carbon::parse($data['created_until'])->toFormattedDateString();
                        }

                        return $indicators;
                    }),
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

    /** @return Builder<TestDriveOrder> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class);
    }

    /** @return Builder<TestDriveOrder> */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['customer', 'addon']);
    }

    public static function getWidgets(): array
    {
        return [
            TestDriveOrderStats::class,
        ];
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestDriveOrders::route('/'),
            'create' => Pages\CreateTestDriveOrder::route('/create'),
            'edit' => Pages\EditTestDriveOrder::route('/{record}/edit'),
        ];
    }
}
