<?php

namespace App\Filament\Resources\InteraksiKaryas\Schemas;

use App\Models\PengunjungFestival;
use App\Models\Karya;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class InteraksiKaryaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('pengunjung_festival_id')
                    ->label('Pendaftaran Pengunjung')
                    ->options(
                        PengunjungFestival::with('pengunjung')
                            ->get()
                            ->mapWithKeys(fn ($item) => [
                                $item->id => $item->kode_tiket . ' - ' .
                                    ($item->pengunjung?->nama_lengkap ?? 'Pengunjung'),
                            ])
                    )
                    ->searchable()
                    ->required(),

                Select::make('karya_id')
                    ->label('Karya')
                    ->options(Karya::pluck('judul', 'id'))
                    ->searchable()
                    ->required(),

                Select::make('jenis')
                    ->label('Jenis Interaksi')
                    ->options([
                        'suka' => 'Suka',
                        'vote' => 'Voting',
                        'simpan' => 'Simpan',
                        'ulasan' => 'Ulasan',
                    ])
                    ->required(),

                TextInput::make('rating')
                    ->label('Rating')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(5)
                    ->nullable(),

                Textarea::make('komentar')
                    ->label('Komentar / Ulasan')
                    ->maxLength(500)
                    ->rows(4)
                    ->nullable(),

                Select::make('status_moderasi')
                    ->label('Status Moderasi')
                    ->options([
                        'menunggu' => 'Menunggu',
                        'tampil' => 'Tampil',
                        'disembunyikan' => 'Disembunyikan',
                    ])
                    ->default('menunggu')
                    ->required(),
            ]);
    }
}
