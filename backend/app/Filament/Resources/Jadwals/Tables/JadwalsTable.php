<?php

namespace App\Filament\Resources\Jadwals\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;

class JadwalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('judul_sesi')
                    ->label('Judul Sesi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('festival.nama')
                    ->label('Festival'),

                TextColumn::make('lokasi.nama')
                    ->label('Lokasi'),

                TextColumn::make('jenis')
                    ->label('Jenis Kegiatan')
                    ->badge(),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('waktu_mulai')
                    ->label('Mulai'),

                TextColumn::make('waktu_selesai')
                    ->label('Selesai'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->sortable(),

                IconColumn::make('is_tampil_publik')
                    ->label('Tampil Publik')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Filter Status')
                    ->options([
                        'terjadwal' => 'Terjadwal',
                        'berlangsung' => 'Berlangsung',
                        'selesai' => 'Selesai',
                        'ditunda' => 'Ditunda',
                        'dibatalkan' => 'Dibatalkan',
                    ]),

                SelectFilter::make('jenis')
                    ->label('Filter Jenis')
                    ->options([
                        'presentasi' => 'Presentasi',
                        'pameran' => 'Pameran',
                        'demo' => 'Demo',
                        'penjurian' => 'Penjurian',
                        'workshop' => 'Workshop',
                        'acara_umum' => 'Acara Umum',
                    ]),
            ])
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
