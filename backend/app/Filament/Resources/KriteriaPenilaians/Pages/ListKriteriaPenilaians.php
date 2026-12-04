<?php

namespace App\Filament\Resources\KriteriaPenilaians\Pages;

use App\Filament\Resources\KriteriaPenilaians\KriteriaPenilaianResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListKriteriaPenilaians extends ListRecords
{
    protected static string $resource = KriteriaPenilaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
