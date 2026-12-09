<?php

namespace App\Filament\Resources\KaryaMitras\Pages;

use App\Filament\Resources\KaryaMitras\KaryaMitraResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKaryaMitra extends EditRecord
{
    protected static string $resource = KaryaMitraResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
