<?php

namespace App\Filament\Resources\Mitras\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KontaksRelationManager extends RelationManager
{
    protected static string $relationship = 'kontaks';

    protected static ?string $title = 'Kontak PIC Mitra';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Nama Kontak')
                ->required()
                ->maxLength(100),

            TextInput::make('jabatan')
                ->label('Jabatan')
                ->maxLength(100),

            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(100),

            TextInput::make('no_telepon')
                ->label('Nomor Telepon')
                ->tel()
                ->maxLength(20),

            Toggle::make('is_utama')
                ->label('Kontak Utama')
                ->default(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama')
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('jabatan')
                    ->label('Jabatan')
                    ->placeholder('-'),

                TextColumn::make('email')
                    ->label('Email')
                    ->placeholder('-'),

                TextColumn::make('no_telepon')
                    ->label('Telepon')
                    ->placeholder('-'),

                IconColumn::make('is_utama')
                    ->label('Utama')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Kontak'),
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
