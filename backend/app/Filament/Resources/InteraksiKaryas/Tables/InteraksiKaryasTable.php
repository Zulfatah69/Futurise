<?php

namespace App\Filament\Resources\InteraksiKaryas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InteraksiKaryasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pengunjungFestival.pengunjung.nama_lengkap')
                    ->label('Nama Pengunjung')
                    ->searchable(),

                TextColumn::make('karya.judul')
                    ->label('Judul Karya')
                    ->searchable(),

                TextColumn::make('jenis')
                    ->label('Jenis Interaksi')
                    ->badge(),

                TextColumn::make('rating')
                    ->label('Rating')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('komentar')
                    ->label('Komentar')
                    ->limit(40)
                    ->placeholder('-'),

                TextColumn::make('status_moderasi')
                    ->label('Status Moderasi')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'tampil'        => 'success',
                        'menunggu'      => 'warning',
                        'disembunyikan' => 'danger',
                        default         => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Waktu Interaksi')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('jenis')
                    ->options([
                        'suka'   => 'Suka',
                        'vote'   => 'Voting',
                        'simpan' => 'Simpan',
                        'ulasan' => 'Ulasan',
                    ]),

                SelectFilter::make('status_moderasi')
                    ->options([
                        'menunggu'      => 'Menunggu',
                        'tampil'        => 'Tampil',
                        'disembunyikan' => 'Disembunyikan',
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
