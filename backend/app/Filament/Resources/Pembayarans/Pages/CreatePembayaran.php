<?php

namespace App\Filament\Resources\Pembayarans\Pages;

use App\Exceptions\DomainException;
use App\Filament\Resources\Pembayarans\PembayaranResource;
use App\Services\KeuanganService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreatePembayaran extends CreateRecord
{
    protected static string $resource = PembayaranResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(KeuanganService::class)->submitPayment($data);
        } catch (DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            throw ValidationException::withMessages([
                'data.nomor_referensi' => $e->getMessage(),
            ]);
        }
    }
}
