<?php

namespace App\Filament\Resources\Booths\Schemas;

use App\Models\BoothZona;
use App\Models\Lokasi;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class BoothForm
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

                Select::make('zona_id')
                    ->label('Zona Booth')
                    ->options(function (Get $get): array {
                        $festivalId = $get('festival_id');
                        if (! $festivalId) {
                            return [];
                        }

                        return BoothZona::query()
                            ->where('festival_id', $festivalId)
                            ->orderBy('urutan')
                            ->pluck('nama', 'id')
                            ->all();
                    })
                    ->searchable()
                    ->nullable(),

                Select::make('lokasi_id')
                    ->label('Lokasi')
                    ->options(function (Get $get): array {
                        $festivalId = $get('festival_id');
                        if (! $festivalId) {
                            return [];
                        }

                        return Lokasi::query()
                            ->where('festival_id', $festivalId)
                            ->where('aktif', true)
                            ->orderBy('nama')
                            ->pluck('nama', 'id')
                            ->all();
                    })
                    ->searchable()
                    ->nullable(),

                TextInput::make('kode')
                    ->label('Kode Booth')
                    ->required()
                    ->maxLength(20)
                    ->unique(
                        table: 'booth',
                        column: 'kode',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('festival_id', $get('festival_id')),
                    )
                    ->validationMessages([
                        'unique' => 'Kode booth sudah terdaftar pada festival tersebut.',
                    ]),

                Select::make('tipe')
                    ->label('Tipe Booth')
                    ->options([
                        'standar' => 'Standar',
                        'premium' => 'Premium',
                        'meja'    => 'Meja',
                        'virtual' => 'Virtual',
                        'outdoor' => 'Outdoor',
                    ])
                    ->default('standar')
                    ->required(),

                TextInput::make('panjang_m')
                    ->label('Panjang (meter)')
                    ->numeric()
                    ->minValue(0)
                    ->nullable(),

                TextInput::make('lebar_m')
                    ->label('Lebar (meter)')
                    ->numeric()
                    ->minValue(0)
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
                    ->minValue(0)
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
                        'tersedia'       => 'Tersedia',
                        'dipesan'        => 'Dipesan',
                        'terisi'         => 'Terisi',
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
