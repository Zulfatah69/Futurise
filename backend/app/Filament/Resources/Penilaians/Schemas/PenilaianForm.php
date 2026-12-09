<?php

namespace App\Filament\Resources\Penilaians\Schemas;

use App\Models\Karya;
use App\Models\KriteriaPenilaian;
use Closure;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class PenilaianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('karya_id')
                ->label('Karya yang Dinilai')
                ->relationship(
                    name: 'karya',
                    titleAttribute: 'judul',
                    modifyQueryUsing: fn (Builder $query) => $query->where('status', 'lolos'),
                )
                ->searchable()
                ->preload()
                ->live()
                ->required(),

            Select::make('juri_id')
                ->label('Juri')
                ->relationship(
                    name: 'juri',
                    titleAttribute: 'nama_lengkap',
                    modifyQueryUsing: fn (Builder $query) => $query->where('aktif', true),
                )
                ->searchable()
                ->preload()
                ->live()
                ->required(),

            Select::make('tahap')
                ->label('Tahap Penilaian')
                ->options([
                    'seleksi' => 'Seleksi',
                    'final'   => 'Final',
                ])
                ->default('seleksi')
                ->required()
                ->unique(
                    table: 'penilaian',
                    column: 'tahap',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, Get $get) => $rule
                        ->where('karya_id', $get('karya_id'))
                        ->where('juri_id', $get('juri_id')),
                )
                ->validationMessages([
                    'unique' => 'Juri ini sudah menilai karya tersebut pada tahap yang sama.',
                ]),

            Repeater::make('detail')
                ->label('Rincian Skor Kriteria')
                ->relationship('detail')
                ->schema([
                    Select::make('kriteria_id')
                        ->label('Kriteria Penilaian')
                        ->options(function (Get $get): array {
                            $karyaId = $get('../../karya_id');

                            if (! $karyaId) {
                                return [];
                            }

                            $karya = Karya::find($karyaId);

                            if (! $karya) {
                                return [];
                            }

                            return KriteriaPenilaian::query()
                                ->where('festival_id', $karya->festival_id)
                                ->orderBy('urutan')
                                ->pluck('nama', 'id')
                                ->all();
                        })
                        ->searchable()
                        ->distinct()
                        ->required(),

                    TextInput::make('skor')
                        ->label('Skor')
                        ->numeric()
                        ->required()
                        ->rules([
                            function (Get $get): Closure {
                                return function (string $attribute, $value, Closure $fail) use ($get): void {
                                    $kriteria = KriteriaPenilaian::find($get('kriteria_id'));

                                    if (! $kriteria) {
                                        $fail('Pilih kriteria penilaian yang valid.');
                                        return;
                                    }

                                    if ((float) $value < (float) $kriteria->skor_min || (float) $value > (float) $kriteria->skor_maks) {
                                        $fail("Skor harus antara {$kriteria->skor_min} dan {$kriteria->skor_maks}.");
                                    }
                                };
                            },
                        ]),

                    TextInput::make('komentar')
                        ->label('Komentar')
                        ->maxLength(500)
                        ->columnSpanFull(),
                ])
                ->columns(2)
                ->minItems(1)
                ->defaultItems(1)
                ->addActionLabel('Tambah Kriteria')
                ->columnSpanFull(),

            TextInput::make('total_skor')
                ->label('Total Skor')
                ->disabled()
                ->dehydrated(false)
                ->helperText('Dihitung otomatis berdasarkan bobot kriteria.'),

            Textarea::make('catatan')
                ->label('Catatan Umum')
                ->maxLength(500)
                ->columnSpanFull(),

            Select::make('status')
                ->label('Status Penilaian')
                ->options([
                    'draft' => 'Draft',
                    'final' => 'Final',
                ])
                ->default('draft')
                ->required(),

            DateTimePicker::make('dinilai_pada')
                ->label('Waktu Penilaian')
                ->disabled()
                ->dehydrated(false),
        ]);
    }
}
