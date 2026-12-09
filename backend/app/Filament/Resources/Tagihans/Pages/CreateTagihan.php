<?php

namespace App\Filament\Resources\Tagihans\Pages;

use App\Exceptions\DomainException;
use App\Filament\Resources\Tagihans\TagihanResource;
use App\Services\KeuanganService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateTagihan extends CreateRecord
{
    protected static string $resource = TagihanResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(KeuanganService::class)->createInvoice($data);
        } catch (DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            throw ValidationException::withMessages([
                'data.nama_pembayar' => $e->getMessage(),
            ]);
        }
    }
}
