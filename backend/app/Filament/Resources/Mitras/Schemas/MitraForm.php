<?php

namespace App\Filament\Resources\Mitras\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Forms\Components\KeyValue;
class MitraForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nama')
                    ->label('Nama Mitra')
                    ->required()
                    ->maxLength(255),

                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),

                Select::make('jenis')
                    ->label('Jenis Mitra')
                    ->options([
                            'media' => 'Media',
                            'komunitas' => 'Komunitas',
                            'kampus' => 'Kampus',
                            'pemerintah' => 'Pemerintah',
                            'teknologi' => 'Teknologi',
                            'industri' => 'Industri',
                            'lembaga_nirlaba' => 'Lembaga Nirlaba',
                            'lainnya' => 'Lainnya',
                    ])
                        ->default('lainnya')
                        ->required()
                        ->searchable(),

                Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->rows(4)
                    ->columnSpanFull(),

                FileUpload::make('logo')
                    ->label('Logo Mitra')
                    ->image()
                    ->disk('public')
                    ->directory('mitras')
                    ->maxSize(2048),

                TextInput::make('website_url')
                    ->label('Website')
                    ->url()
                    ->maxLength(255),

               KeyValue::make('media_sosial')
                    ->label('Media Sosial')
                    ->keyLabel('Platform')
                    ->valueLabel('Username atau URL')
                    ->addActionLabel('Tambah Media Sosial')
                    ->columnSpanFull(),

                Textarea::make('alamat')
                    ->label('Alamat')
                    ->rows(3),

                TextInput::make('kota')
                    ->label('Kota')
                    ->maxLength(100),

                TextInput::make('provinsi')
                    ->label('Provinsi')
                    ->maxLength(100),

                Toggle::make('aktif')
                    ->label('Mitra Aktif')
                    ->default(true),
            ]);
    }
}
