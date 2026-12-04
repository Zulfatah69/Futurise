<?php

namespace App\Filament\Resources\KriteriaPenilaians\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KriteriaPenilaiansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Kriteria')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('festival.nama')
                    ->label('Festival'),

                TextColumn::make('bobot')
                    ->label('Bobot (%)')
                    ->suffix('%')
                    ->sortable(),

                TextColumn::make('skor_min')
                    ->label('Skor Minimum'),

                TextColumn::make('skor_maks')
                    ->label('Skor Maksimum'),

                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),
            ])
            ->defaultSort('urutan')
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
