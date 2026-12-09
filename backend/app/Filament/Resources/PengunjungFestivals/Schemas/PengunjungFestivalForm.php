<?php

namespace App\Filament\Resources\PengunjungFestivals\Schemas;

use App\Models\Festival;
use App\Models\Pengunjung;
use App\Models\PengunjungFestival;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\Rules\Unique;

class PengunjungFestivalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('pengunjung_id')
                ->label('Pengunjung')
                ->options(fn () => Pengunjung::pluck('nama_lengkap', 'id'))
                ->searchable()
                ->required()
                ->unique(
                    table: 'pengunjung_festival',
                    column: 'pengunjung_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get) =>
                        $rule->where('festival_id', $get('festival_id')),
                )
                ->validationMessages([
                    'unique' => 'Pengunjung ini sudah terdaftar di festival tersebut.',
                ]),

            Select::make('festival_id')
                ->label('Festival')
                ->options(fn () => Festival::pluck('nama', 'id'))
                ->searchable()
                ->live()
                ->required(),

            TextInput::make('kode_tiket')
                ->label('Kode Tiket')
                ->default(fn () => PengunjungFestival::generateTicketCode())
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(30),

            Select::make('jenis_tiket')
                ->label('Jenis Tiket')
                ->options([
                    'gratis' => 'Gratis',
                    'reguler' => 'Reguler',
                    'vip' => 'VIP',
                    'undangan' => 'Undangan',
                    'media' => 'Media',
                ])
                ->default('gratis')
                ->required(),

            Select::make('mode_hadir')
                ->label('Mode Kehadiran')
                ->options([
                    'offline' => 'Offline',
                    'online' => 'Online',
                ])
                ->default('offline')
                ->required(),

            TextInput::make('harga')
                ->label('Harga Tiket')
                ->numeric()
                ->prefix('Rp')
                ->default(0)
                ->required(),

            Select::make('status_bayar')
                ->label('Status Pembayaran')
                ->options([
                    'gratis' => 'Gratis',
                    'menunggu' => 'Menunggu',
                    'lunas' => 'Lunas',
                    'dibatalkan' => 'Dibatalkan',
                    'refund' => 'Refund',
                ])
                ->default('gratis')
                ->required(),

            Select::make('status')
                ->label('Status Pendaftaran')
                ->options([
                    'terdaftar' => 'Terdaftar',
                    'hadir' => 'Hadir',
                    'tidak_hadir' => 'Tidak Hadir',
                    'dibatalkan' => 'Dibatalkan',
                ])
                ->default('terdaftar')
                ->required(),

            TextInput::make('sumber_info')
                ->label('Sumber Informasi')
                ->maxLength(100),

            DateTimePicker::make('terdaftar_pada')
                ->label('Tanggal Pendaftaran')
                ->default(now())
                ->required(),
        ]);
    }
}
