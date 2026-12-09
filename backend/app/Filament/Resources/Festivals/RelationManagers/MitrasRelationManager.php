<?php

namespace App\Filament\Resources\Festivals\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MitrasRelationManager extends RelationManager
{
    protected static string $relationship = 'mitras';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('peran')
                ->label('Peran Mitra')
                ->options([
                    'mitra_media' => 'Mitra Media',
                    'mitra_komunitas' => 'Mitra Komunitas',
                    'mitra_akademik' => 'Mitra Akademik',
                    'mitra_teknologi' => 'Mitra Teknologi',
                    'mitra_pemerintah' => 'Mitra Pemerintah',
                    'mitra_lokasi' => 'Mitra Lokasi',
                    'mitra_lainnya' => 'Mitra Lainnya',
                ])
                ->required(),

            TextInput::make('bentuk_kontribusi')
                ->label('Bentuk Kontribusi')
                ->maxLength(255),

            Select::make('status')
                ->label('Status Kerja Sama')
                ->options([
                    'diundang' => 'Diundang',
                    'dikonfirmasi' => 'Dikonfirmasi',
                    'aktif' => 'Aktif',
                    'selesai' => 'Selesai',
                    'mundur' => 'Mundur',
                ])
                ->default('diundang')
                ->required(),

            Toggle::make('tampil_publik')
                ->label('Tampilkan ke Publik')
                ->default(true),

            TextInput::make('urutan')
                ->label('Urutan Tampilan')
                ->numeric()
                ->default(0)
                ->required(),

            DatePicker::make('tanggal_mulai')
                ->label('Tanggal Mulai'),

            DatePicker::make('tanggal_selesai')
                ->label('Tanggal Selesai'),

            TextInput::make('nomor_perjanjian')
                ->label('Nomor Perjanjian')
                ->maxLength(100),

            FileUpload::make('dokumen_perjanjian')
                ->label('Dokumen Perjanjian (Privat)')
                ->disk('local')
                ->directory('perjanjian-mitra')
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize(5120),

            TextInput::make('catatan')
                ->label('Catatan')
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama Mitra')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('pivot.peran')
                    ->label('Peran')
                    ->badge(),

                TextColumn::make('pivot.bentuk_kontribusi')
                    ->label('Kontribusi'),

                TextColumn::make('pivot.status')
                    ->label('Status')
                    ->badge(),

                IconColumn::make('pivot.tampil_publik')
                    ->label('Tampil Publik')
                    ->boolean(),

                TextColumn::make('pivot.urutan')
                    ->label('Urutan')
                    ->sortable(),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label('Tambahkan Mitra')
                    ->preloadRecordSelect()
                    ->form(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        ...$this->form(Schema::make())->getComponents(),
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah Kerja Sama'),

                DetachAction::make()
                    ->label('Lepaskan Mitra'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
