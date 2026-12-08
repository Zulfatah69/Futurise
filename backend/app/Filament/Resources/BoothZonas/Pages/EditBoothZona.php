<?php

namespace App\Filament\Resources\BoothZonas\Pages;

use App\Filament\Resources\BoothZonas\BoothZonaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBoothZona extends EditRecord
{
    protected static string $resource = BoothZonaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
