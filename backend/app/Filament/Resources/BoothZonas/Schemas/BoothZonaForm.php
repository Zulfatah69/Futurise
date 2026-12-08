<?php

namespace App\Filament\Resources\BoothZonas\Schemas;

use App\Models\Festival;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class BoothZonaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('festival_id')
                    ->label('Festival')
                    ->options(Festival::pluck('nama', 'id'))
                    ->searchable()
                    ->required(),

                TextInput::make('nama')
                    ->label('Nama Zona')
                    ->required()
                    ->maxLength(100),

                Textarea::make('deskripsi')
                    ->label('Deskripsi Zona')
                    ->rows(3),

                TextInput::make('lantai')
                    ->label('Lantai')
                    ->numeric()
                    ->integer(),

                FileUpload::make('denah_file')
                    ->label('File Denah Zona')
                    ->disk('public')
                    ->directory('denah-booth')
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'application/pdf',
                    ])
                    ->maxSize(5120),

                TextInput::make('urutan')
                    ->label('Urutan Zona')
                    ->numeric()
                    ->integer()
                    ->default(0)
                    ->required(),
            ]);
    }
}
