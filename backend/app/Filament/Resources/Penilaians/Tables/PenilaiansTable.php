<?php

namespace App\Filament\Resources\Penilaians\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PenilaiansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                TextColumn::make('karya.judul')
                    ->label('Karya')
                    ->searchable(),

                TextColumn::make('juri.nama_lengkap')
                    ->label('Juri')
                    ->searchable(),

                TextColumn::make('tahap')
                    ->label('Tahap')
                    ->badge(),

                TextColumn::make('total_skor')
                    ->label('Total Skor')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'final' => 'success',
                        'draft' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('dinilai_pada')
                    ->label('Waktu Penilaian')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('tahap')
                    ->options([
                        'seleksi' => 'Seleksi',
                        'final' => 'Final',
                    ]),

                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'final' => 'Final',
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
