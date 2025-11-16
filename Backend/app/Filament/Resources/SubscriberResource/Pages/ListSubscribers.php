<?php

namespace App\Filament\Resources\SubscriberResource\Pages;

use App\Filament\Exports\Shop\SubscriberExporter;
use App\Filament\Resources\SubscriberResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\CreateAction::make(),
            //Actions\DeleteAction::make()
            Actions\ExportAction::make()
                ->requiresConfirmation(false)
                ->modalHidden(true)
                ->exporter(SubscriberExporter::class),
        ];
    }
}
