<?php

namespace App\Filament\Resources\Penilaians\Pages;

use App\Filament\Resources\Penilaians\PenilaianResource;
use App\Models\Karya;
use App\Models\KriteriaPenilaian;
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

        $state = $this->form->getRawState();

        if (($state['status'] ?? 'draft') === 'final') {
            $karya = Karya::find($state['karya_id'] ?? $this->record->karya_id);
            $details = collect($state['detail'] ?? []);

            if ($karya) {
                $requiredIds = KriteriaPenilaian::query()
                    ->where('festival_id', $karya->festival_id)
                    ->pluck('id')
                    ->all();

                $filledIds = $details->pluck('kriteria_id')->filter()->map(fn ($id) => (int) $id)->unique()->all();
                $missing = array_diff($requiredIds, $filledIds);

                if (count($requiredIds) > 0 && count($missing) > 0) {
                    throw ValidationException::withMessages([
                        'data.status' => 'Seluruh kriteria penilaian festival wajib diisi sebelum status diubah menjadi Final.',
                    ]);
                }
            }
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
