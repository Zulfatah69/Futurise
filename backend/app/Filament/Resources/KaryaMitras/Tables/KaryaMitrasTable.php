<?php

namespace App\Filament\Resources\KaryaMitras\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KaryaMitrasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('karya.judul')
                    ->label('Karya')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('mitra.nama')
                    ->label('Mitra')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('peran')
                    ->label('Peran')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'aktif', 'selesai' => 'success',
                        'disetujui'        => 'info',
                        'diusulkan'        => 'warning',
                        'ditolak', 'dibatalkan' => 'danger',
                        default            => 'gray',
                    }),

                TextColumn::make('kepemilikan_hki')
                    ->label('HKI')
                    ->badge(),

                TextColumn::make('kontribusis_count')
                    ->label('Kontribusi')
                    ->counts('kontribusis')
                    ->sortable(),

                TextColumn::make('hasils_count')
                    ->label('Luaran / Hasil')
                    ->counts('hasils')
                    ->sortable(),

                IconColumn::make('tampil_publik')
                    ->label('Publik')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'diusulkan'  => 'Diusulkan',
                        'disetujui'  => 'Disetujui',
                        'aktif'      => 'Aktif',
                        'selesai'    => 'Selesai',
                        'ditolak'    => 'Ditolak',
                        'dibatalkan' => 'Dibatalkan',
                    ]),

                SelectFilter::make('peran')
                    ->options([
                        'pembimbing'         => 'Pembimbing',
                        'penyedia_teknologi' => 'Penyedia Teknologi',
                        'penyedia_data'      => 'Penyedia Data',
                        'pendanaan'          => 'Pendanaan',
                        'produksi'           => 'Produksi',
                        'uji_coba'           => 'Uji Coba / Pilot',
                        'distribusi'         => 'Distribusi',
                        'mentor_bisnis'      => 'Mentor Bisnis',
                        'lainnya'            => 'Lainnya',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
