<?php

namespace App\Filament\Resources\KaryaMitras\Pages;

use App\Filament\Resources\KaryaMitras\KaryaMitraResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKaryaMitras extends ListRecords
{
    protected static string $resource = KaryaMitraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
