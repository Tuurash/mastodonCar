<?php

namespace App\Filament\Resources\TestDriveOrderResource\Pages;

use App\Filament\Resources\TestDriveOrderResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateTestDriveOrder extends CreateRecord
{
    protected static string $resource = TestDriveOrderResource::class;
}
