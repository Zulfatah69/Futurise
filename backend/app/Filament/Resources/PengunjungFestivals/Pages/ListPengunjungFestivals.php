<?php

namespace App\Filament\Resources\PengunjungFestivals\Pages;

use App\Filament\Resources\PengunjungFestivals\PengunjungFestivalResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPengunjungFestivals extends ListRecords
{
    protected static string $resource = PengunjungFestivalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
