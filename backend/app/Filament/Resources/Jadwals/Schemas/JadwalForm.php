<?php

namespace App\Filament\Resources\Jadwals\Schemas;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Textarea;
use Illuminate\Support\Facades\DB;

class JadwalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('festival_id')
                    ->label('Festival')
                    ->options(fn () => DB::table('festival')
                        ->pluck('nama', 'id'))
                    ->searchable()
                    ->required(),

                Select::make('lokasi_id')
                    ->label('Lokasi')
                    ->options(fn () => DB::table('lokasi')
                        ->pluck('nama', 'id'))
                    ->searchable()
                    ->required(),

                Select::make('jenis')
                    ->label('Jenis Kegiatan')
                    ->options([
                        'presentasi' => 'Presentasi',
                        'pameran' => 'Pameran',
                        'demo' => 'Demo',
                        'penjurian' => 'Penjurian',
                        'workshop' => 'Workshop',
                        'acara_umum' => 'Acara Umum',
                    ])
                    ->required()
                    ->default('presentasi'),

                TextInput::make('judul_sesi')
                    ->label('Judul Sesi')
                    ->maxLength(200),

                DatePicker::make('tanggal')
                    ->label('Tanggal')
                    ->required(),

                TimePicker::make('waktu_mulai')
                    ->label('Waktu Mulai')
                    ->seconds(false)
                    ->required(),

                TimePicker::make('waktu_selesai')
                    ->label('Waktu Selesai')
                    ->seconds(false)
                    ->required(),

                TextInput::make('urutan_tampil')
                    ->label('Urutan Tampil')
                    ->numeric()
                    ->default(0)
                    ->required(),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'terjadwal' => 'Terjadwal',
                        'berlangsung' => 'Berlangsung',
                        'selesai' => 'Selesai',
                        'ditunda' => 'Ditunda',
                        'dibatalkan' => 'Dibatalkan',
                    ])
                    ->default('terjadwal')
                    ->required(),

                Toggle::make('is_tampil_publik')
                    ->label('Tampilkan ke Publik')
                    ->default(true),

                Textarea::make('catatan')
                    ->label('Catatan')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]);
    }
}
