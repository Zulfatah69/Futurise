<?php

namespace App\Filament\Resources\Jadwals\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JuriRelationManager extends RelationManager
{
    protected static string $relationship = 'juri';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_lengkap')
            ->columns([
                TextColumn::make('nama_lengkap')
                    ->label('Nama Juri')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email'),

                TextColumn::make('institusi')
                    ->label('Institusi'),

                TextColumn::make('bidang_keahlian')
                    ->label('Bidang Keahlian'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->preloadRecordSelect()
                    ->label('Tugaskan Juri'),
            ])
            ->recordActions([
                DetachAction::make()
                    ->label('Batalkan Penugasan'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
