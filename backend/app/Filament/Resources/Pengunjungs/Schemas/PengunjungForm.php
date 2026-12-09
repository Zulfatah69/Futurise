<?php

namespace App\Filament\Resources\Pengunjungs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PengunjungForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama_lengkap')
                ->label('Nama Lengkap')
                ->required()
                ->maxLength(100),

            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(100)
                ->unique(ignoreRecord: true),

            TextInput::make('no_telepon')
                ->label('Nomor Telepon')
                ->tel()
                ->maxLength(20),

            Select::make('jenis_kelamin')
                ->label('Jenis Kelamin')
                ->options([
                    'laki_laki' => 'Laki-laki',
                    'perempuan' => 'Perempuan',
                    'tidak_menyebutkan' => 'Tidak Menyebutkan',
                ])
                ->default('tidak_menyebutkan')
                ->required(),

            TextInput::make('tahun_lahir')
                ->label('Tahun Lahir')
                ->numeric()
                ->integer()
                ->minValue(1901)
                ->maxValue((int) date('Y')),

            TextInput::make('kota')
                ->label('Kota')
                ->maxLength(100),

            TextInput::make('provinsi')
                ->label('Provinsi')
                ->maxLength(100),

            Select::make('jenis')
                ->label('Jenis Pengunjung')
                ->options([
                    'umum' => 'Umum',
                    'pelajar' => 'Pelajar',
                    'mahasiswa' => 'Mahasiswa',
                    'profesional' => 'Profesional',
                    'investor' => 'Investor',
                    'media' => 'Media',
                    'pemerintah' => 'Pemerintah',
                    'lainnya' => 'Lainnya',
                ])
                ->default('umum')
                ->required(),

            TextInput::make('institusi')
                ->label('Institusi')
                ->maxLength(150),

            Textarea::make('minat')
                ->label('Minat Pengunjung')
                ->maxLength(255)
                ->columnSpanFull(),

            Toggle::make('setuju_syarat')
                ->label('Menyetujui Syarat dan Ketentuan')
                ->default(false),

            Toggle::make('setuju_promosi')
                ->label('Bersedia Menerima Informasi Promosi')
                ->default(false),
        ]);
    }
}
