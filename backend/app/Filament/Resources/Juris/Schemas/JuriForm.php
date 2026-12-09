<?php

namespace App\Filament\Resources\Juris\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class JuriForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(100),

                TextInput::make('email')
                    ->label('Alamat Email')
                    ->email()
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),

                TextInput::make('institusi')
                    ->label('Institusi')
                    ->maxLength(150),

                TextInput::make('bidang_keahlian')
                    ->label('Bidang Keahlian')
                    ->maxLength(100),

                Toggle::make('aktif')
                    ->label('Aktif')
                    ->default(true)
                    ->required(),
            ]);
    }
}
