<?php

namespace App\Filament\Resources\KriteriaPenilaians\Pages;

use App\Filament\Resources\KriteriaPenilaians\KriteriaPenilaianResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKriteriaPenilaian extends EditRecord
{
    protected static string $resource = KriteriaPenilaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
