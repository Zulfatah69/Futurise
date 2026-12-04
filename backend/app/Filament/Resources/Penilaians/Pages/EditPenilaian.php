<?php

namespace App\Filament\Resources\Penilaians\Pages;

use App\Filament\Resources\Penilaians\PenilaianResource;
use App\Models\Penilaian;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Validation\ValidationException;

class EditPenilaian extends EditRecord
{
    protected static string $resource = PenilaianResource::class;

    protected function beforeSave(): void
    {
        if ($this->record->status === 'final') {
            throw ValidationException::withMessages([
                'data.status' => 'Penilaian final sudah dikunci dan tidak dapat diubah.',
            ]);
        }
    }

    protected function afterSave(): void
    {
        $this->record->hitungTotalSkor();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (Penilaian $record): bool => $record->status !== 'final'),
        ];
    }
}
