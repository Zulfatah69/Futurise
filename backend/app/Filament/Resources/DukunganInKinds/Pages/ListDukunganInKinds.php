<?php

namespace App\Filament\Resources\DukunganInKinds\Pages;

use App\Filament\Resources\DukunganInKinds\DukunganInKindResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDukunganInKinds extends ListRecords
{
    protected static string $resource = DukunganInKindResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
