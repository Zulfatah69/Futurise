<?php

namespace App\Filament\Resources\Mitras\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MitrasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Mitra')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge()
                    ->sortable(),

                ImageColumn::make('logo')
                    ->label('Logo')
                    ->disk('public'),

                TextColumn::make('kota')
                    ->label('Kota')
                    ->searchable(),

                TextColumn::make('provinsi')
                    ->label('Provinsi')
                    ->searchable(),

                TextColumn::make('website_url')
                    ->label('Website')
                    ->limit(30),

                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->defaultSort('nama')
            ->filters([
                SelectFilter::make('aktif')
                    ->label('Status Mitra')
                    ->options([
                        1 => 'Aktif',
                        0 => 'Nonaktif',
                    ]),

                SelectFilter::make('jenis')
                    ->label('Jenis Mitra')
                    ->options([
                        'media' => 'Media',
                        'komunitas' => 'Komunitas',
                        'kampus' => 'Kampus',
                        'pemerintah' => 'Pemerintah',
                        'teknologi' => 'Teknologi',
                        'industri' => 'Industri',
                        'lembaga_nirlaba' => 'Lembaga Nirlaba',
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
