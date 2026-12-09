<?php

namespace App\Filament\Resources\InteraksiKaryas\Schemas;

use App\Models\Karya;
use App\Models\PengunjungFestival;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rules\Unique;

class InteraksiKaryaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('pengunjung_festival_id')
                    ->label('Pendaftaran Pengunjung')
                    ->options(fn (): array => PengunjungFestival::query()
                        ->with('pengunjung')
                        ->orderByDesc('id')
                        ->get()
                        ->mapWithKeys(fn (PengunjungFestival $item) => [
                            $item->id => $item->kode_tiket . ' - ' . ($item->pengunjung?->nama_lengkap ?? 'Pengunjung'),
                        ])
                        ->all())
                    ->searchable()
                    ->live()
                    ->required(),

                Select::make('karya_id')
                    ->label('Karya')
                    ->options(fn (): array => Karya::query()
                        ->where('status', 'lolos')
                        ->orderBy('judul')
                        ->pluck('judul', 'id')
                        ->all())
                    ->searchable()
                    ->live()
                    ->required(),

                Select::make('jenis')
                    ->label('Jenis Interaksi')
                    ->options([
                        'suka'   => 'Suka',
                        'vote'   => 'Voting',
                        'simpan' => 'Simpan',
                        'ulasan' => 'Ulasan',
                    ])
                    ->required()
                    ->unique(
                        table: 'interaksi_karya',
                        column: 'jenis',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                            ->where('pengunjung_festival_id', $get('pengunjung_festival_id'))
                            ->where('karya_id', $get('karya_id')),
                    )
                    ->validationMessages([
                        'unique' => 'Interaksi jenis ini sudah tercatat untuk pengunjung dan karya tersebut.',
                    ]),

                TextInput::make('rating')
                    ->label('Rating (1-5)')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(5)
                    ->nullable(),

                Textarea::make('komentar')
                    ->label('Komentar / Ulasan')
                    ->maxLength(500)
                    ->rows(4)
                    ->nullable()
                    ->columnSpanFull(),

                Select::make('status_moderasi')
                    ->label('Status Moderasi')
                    ->options([
                        'menunggu'      => 'Menunggu',
                        'tampil'        => 'Tampil',
                        'disembunyikan' => 'Disembunyikan',
                    ])
                    ->default('menunggu')
                    ->required(),
            ]);
    }
}
