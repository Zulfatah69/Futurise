<?php

namespace App\Filament\Resources\Booths\Tables;

use App\Models\Festival;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Table;

class BoothsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')
                    ->label('Kode Booth')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('festival.nama')
                    ->label('Festival')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('zona.nama')
                    ->label('Zona')
                    ->placeholder('-'),

                TextColumn::make('lokasi.nama')
                    ->label('Lokasi')
                    ->placeholder('-'),

                TextColumn::make('tipe')
                    ->label('Tipe Booth')
                    ->badge()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'tersedia' => 'success',
                        'dipesan' => 'warning',
                        'terisi' => 'info',
                        'tidak_tersedia' => 'danger',
                        default => 'gray',
                    }),

                IconColumn::make('ada_internet')
                    ->label('Internet')
                    ->boolean(),

                TextColumn::make('listrik_watt')
                    ->label('Listrik')
                    ->suffix(' Watt')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('festival_id')
                    ->label('Festival')
                    ->options(Festival::pluck('nama', 'id')),

                SelectFilter::make('status')
                    ->label('Status Booth')
                    ->options([
                        'tersedia' => 'Tersedia',
                        'dipesan' => 'Dipesan',
                        'terisi' => 'Terisi',
                        'tidak_tersedia' => 'Tidak Tersedia',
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
