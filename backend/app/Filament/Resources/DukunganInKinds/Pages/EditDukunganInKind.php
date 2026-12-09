<?php

namespace App\Filament\Resources\DukunganInKinds\Pages;

use App\Filament\Resources\DukunganInKinds\DukunganInKindResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDukunganInKind extends EditRecord
{
    protected static string $resource = DukunganInKindResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
