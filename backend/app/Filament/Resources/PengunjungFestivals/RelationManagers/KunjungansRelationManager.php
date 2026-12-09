<?php

namespace App\Filament\Resources\PengunjungFestivals\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KunjungansRelationManager extends RelationManager
{
    protected static string $relationship = 'kunjungan';

    protected static ?string $title = 'Riwayat Kunjungan & Check-in';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('metode')
                    ->label('Metode')
                    ->badge(),

                TextColumn::make('zona.nama')
                    ->label('Zona')
                    ->placeholder('-'),

                TextColumn::make('jadwal.judul_sesi')
                    ->label('Sesi / Jadwal')
                    ->placeholder('-'),

                TextColumn::make('waktu_masuk')
                    ->label('Waktu Masuk')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                TextColumn::make('waktu_keluar')
                    ->label('Waktu Keluar')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Masih di lokasi'),
            ])
            ->defaultSort('waktu_masuk', 'desc');
    }
}
