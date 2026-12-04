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
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                TextInput::make('institusi'),
                TextInput::make('bidang_keahlian'),
                Toggle::make('aktif')
                    ->required(),
            ]);
    }
}
