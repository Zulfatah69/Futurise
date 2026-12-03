<?php

namespace App\Filament\Resources\PublikasiKaryas\Pages;

use App\Filament\Resources\PublikasiKaryas\PublikasiKaryaResource;
use App\Services\PublikasiService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPublikasiKarya extends EditRecord
{
    protected static string $resource = PublikasiKaryaResource::class;

    protected ?string $previousStatus = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->previousStatus = $this->record->status;
    }

    protected function afterSave(): void
    {
        $publikasi = $this->record->fresh();
        if ($this->previousStatus === $publikasi->status) {
            return;
        }

        app(PublikasiService::class)->recordLog(
            $publikasi,
            $this->previousStatus,
            $publikasi->status,
            auth()->user(),
            $publikasi->status === 'ditarik' && $publikasi->alasan_penarikan
                ? 'Penarikan publikasi via Admin Panel: ' . $publikasi->alasan_penarikan
                : 'Status publikasi diperbarui melalui Admin Panel.'
        );
    }
}
