<?php

namespace App\Filament\Resources\InteraksiKaryas\Pages;

use App\Filament\Resources\InteraksiKaryas\InteraksiKaryaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInteraksiKarya extends EditRecord
{
    protected static string $resource = InteraksiKaryaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
