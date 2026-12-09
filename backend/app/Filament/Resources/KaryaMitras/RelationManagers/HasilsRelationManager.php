<?php

namespace App\Filament\Resources\KaryaMitras\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HasilsRelationManager extends RelationManager
{
    protected static string $relationship = 'hasils';

    protected static ?string $title = 'Hasil & Luaran Kolaborasi (H+30)';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('jenis')
                ->label('Jenis Hasil / Luaran')
                ->options([
                    'prototipe'        => 'Prototipe',
                    'uji_coba_pilot'   => 'Uji Coba / Pilot',
                    'implementasi'     => 'Implementasi',
                    'lisensi'          => 'Lisensi',
                    'investasi'        => 'Investasi',
                    'publikasi_ilmiah' => 'Publikasi Ilmiah',
                    'paten_hki'        => 'Paten / HKI',
                    'penghargaan'      => 'Penghargaan',
                    'lainnya'          => 'Lainnya',
                ])
                ->required(),

            TextInput::make('judul')
                ->label('Judul Hasil / Luaran')
                ->required()
                ->maxLength(200),

            Textarea::make('deskripsi')
                ->label('Deskripsi')
                ->rows(3)
                ->columnSpanFull(),

            DatePicker::make('tanggal')
                ->label('Tanggal Pencapaian'),

            TextInput::make('nilai')
                ->label('Nilai / Valuasi (Rp)')
                ->numeric()
                ->minValue(0)
                ->prefix('Rp')
                ->nullable(),

            TextInput::make('url_bukti')
                ->label('URL Bukti / Tautan')
                ->url()
                ->maxLength(255),

            FileUpload::make('bukti_file')
                ->label('Berkas Bukti (Privat)')
                ->disk('local')
                ->directory('bukti-kolaborasi')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120),

            Toggle::make('tampil_publik')
                ->label('Tampilkan ke Publik')
                ->default(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('judul')
            ->columns([
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->badge(),

                TextColumn::make('judul')
                    ->label('Judul Luaran')
                    ->searchable()
                    ->limit(50),

                TextColumn::make('nilai')
                    ->label('Nilai')
                    ->money('IDR')
                    ->placeholder('-'),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->placeholder('-'),

                IconColumn::make('tampil_publik')
                    ->label('Publik')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Hasil Kolaborasi'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
