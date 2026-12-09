<?php

namespace App\Filament\Resources\KaryaMitras\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class KaryaMitraForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('karya_id')
                ->label('Karya (Lolos Kurasi)')
                ->relationship(
                    name: 'karya',
                    titleAttribute: 'judul',
                    modifyQueryUsing: fn (Builder $query) => $query->where('status', 'lolos'),
                )
                ->searchable()
                ->preload()
                ->live()
                ->required(),

            Select::make('mitra_id')
                ->label('Mitra Industri / Organisasi')
                ->relationship(
                    name: 'mitra',
                    titleAttribute: 'nama',
                    modifyQueryUsing: fn (Builder $query) => $query->where('aktif', true),
                )
                ->searchable()
                ->preload()
                ->live()
                ->required(),

            Select::make('peran')
                ->label('Peran Kolaborasi')
                ->options([
                    'pembimbing'         => 'Pembimbing',
                    'penyedia_teknologi' => 'Penyedia Teknologi',
                    'penyedia_data'      => 'Penyedia Data',
                    'pendanaan'          => 'Pendanaan',
                    'produksi'           => 'Produksi',
                    'uji_coba'           => 'Uji Coba / Pilot',
                    'distribusi'         => 'Distribusi',
                    'mentor_bisnis'      => 'Mentor Bisnis',
                    'lainnya'            => 'Lainnya',
                ])
                ->required()
                ->unique(
                    table: 'karya_mitra',
                    column: 'peran',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                        ->where('karya_id', $get('karya_id'))
                        ->where('mitra_id', $get('mitra_id')),
                )
                ->validationMessages([
                    'unique' => 'Kolaborasi dengan kombinasi karya, mitra, dan peran tersebut sudah ada.',
                ]),

            Select::make('status')
                ->label('Status Kolaborasi')
                ->options([
                    'diusulkan'  => 'Diusulkan',
                    'disetujui'  => 'Disetujui',
                    'aktif'      => 'Aktif',
                    'selesai'    => 'Selesai',
                    'ditolak'    => 'Ditolak',
                    'dibatalkan' => 'Dibatalkan',
                ])
                ->default('diusulkan')
                ->required(),

            Textarea::make('ringkasan')
                ->label('Ringkasan Kolaborasi')
                ->maxLength(500)
                ->rows(3)
                ->columnSpanFull(),

            DatePicker::make('tanggal_mulai')
                ->label('Tanggal Mulai'),

            DatePicker::make('tanggal_selesai')
                ->label('Tanggal Selesai')
                ->afterOrEqual('tanggal_mulai'),

            Select::make('kepemilikan_hki')
                ->label('Kepemilikan HKI')
                ->options([
                    'peserta'          => 'Peserta',
                    'mitra'            => 'Mitra',
                    'bersama'          => 'Bersama',
                    'belum_ditentukan' => 'Belum Ditentukan',
                ])
                ->default('belum_ditentukan')
                ->required(),

            TextInput::make('urutan')
                ->label('Urutan Tampil')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required(),

            Toggle::make('persetujuan_mitra')
                ->label('Disetujui Mitra')
                ->default(false),

            Toggle::make('persetujuan_peserta')
                ->label('Disetujui Peserta')
                ->default(false),

            Toggle::make('tampil_publik')
                ->label('Tampilkan ke Publik')
                ->default(true),

            TextInput::make('nomor_perjanjian')
                ->label('Nomor Perjanjian / MoU (Internal)')
                ->maxLength(100),

            FileUpload::make('dokumen_perjanjian')
                ->label('Dokumen Perjanjian / MoU (Privat)')
                ->disk('local')
                ->directory('perjanjian-kolaborasi')
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize(5120)
                ->columnSpanFull(),
        ]);
    }
}
