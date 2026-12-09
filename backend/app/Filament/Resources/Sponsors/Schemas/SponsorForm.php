<?php

namespace App\Filament\Resources\Sponsors\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SponsorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Nama Sponsor')
                ->required()
                ->maxLength(100),

            FileUpload::make('logo')
                ->label('Logo Sponsor')
                ->image()
                ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml'])
                ->disk('public')
                ->directory('sponsors')
                ->maxSize(2048),

            TextInput::make('website_url')
                ->label('Website Sponsor')
                ->url()
                ->maxLength(255),

            Select::make('tingkat')
                ->label('Tingkat Sponsor')
                ->options([
                    'platinum' => 'Platinum',
                    'gold' => 'Gold',
                    'silver' => 'Silver',
                    'bronze' => 'Bronze',
                    'mitra_media' => 'Mitra Media',
                    'pendukung' => 'Pendukung',
                ])
                ->searchable(),

            TextInput::make('urutan')
                ->label('Urutan Tampilan')
                ->numeric()
                ->default(0),

            Toggle::make('aktif')
                ->label('Sponsor Aktif')
                ->default(true),
        ]);
    }
}
