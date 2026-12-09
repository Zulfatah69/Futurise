<?php

namespace App\Filament\Resources\KaryaMitras\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KontribusisRelationManager extends RelationManager
{
    protected static string $relationship = 'kontribusis';

    protected static ?string $title = 'Kontribusi Mitra';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('jenis')
                ->label('Jenis Kontribusi')
                ->options([
                    'dana'             => 'Dana',
                    'perangkat'        => 'Perangkat',
                    'akses_data'       => 'Akses Data',
                    'tenaga_ahli'      => 'Tenaga Ahli',
                    'tempat'           => 'Tempat',
                    'publikasi'        => 'Publikasi',
                    'lisensi_software' => 'Lisensi Software',
                    'lainnya'          => 'Lainnya',
                ])
                ->required(),

            TextInput::make('deskripsi')
                ->label('Deskripsi Kontribusi')
                ->required()
                ->maxLength(255),

            TextInput::make('nilai')
                ->label('Estimasi Nilai (Rp)')
                ->numeric()
                ->minValue(0)
                ->prefix('Rp')
                ->nullable(),

            DatePicker::make('tanggal')
                ->label('Tanggal Kontribusi'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('deskripsi')
            ->columns([
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge(),

                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->searchable()
                    ->limit(50),

                TextColumn::make('nilai')
                    ->label('Nilai')
                    ->money('IDR')
                    ->placeholder('-'),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Kontribusi'),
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
