<?php

namespace App\Filament\Resources\Tagihans\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AlokasisRelationManager extends RelationManager
{
    protected static string $relationship = 'alokasis';

    protected static ?string $title = 'Alokasi Pembayaran Terverifikasi';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pembayaran.nomor_referensi')
                    ->label('No. Referensi Pembayaran')
                    ->searchable(),

                TextColumn::make('pembayaran.nama_pengirim')
                    ->label('Pengirim'),

                TextColumn::make('jumlah_alokasi')
                    ->label('Jumlah Alokasi')
                    ->money('IDR'),

                TextColumn::make('catatan')
                    ->label('Catatan')
                    ->placeholder('-'),

                TextColumn::make('created_at')
                    ->label('Tanggal Alokasi')
                    ->dateTime('d M Y, H:i'),
            ]);
    }
}
