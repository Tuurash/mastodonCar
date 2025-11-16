<?php

namespace App\Filament\Resources\Shop;

use App\Enums\OrderStatus;
use App\Filament\Clusters\Products\Resources\ProductResource;
use App\Filament\Resources\Shop\OrderResource\Pages;
use App\Filament\Resources\Shop\OrderResource\RelationManagers;
use App\Filament\Resources\Shop\OrderResource\Widgets\OrderStats;
use App\Forms\Components\AddressForm;
use App\Models\Shop\Customer;
use App\Models\Shop\Discount;
use App\Models\Shop\Order;
use App\Models\Shop\Product;
use App\Models\Shop\ShippingCharge;
use Closure;
use Filament\Forms;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\Database\Query\Builder as QueryBuilder;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Squire\Models\Currency;


class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $slug = 'shop/orders';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?string $navigationGroup = 'Shop';

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 3;

    public static string $defaultCurrency = 'bdt';

    public static function form(Form $form): Form
    {

        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make()
                            ->schema(static::getDetailsFormSchema($form->getOperation()))
                            ->columns(2),

                        Forms\Components\Section::make('Order items')
                            ->headerActions([
                                Action::make('reset')
                                    ->modalHeading('Are you sure?')
                                    ->modalDescription('All existing items will be removed from the order.')
                                    ->requiresConfirmation()
                                    ->color('danger')
                                    ->action(fn(Forms\Set $set) => $set('items', [])),
                            ])
                            ->schema([
                                static::getItemsRepeater($form),
                            ]),

                        Forms\Components\Section::make('Total')
                            ->schema(self::getTotalFormSchema())
                            ->columns(2),
                    ])
                    ->columnSpan(['lg' => fn(?Order $record) => $record === null ? 3 : 2]),

                Forms\Components\Section::make()
                    ->schema([
                        Forms\Components\Placeholder::make('created_at')
                            ->label('Created at')
                            ->content(fn(Order $record): ?string => $record->created_at?->diffForHumans()),

                        Forms\Components\Placeholder::make('updated_at')
                            ->label('Last modified at')
                            ->content(fn(Order $record): ?string => $record->updated_at?->diffForHumans()),
                    ])
                    ->columnSpan(['lg' => 1])
                    ->hidden(fn(?Order $record) => $record === null),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge(),
                /* Tables\Columns\TextColumn::make('currency')
                    ->getStateUsing(fn($record): ?string => Currency::find($record->currency)?->name ?? null)
                    ->searchable()
                    ->sortable()
                    ->toggleable(), */
                Tables\Columns\TextColumn::make('subtotal')
                    ->searchable()
                    ->sortable()
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('bdt'),
                    ]),
                /* Tables\Columns\TextColumn::make('discount_amount')
                    ->label('Discount')
                    ->searchable()
                    ->sortable()
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('bdt'),
                    ]), */

                Tables\Columns\TextColumn::make('shipping_price')
                    ->label('Shipping cost')
                    ->searchable()
                    ->sortable()
                    ->toggleable()
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('bdt'),
                    ]),
                Tables\Columns\TextColumn::make('total_price')
                    ->label('Total price')
                    ->searchable()
                    ->sortable()
                    ->getStateUsing(function ($record) {
                        return $record->total_price + $record->shipping_price;
                    })
                    ->summarize(
                        Tables\Columns\Summarizers\Summarizer::make()
                            ->using(fn(QueryBuilder $query): string => $query->sum('total_price') + $query->sum('shipping_price'))
                            ->money('bdt')
                    ),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Order Date')
                    ->dateTime('Y-m-d, h:i a')
                    ->toggleable(),

                /* Tables\Columns\TextColumn::make('coupon_code')
                    ->label('Coupon')
                    ->searchable()
                    ->sortable(), */
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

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
            ->groupedBulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    /* ->action(function () {
                        Notification::make()
                            ->title('Now, now, don\'t be cheeky, leave some records for others to play with!')
                            ->warning()
                            ->send();
                    }) */,
            ])
            ->groups([
                Tables\Grouping\Group::make('created_at')
                    ->label('Order Date')
                    ->date()
                    ->collapsible(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function getWidgets(): array
    {
        return [
            OrderStats::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    /** @return Builder<Order> */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScope(SoftDeletingScope::class);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['number', 'customer.name'];
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        /** @var Order $record */

        return [
            'Customer' => optional($record->customer)->name,
        ];
    }

    /** @return Builder<Order> */
    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['customer', 'items']);
    }

    public static function getNavigationBadge(): ?string
    {
        /** @var class-string<Model> $modelClass */
        $modelClass = static::$model;

        return (string) $modelClass::where('status', 'new')->count();
    }

    /** @return Forms\Components\Component[] */
    public static function getDetailsFormSchema($mode): array
    {

        $formElements = [
            Forms\Components\TextInput::make('number')
                ->default('OR-' . random_int(100000, 999999))
                ->disabled()
                ->dehydrated()
                ->required()
                ->maxLength(32)
                ->unique(Order::class, 'number', ignoreRecord: true),
            /* Forms\Components\TextInput::make('customer.name')
                ->readonly(), */

            Forms\Components\Select::make('shop_customer_id')
                ->relationship('customer', 'name')
                ->disabled($mode != 'create')
                ->reactive()
                ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                    $customer = Customer::find($state);
                    $set('customer_phone', $customer?->phone);
                    $set('customer_email', $customer?->email);
                })
                ->afterStateHydrated(function ($state, Forms\Get $get, Forms\Set $set) {
                    $customer = Customer::find($state);
                    $set('customer_phone', $customer?->phone);
                    $set('customer_email', $customer?->email);
                })
                ->searchable(true),

            Forms\Components\TextInput::make('customer_phone')
                ->label('Customer phone')
                //->default(fn ($record) => $record?->customer?->phone ?? '')
                ->disabled(),

            Forms\Components\TextInput::make('customer_email')
                ->label('Customer email')
                //->default(fn ($record) => $record?->customer?->email ?? '')
                ->disabled(),
            //->required(),
            /*->createOptionForm([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255),

                    Forms\Components\TextInput::make('email')
                        ->label('Email address')
                        ->required()
                        ->email()
                        ->maxLength(255)
                        ->unique(),

                    Forms\Components\TextInput::make('phone')
                        ->maxLength(255),

                    Forms\Components\Select::make('gender')
                        ->placeholder('Select gender')
                        ->options([
                            'male' => 'Male',
                            'female' => 'Female',
                        ])
                        ->required()
                        ->native(false),
                ])
                ->createOptionAction(function (Action $action) {
                    return $action
                        ->modalHeading('Create customer')
                        ->modalSubmitActionLabel('Create customer')
                        ->modalWidth('lg');
                }) */

            Forms\Components\ToggleButtons::make('status')
                ->inline()
                ->options(OrderStatus::class)
                ->required()
                ->columnSpan('full'),

            /* Forms\Components\Select::make('currency')
                ->getSearchResultsUsing(fn (string $query) => Currency::where('name', 'like', "%Bangladesh%")->pluck('name', 'id'))
                ->getOptionLabelUsing(fn ($value): ?string => Currency::firstWhere('id', $value)?->getAttribute('name'))
                ->required(), */

            Forms\Components\TextInput::make('currency')
                ->hidden()
                ->default('bdt')
                ->maxLength(255),

            AddressForm::make('address')
                ->columnSpan('full'),

            Forms\Components\MarkdownEditor::make('notes')
                ->columnSpan('full'),
            ];

        return $formElements;
    }

    public static function getTotalFormSchema(): array
    {
        $datetime = now()->format('Y-m-d H:i:s');

        return [

            Forms\Components\Placeholder::make('subtotal')
                ->content(function ($get) {
                    return self::getSubtotal($get);
                }),

            Forms\Components\TextInput::make('discount_amount')->readonly(),

            Forms\Components\TextInput::make('coupon_code')
                ->suffixActions(
                    [
                        Action::make('editInput')
                            ->icon('heroicon-o-pencil') // Add an edit icon
                            ->tooltip('Change')
                            ->modalHeading('')
                            //->modalHeading('Modify Input Field') // Modal heading
                            //->modalDescription('Enter the new value for the input field.')
                            ->modalSubmitActionLabel('Apply')
                            //->modalContentFooter(new HtmlString('Footer text'))
                            ->form([
                                Forms\Components\Select::make('newCouponId')
                                    ->label('Coupon code')
                                    ->searchable()
                                    ->options(Discount::query()->where('is_active', 1)
                                        ->where('active_from', '<=', $datetime)
                                        ->where('expire_at', '>=', $datetime)->pluck('code', 'id')
                                    )
                                    ->required(),
                            ])
                            ->action(function (array $data, callable $set) {

                                $coupon = Discount::find($data['newCouponId']);

                                $set('coupon_code', $coupon->code);
                                $set('discount_amount', $coupon->amount);

                                return;
                            }),

                        // Separator as a custom icon or HTML
                        Action::make('separator')
                            //->icon('heroicon-o-minus') // Use a simple line icon
                            ->label('')
                            ->color('secondary')
                            ->extraAttributes(['style' => 'pointer-events: none; width: 1px; height: 24px; background-color: #d1d5db; margin: 0 8px;'])
                            ->disabled(), // Prevent clicking the separator

                        Action::make('deleteInput')
                            ->disabled(function(callable $get){
                                return $get('coupon_code') == '' && $get('discount_amount')==0;
                            })
                            ->icon('heroicon-o-trash') // Add an edit icon
                            ->tooltip('Delete')
                            ->modalWidth(\Filament\Support\Enums\MaxWidth::ExtraSmall)
                            ->modalHeading('Do you want to remove coupon and discout?') // Modal heading
                            //->modalDescription('Enter the new value for the input field.')
                            ->color('danger')
                            ->modalSubmitActionLabel('Confirm')
                            ->action(function (callable $set) {

                                $set('coupon_code', '');
                                $set('discount_amount', 0);

                                return;
                            }),
                    ]
                )
                ->readonly(),

            Forms\Components\TextInput::make('shipping_price')
                ->readonly(),

            Forms\Components\Placeholder::make('total_price')
                ->inlineLabel()
                ->label(new HtmlString('<p class="font-bold">Total price</p>'))
                ->extraAttributes(['class' => 'font-bold text-xl'])
                ->content(function ($get) {
                    return self::getSubtotal($get) - $get('discount_amount') + $get('shipping_price');
                })->columnSpanFull()
        ];
    }

    public static function getSubtotal($get)
    {
        $subtotal = collect($get('items'))->map(function ($item) {
            return [
                'price' => $item['unit_price'] * $item['qty'],
            ];
        })->sum('price');
        return $subtotal;
    }


    public static function updateTotal($parentForm, $state, $get, $set)
    {
        $total = 0;

        //dd($parentForm?->getState());

        //$get = self::form(Form $form)->get();

        //dd($get('form'), $get('subtotal'));

        //dd($state);

        foreach ($get('items') as $item) {
            $quantity = $item['qty'] ?? 0;
            $price = $item['unit_price'] ?? 0;

            // Calculate subtotal for each item and add it to total
            $total += $quantity * $price;
        }

        // Update the total field
        $set('subtotal', round($total));
        $set('total_price', round($total) - $get('discount_amount'));
    }

    public static function getItemsRepeater($parentForm = null): Repeater
    {
        return Repeater::make('items')
            ->relationship()
            ->schema([
                Forms\Components\Select::make('shop_product_id')
                    ->label('Product')
                    ->options(Product::query()->pluck('name', 'id'))
                    ->required()
                    ->reactive()
                    ->dehydrated()
                    ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) use ($parentForm) {

                        $product = Product::find($state);
                        $set('unit_price', $product?->price ?? 0);
                        //$set('qty', 1);
                        //self::updateTotal($parentForm, $state, $get, $set);
                    })
                    ->distinct()
                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                    ->columnSpan([
                        'md' => 5,
                    ])
                    ->searchable(),

                Forms\Components\TextInput::make('qty')
                    ->label('Quantity')
                    ->numeric()
                    ->reactive()
                    ->default(1)
                    ->minValue(1)
                    ->columnSpan([
                        'md' => 2,
                    ])
                    ->required(),

                Forms\Components\TextInput::make('unit_price')
                    ->label('Unit Price')
                    ->readonly()
                    ->dehydrated()
                    ->numeric()
                    ->reactive()
                    ->required()
                    ->columnSpan([
                        'md' => 3,
                    ]),
            ])
            ->extraItemActions([
                Action::make('openProduct')
                    ->tooltip('Open product')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(function (array $arguments, Repeater $component): ?string {
                        $itemData = $component->getRawItemState($arguments['item']);

                        $product = Product::find($itemData['shop_product_id']);

                        if (! $product) {
                            return null;
                        }

                        return ProductResource::getUrl('edit', ['record' => $product]);
                    }, shouldOpenInNewTab: true)
                    ->hidden(fn(array $arguments, Repeater $component): bool => blank($component->getRawItemState($arguments['item'])['shop_product_id'])),
            ])
            ->orderColumn('sort')
            ->defaultItems(1)
            ->hiddenLabel()
            ->columns([
                'md' => 10,
            ])
            ->required();
    }
}
