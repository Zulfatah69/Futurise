<?php

namespace App\Filament\Resources\PengunjungFestivals\Pages;

use App\Filament\Resources\PengunjungFestivals\PengunjungFestivalResource;
use App\Services\ReportExportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPengunjungFestivals extends ListRecords
{
    protected static string $resource = PengunjungFestivalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCsv')
                ->label('Ekspor CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize('viewAny')
                ->action(fn () => app(ReportExportService::class)->streamCsv('visitors')),
            CreateAction::make(),
        ];
    }
}
