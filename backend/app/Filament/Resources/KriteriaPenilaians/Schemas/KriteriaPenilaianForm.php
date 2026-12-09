<?php

namespace App\Filament\Resources\KriteriaPenilaians\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class KriteriaPenilaianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('festival_id')
                ->label('Festival')
                ->relationship('festival', 'nama')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('nama')
                ->label('Nama Kriteria')
                ->required()
                ->maxLength(100),

            Textarea::make('deskripsi')
                ->label('Deskripsi')
                ->maxLength(255)
                ->columnSpanFull(),

            TextInput::make('bobot')
                ->label('Bobot (%)')
                ->numeric()
                ->required()
                ->minValue(0.01)
                ->maxValue(100),

            TextInput::make('skor_min')
                ->label('Skor Minimum')
                ->numeric()
                ->required()
                ->minValue(0)
                ->default(1),

            TextInput::make('skor_maks')
                ->label('Skor Maksimum')
                ->numeric()
                ->required()
                ->gt('skor_min')
                ->default(5),

            TextInput::make('urutan')
                ->label('Urutan Kriteria')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->required()
                ->default(0),
        ]);
    }
}
