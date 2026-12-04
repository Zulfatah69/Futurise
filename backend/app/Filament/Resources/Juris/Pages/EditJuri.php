<?php

namespace App\Filament\Resources\Juris\Pages;

use App\Filament\Resources\Juris\JuriResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJuri extends EditRecord
{
    protected static string $resource = JuriResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
