<?php

namespace App\Filament\Resources\Juris;

use App\Filament\Resources\Juris\Pages\CreateJuri;
use App\Filament\Resources\Juris\Pages\EditJuri;
use App\Filament\Resources\Juris\Pages\ListJuris;
use App\Filament\Resources\Juris\Schemas\JuriForm;
use App\Filament\Resources\Juris\Tables\JurisTable;
use App\Models\Juri;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class JuriResource extends Resource
{
    protected static ?string $navigationLabel = 'Dewan Juri';
    protected static ?string $modelLabel = 'Juri';
    protected static ?string $pluralModelLabel = 'Dewan Juri';
    protected static ?string $model = Juri::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $recordTitleAttribute = 'nama_lengkap';

    public static function form(Schema $schema): Schema
    {
        return JuriForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JurisTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJuris::route('/'),
            'create' => CreateJuri::route('/create'),
            'edit' => EditJuri::route('/{record}/edit'),
        ];
    }
}
