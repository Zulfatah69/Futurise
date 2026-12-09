<?php

namespace App\Filament\Resources\Pengunjungs\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PengunjungsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),

                TextColumn::make('no_telepon')
                    ->label('Nomor Telepon'),

                TextColumn::make('jenis')
                    ->label('Jenis Pengunjung')
                    ->badge()
                    ->sortable(),

                TextColumn::make('institusi')
                    ->label('Institusi')
                    ->searchable(),

                TextColumn::make('kota')
                    ->label('Kota'),

                IconColumn::make('setuju_syarat')
                    ->label('Setuju Syarat')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Tanggal Daftar')
                    ->dateTime('d M Y'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('jenis')
                    ->label('Jenis Pengunjung')
                    ->options([
                        'umum' => 'Umum',
                        'pelajar' => 'Pelajar',
                        'mahasiswa' => 'Mahasiswa',
                        'profesional' => 'Profesional',
                        'investor' => 'Investor',
                        'media' => 'Media',
                        'pemerintah' => 'Pemerintah',
                        'lainnya' => 'Lainnya',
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
