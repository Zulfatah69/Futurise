<?php

namespace App\Filament\Resources\Penilaians\Pages;

use App\Filament\Resources\Penilaians\PenilaianResource;
use App\Models\Karya;
use App\Models\KriteriaPenilaian;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreatePenilaian extends CreateRecord
{
    protected static string $resource = PenilaianResource::class;

    protected function beforeCreate(): void
    {
        $state = $this->form->getRawState();

        if (($state['status'] ?? 'draft') === 'final') {
            $karya = Karya::find($state['karya_id'] ?? null);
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

    protected function afterCreate(): void
    {
        $this->record->hitungTotalSkor();
    }
}
