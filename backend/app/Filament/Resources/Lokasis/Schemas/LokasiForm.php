<?php

namespace App\Filament\Resources\Lokasis\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class LokasiForm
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
                    ->required(),

                TextInput::make('nama')
                    ->label('Nama Lokasi')
                    ->required()
                    ->maxLength(100),

                Select::make('tipe')
                    ->label('Tipe Lokasi')
                    ->options([
                        'panggung' => 'Panggung',
                        'booth'    => 'Booth',
                        'ruang'    => 'Ruang',
                        'virtual'  => 'Virtual',
                    ])
                    ->default('booth')
                    ->required(),

                TextInput::make('gedung_area')
                    ->label('Gedung / Area')
                    ->maxLength(100),

                TextInput::make('kapasitas')
                    ->label('Kapasitas')
                    ->numeric()
                    ->integer()
                    ->minValue(0),

                TextInput::make('url_virtual')
                    ->label('URL Virtual')
                    ->url()
                    ->maxLength(255),

                Textarea::make('keterangan')
                    ->label('Keterangan')
                    ->rows(3)
                    ->maxLength(255)
                    ->columnSpanFull(),

                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
