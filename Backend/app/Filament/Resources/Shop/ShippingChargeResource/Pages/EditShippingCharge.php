<?php

namespace App\Filament\Resources\Shop\ShippingChargeResource\Pages;

use App\Filament\Resources\Shop\ShippingChargeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditShippingCharge extends EditRecord
{
    protected static string $resource = ShippingChargeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\DeleteAction::make(),
        ];
    }
}
