<?php

namespace App\Filament\Resources\PublikasiKaryas\Schemas;

use App\Models\Karya;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PublikasiKaryaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('karya_id')
                    ->label('Karya Sumber (Lolos Kurasi)')
                    ->relationship(
                        'karya',
                        'judul',
                        modifyQueryUsing: fn ($query) => $query->where('status', 'lolos')
                    )
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('kanal')
                    ->label('Kanal Publikasi')
                    ->options([
                        'website'       => 'Website',
                        'galeri_online' => 'Galeri Online',
                        'media_sosial'  => 'Media Sosial',
                        'katalog_cetak' => 'Katalog Cetak',
                        'layar_venue'   => 'Layar Venue',
                    ])
                    ->default('website')
                    ->required(),

                TextInput::make('judul_publik')
                    ->label('Judul Publikasi')
                    ->required()
                    ->maxLength(200),

                TextInput::make('slug')
                    ->label('Slug URL')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(200),

                Textarea::make('ringkasan_publik')
                    ->label('Ringkasan / Sinopsis Karya')
                    ->rows(3)
                    ->maxLength(500),

                Select::make('status')
                    ->label('Status Publikasi')
                    ->options([
                        'draft'                => 'Draft',
                        'menunggu_persetujuan' => 'Menunggu Persetujuan',
                        'terjadwal'            => 'Terjadwal',
                        'terbit'               => 'Terbit',
                        'ditarik'              => 'Ditarik',
                    ])
                    ->default('draft')
                    ->required()
                    ->rules([
                        fn (Get $get): \Closure => function (string $attribute, mixed $value, \Closure $fail) use ($get): void {
                            if (! in_array($value, ['terjadwal', 'terbit'], true)) {
                                return;
                            }

                            $karyaId = $get('karya_id');
                            if (! $karyaId || Karya::whereKey($karyaId)->value('status') !== 'lolos') {
                                $fail('Publikasi hanya dapat dijadwalkan atau diterbitkan untuk karya yang berstatus Lolos Kurasi.');
                            }
                        },
                    ]),

                Toggle::make('is_unggulan')
                    ->label('Karya Unggulan (Featured)')
                    ->default(false),

                TextInput::make('urutan_tampil')
                    ->label('Urutan Tampil')
                    ->numeric()
                    ->default(0),

                Toggle::make('izin_peserta')
                    ->label('Izin Hak Cipta & Publikasi dari Peserta')
                    ->default(false),

                DateTimePicker::make('tanggal_terbit')
                    ->label('Jadwal Tayang'),

                DateTimePicker::make('tanggal_berakhir')
                    ->label('Batas Akhir Tayang'),

                TextInput::make('meta_title')
                    ->label('SEO Meta Title')
                    ->maxLength(70),

                TextInput::make('meta_description')
                    ->label('SEO Meta Description')
                    ->maxLength(160),

                TextInput::make('alasan_penarikan')
                    ->label('Alasan Penarikan (jika ditarik)')
                    ->maxLength(255),
            ]);
    }
}
