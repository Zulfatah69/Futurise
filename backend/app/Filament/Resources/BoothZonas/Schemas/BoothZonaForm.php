<?php

namespace App\Filament\Resources\BoothZonas\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class BoothZonaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('festival_id')
                    ->label('Festival')
                    ->relationship('festival', 'nama')
                    ->searchable()
                    ->preload()
                    ->live()
                    ->required(),

                TextInput::make('nama')
                    ->label('Nama Zona')
                    ->required()
                    ->maxLength(100)
                    ->unique(
                        table: 'booth_zona',
                        column: 'nama',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('festival_id', $get('festival_id')),
                    )
                    ->validationMessages([
                        'unique' => 'Nama zona sudah digunakan pada festival tersebut.',
                    ]),

                Textarea::make('deskripsi')
                    ->label('Deskripsi Zona')
                    ->maxLength(255)
                    ->rows(3),

                TextInput::make('lantai')
                    ->label('Lantai')
                    ->maxLength(20),

                FileUpload::make('denah_file')
                    ->label('File Denah Zona')
                    ->disk('public')
                    ->directory('denah-booth')
                    ->acceptedFileTypes([
                        'image/jpeg',
                        'image/png',
                        'image/webp',
                        'application/pdf',
                    ])
                    ->maxSize(5120),

                TextInput::make('urutan')
                    ->label('Urutan Zona')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required(),
            ]);
    }
}
