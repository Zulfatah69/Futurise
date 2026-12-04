<?php

namespace App\Filament\Resources\Juris\Pages;

use App\Filament\Resources\Juris\JuriResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJuris extends ListRecords
{
    protected static string $resource = JuriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
