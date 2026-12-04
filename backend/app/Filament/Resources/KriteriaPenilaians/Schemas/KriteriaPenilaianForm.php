<?php

namespace App\Filament\Resources\KriteriaPenilaians\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class KriteriaPenilaianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('festival_id')
                ->label('Festival')
                ->options(fn () => DB::table('festival')
                    ->pluck('nama', 'id'))
                ->searchable()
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
                ->minValue(0)
                ->maxValue(100),

            TextInput::make('skor_min')
                ->label('Skor Minimum')
                ->numeric()
                ->required()
                ->default(0),

            TextInput::make('skor_maks')
                ->label('Skor Maksimum')
                ->numeric()
                ->required()
                ->default(100),

            TextInput::make('urutan')
                ->label('Urutan Kriteria')
                ->numeric()
                ->required()
                ->default(0),
        ]);
    }
}
