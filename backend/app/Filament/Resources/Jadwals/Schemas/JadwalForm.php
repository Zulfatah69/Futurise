<?php

namespace App\Filament\Resources\Jadwals\Schemas;

use App\Models\Karya;
use App\Models\Lokasi;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class JadwalForm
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
                    ->required(),

                Select::make('karya_id')
                    ->label('Karya Terkait (Opsional)')
                    ->options(function (Get $get): array {
                        $festivalId = $get('festival_id');
                        if (! $festivalId) {
                            return [];
                        }

                        return Karya::query()
                            ->where('festival_id', $festivalId)
                            ->where('status', 'lolos')
                            ->orderBy('judul')
                            ->pluck('judul', 'id')
                            ->all();
                    })
                    ->searchable()
                    ->nullable(),

                Select::make('jenis')
                    ->label('Jenis Kegiatan')
                    ->options([
                        'presentasi' => 'Presentasi',
                        'pameran'    => 'Pameran',
                        'demo'       => 'Demo',
                        'penjurian'  => 'Penjurian',
                        'workshop'   => 'Workshop',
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
                    ->after('waktu_mulai')
                    ->required(),

                TextInput::make('urutan_tampil')
                    ->label('Urutan Tampil')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required(),

                Select::make('status')
                    ->label('Status')
                    ->options([
                        'terjadwal'   => 'Terjadwal',
                        'berlangsung' => 'Berlangsung',
                        'selesai'     => 'Selesai',
                        'ditunda'     => 'Ditunda',
                        'dibatalkan'  => 'Dibatalkan',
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
