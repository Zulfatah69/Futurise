<?php

namespace App\Filament\Resources\BoothZonas\Pages;

use App\Filament\Resources\BoothZonas\BoothZonaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBoothZonas extends ListRecords
{
    protected static string $resource = BoothZonaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
