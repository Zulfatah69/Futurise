<?php

namespace App\Filament\Resources\Booths\Schemas;

use App\Models\BoothZona;
use App\Models\Festival;
use App\Models\Lokasi;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BoothForm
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

                Select::make('zona_id')
                    ->label('Zona Booth')
                    ->options(BoothZona::pluck('nama', 'id'))
                    ->searchable()
                    ->nullable(),

                Select::make('lokasi_id')
                    ->label('Lokasi')
                    ->options(Lokasi::pluck('nama', 'id'))
                    ->searchable()
                    ->nullable(),

                TextInput::make('kode')
                    ->label('Kode Booth')
                    ->required()
                    ->maxLength(20),

                Select::make('tipe')
                    ->label('Tipe Booth')
                    ->options([
                        'standar' => 'Standar',
                        'premium' => 'Premium',
                        'meja' => 'Meja',
                        'virtual' => 'Virtual',
                        'outdoor' => 'Outdoor',
                    ])
                    ->default('standar')
                    ->required(),

                TextInput::make('panjang_m')
                    ->label('Panjang (meter)')
                    ->numeric()
                    ->nullable(),

                TextInput::make('lebar_m')
                    ->label('Lebar (meter)')
                    ->numeric()
                    ->nullable(),

                TextInput::make('pos_x')
                    ->label('Posisi X')
                    ->numeric()
                    ->nullable(),

                TextInput::make('pos_y')
                    ->label('Posisi Y')
                    ->numeric()
                    ->nullable(),

                TextInput::make('listrik_watt')
                    ->label('Daya Listrik (Watt)')
                    ->numeric()
                    ->integer()
                    ->nullable(),

                Toggle::make('ada_internet')
                    ->label('Tersedia Internet')
                    ->default(false),

                TextInput::make('fasilitas')
                    ->label('Fasilitas')
                    ->maxLength(255)
                    ->nullable(),

                TextInput::make('url_virtual')
                    ->label('URL Booth Virtual')
                    ->url()
                    ->maxLength(255)
                    ->nullable(),

                Select::make('status')
                    ->label('Status Booth')
                    ->options([
                        'tersedia' => 'Tersedia',
                        'dipesan' => 'Dipesan',
                        'terisi' => 'Terisi',
                        'tidak_tersedia' => 'Tidak Tersedia',
                    ])
                    ->default('tersedia')
                    ->required(),

                Textarea::make('catatan')
                    ->label('Catatan')
                    ->maxLength(255)
                    ->rows(3)
                    ->nullable(),
            ]);
    }
}
