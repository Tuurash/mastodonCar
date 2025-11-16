<?php

namespace App\Forms\Components;

use Filament\Forms;
use Illuminate\Database\Eloquent\Model;
use Squire\Models\Country;

class AddressForm extends Forms\Components\Field
{
    protected string $view = 'filament-forms::components.group';

    /** @var string|callable|null */
    public $relationship = null;
    protected $isCreateAction = false;

    public function relationship(string | callable $relationship): static
    {
        $this->relationship = $relationship;

        return $this;
    }

    public function saveRelationships(): void
    {

        $state = [...$this->getState()];
        $record = $this->getRecord();
        $relationship = $record?->{$this->getRelationship()}();

        try {
            unset($state['country_name']);
        } catch (\Throwable $th) {
            //throw $th;
        }

        if ($relationship === null) {
            $this->isCreateAction = true;
            return;
        } elseif ($address = $relationship->first()) {
            $address->update($state);
        } else {
            $relationship->updateOrCreate($state);
        }

        $record?->touch();
    }

    public function getChildComponents(): array
    {

        //dd($this->getRecord()->address);
        return [
            Forms\Components\Grid::make()
                ->schema([
                    Forms\Components\Select::make('country')
                        ->default('Bangladesh')
                        //->searchable()
                        ->selectablePlaceholder(false)
                        ->disabled($this->getRecord() != null)
                        ->options(Country::where('id', 'bd')->pluck('name', 'id'))
                        //->getSearchResultsUsing(fn (string $query) => Country::where('name', 'like', '%'.$query.'%')->pluck('name', 'id'))//where('name', 'like', "%Bangladesh%")->
                        //->getOptionLabelUsing(fn ($value): ?string => Country::where('id', 'bd')->first()?->getAttribute('name'))
                ]),
            Forms\Components\TextInput::make('street')
                ->label('Street address')
                ->maxLength(255),
            Forms\Components\Grid::make(3)
                ->schema([
                    Forms\Components\TextInput::make('city')
                        ->reactive()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('state')
                        ->label('State / Province')->hidden()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('zip')
                        ->label('Zip / Postal code')
                        ->maxLength(255),
                ]),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->afterStateHydrated(function (AddressForm $component, ?Model $record) {
            $address = $record?->getRelationValue($this->getRelationship());

            $component->state($address ? $address->toArray() : [
                'country' => null,
                'street' => null,
                'city' => null,
                'state' => null,
                'zip' => null,
            ]);
        });

        $this->dehydrated(false);
    }

    public function getRelationship(): string
    {
        return $this->evaluate($this->relationship) ?? $this->getName();
    }
}
