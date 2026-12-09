<?php

namespace App\Filament\Resources\InteraksiKaryas\Pages;

use App\Filament\Resources\InteraksiKaryas\InteraksiKaryaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListInteraksiKaryas extends ListRecords
{
    protected static string $resource = InteraksiKaryaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
