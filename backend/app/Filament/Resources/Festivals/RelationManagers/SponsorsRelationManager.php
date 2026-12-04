<?php

namespace App\Filament\Resources\Festivals\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SponsorsRelationManager extends RelationManager
{
    protected static string $relationship = 'sponsors';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('tingkat')
                ->label('Tingkat Sponsor')
                ->options([
                    'platinum' => 'Platinum',
                    'gold' => 'Gold',
                    'silver' => 'Silver',
                    'bronze' => 'Bronze',
                    'mitra_media' => 'Mitra Media',
                    'pendukung' => 'Pendukung',
                ])
                ->required(),

            TextInput::make('urutan')
                ->label('Urutan Tampilan')
                ->numeric()
                ->default(0)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Sponsor')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('pivot.tingkat')
                    ->label('Tingkat')
                    ->badge(),

                TextColumn::make('pivot.urutan')
                    ->label('Urutan')
                    ->sortable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Tambahkan Sponsor')
                    ->preloadRecordSelect()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Select::make('tingkat')
                            ->label('Tingkat Sponsor')
                            ->options([
                                'platinum' => 'Platinum',
                                'gold' => 'Gold',
                                'silver' => 'Silver',
                                'bronze' => 'Bronze',
                                'mitra_media' => 'Mitra Media',
                                'pendukung' => 'Pendukung',
                            ])
                            ->required(),

                        TextInput::make('urutan')
                            ->label('Urutan Tampilan')
                            ->numeric()
                            ->default(0)
                            ->required(),
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah Tingkat / Urutan'),

                DetachAction::make()
                    ->label('Lepaskan Sponsor'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
