<?php

namespace App\Filament\Resources\DukunganInKinds\Pages;

use App\Filament\Resources\DukunganInKinds\DukunganInKindResource;
use App\Services\KeuanganService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateDukunganInKind extends CreateRecord
{
    protected static string $resource = DukunganInKindResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(KeuanganService::class)->recordInKind($data, auth()->user());
    }
}
