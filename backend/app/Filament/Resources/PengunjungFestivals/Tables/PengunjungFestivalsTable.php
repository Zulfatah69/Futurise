<?php

namespace App\Filament\Resources\PengunjungFestivals\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PengunjungFestivalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_tiket')
                    ->label('Kode Tiket')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('pengunjung.nama_lengkap')
                    ->label('Nama Pengunjung')
                    ->searchable(),

                TextColumn::make('festival.nama')
                    ->label('Festival')
                    ->searchable(),

                TextColumn::make('jenis_tiket')
                    ->label('Jenis Tiket')
                    ->badge(),

                TextColumn::make('mode_hadir')
                    ->label('Mode Kehadiran')
                    ->badge(),

                TextColumn::make('harga')
                    ->label('Harga')
                    ->money('IDR'),

                TextColumn::make('status_bayar')
                    ->label('Pembayaran')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status Pendaftaran')
                    ->badge(),

                TextColumn::make('terdaftar_pada')
                    ->label('Tanggal Daftar')
                    ->dateTime('d M Y H:i'),
            ])
            ->defaultSort('terdaftar_pada', 'desc')
            ->filters([
                SelectFilter::make('jenis_tiket')
                    ->label('Jenis Tiket')
                    ->options([
                        'gratis' => 'Gratis',
                        'reguler' => 'Reguler',
                        'vip' => 'VIP',
                        'undangan' => 'Undangan',
                        'media' => 'Media',
                    ]),

                SelectFilter::make('status')
                    ->label('Status Pendaftaran')
                    ->options([
                        'terdaftar' => 'Terdaftar',
                        'hadir' => 'Hadir',
                        'tidak_hadir' => 'Tidak Hadir',
                        'dibatalkan' => 'Dibatalkan',
                    ]),

                SelectFilter::make('status_bayar')
                    ->label('Status Pembayaran')
                    ->options([
                        'gratis' => 'Gratis',
                        'menunggu' => 'Menunggu',
                        'lunas' => 'Lunas',
                        'dibatalkan' => 'Dibatalkan',
                        'refund' => 'Refund',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
