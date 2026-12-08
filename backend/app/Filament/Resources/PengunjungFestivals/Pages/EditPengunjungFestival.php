<?php

namespace App\Filament\Resources\PengunjungFestivals\Pages;

use App\Filament\Resources\PengunjungFestivals\PengunjungFestivalResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPengunjungFestival extends EditRecord
{
    protected static string $resource = PengunjungFestivalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
