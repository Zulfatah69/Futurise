<?php

namespace App\Filament\Resources\InteraksiKaryas\Pages;

use App\Exceptions\DomainException;
use App\Filament\Resources\InteraksiKaryas\InteraksiKaryaResource;
use App\Models\Karya;
use App\Services\VisitorService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateInteraksiKarya extends CreateRecord
{
    protected static string $resource = InteraksiKaryaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            $karya = Karya::findOrFail($data['karya_id']);
            $record = app(VisitorService::class)->recordInteraction($karya, $data);

            if (! empty($data['status_moderasi']) && $record->status_moderasi !== $data['status_moderasi']) {
                $record->update(['status_moderasi' => $data['status_moderasi']]);
            }

            return $record;
        } catch (DomainException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            throw ValidationException::withMessages([
                'data.jenis' => $e->getMessage(),
            ]);
        }
    }
}
