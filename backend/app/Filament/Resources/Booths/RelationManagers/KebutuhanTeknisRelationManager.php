<?php

namespace App\Filament\Resources\Booths\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KebutuhanTeknisRelationManager extends RelationManager
{
    protected static string $relationship = 'kebutuhanTeknis';

    protected static ?string $title = 'Kebutuhan Teknis Booth';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('perangkat')
                ->label('Perangkat / Kebutuhan')
                ->required()
                ->maxLength(150),

            TextInput::make('jumlah')
                ->label('Jumlah Unit')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->default(1)
                ->required(),

            TextInput::make('daya_watt')
                ->label('Estimasi Daya (Watt)')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required(),

            Toggle::make('butuh_internet')
                ->label('Butuh Koneksi Internet')
                ->default(false),

            TextInput::make('area_demo')
                ->label('Area Demo')
                ->maxLength(150),

            TextInput::make('kebutuhan_khusus')
                ->label('Kebutuhan Khusus')
                ->maxLength(255)
                ->columnSpanFull(),

            Select::make('status')
                ->label('Status Kesiapan')
                ->options([
                    'diajukan'  => 'Diajukan',
                    'disetujui' => 'Disetujui',
                    'tersedia'  => 'Tersedia',
                    'ditolak'   => 'Ditolak',
                ])
                ->default('diajukan')
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('perangkat')
            ->columns([
                TextColumn::make('perangkat')
                    ->label('Perangkat')
                    ->searchable(),

                TextColumn::make('jumlah')
                    ->label('Jumlah'),

                TextColumn::make('daya_watt')
                    ->label('Daya')
                    ->suffix(' Watt'),

                IconColumn::make('butuh_internet')
                    ->label('Internet')
                    ->boolean(),

                TextColumn::make('area_demo')
                    ->label('Area Demo')
                    ->placeholder('-'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Kebutuhan Teknis'),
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
