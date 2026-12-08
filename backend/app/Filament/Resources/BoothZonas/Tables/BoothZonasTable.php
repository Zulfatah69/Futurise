<?php

namespace App\Filament\Resources\BoothZonas\Tables;

use App\Models\Festival;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BoothZonasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Zona')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('festival.nama')
                    ->label('Festival')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->limit(40)
                    ->placeholder('-'),

                TextColumn::make('lantai')
                    ->label('Lantai')
                    ->sortable()
                    ->placeholder('-'),

                TextColumn::make('booths_count')
                    ->label('Jumlah Booth')
                    ->counts('booths')
                    ->sortable(),

                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('festival_id')
                    ->label('Festival')
                    ->options(Festival::pluck('nama', 'id')),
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
