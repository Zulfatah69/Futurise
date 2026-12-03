<?php

namespace App\Filament\Resources\Karyas\Pages;

use App\Filament\Resources\Karyas\KaryaResource;
use App\Services\KaryaService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditKarya extends EditRecord
{
    protected static string $resource = KaryaResource::class;

    protected ?string $previousStatus = null;

    protected ?string $previousCatatanKurasi = null;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $this->previousStatus = $this->record->status;
        $this->previousCatatanKurasi = $this->record->catatan_kurasi;
    }

    protected function afterSave(): void
    {
        $karya = $this->record->fresh('submitter');
        $statusChanged = $this->previousStatus !== $karya->status;
        $notesChanged = $this->previousCatatanKurasi !== $karya->catatan_kurasi;

        if (! $statusChanged && ! $notesChanged) {
            return;
        }

        $karyaService = app(KaryaService::class);
        $karyaService->recordRevision(
            $karya,
            auth()->id(),
            $this->previousStatus,
            $karya->status,
            $karya->catatan_kurasi ?: 'Status atau catatan kurasi diperbarui melalui panel panitia.'
        );

        if ($statusChanged) {
            $karyaService->notifyCurationStatus($karya, $karya->status, $karya->catatan_kurasi);
        }
    }
}
