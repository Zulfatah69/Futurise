<?php

namespace App\Filament\Resources\BoothZonas;

use App\Filament\Resources\BoothZonas\Pages\CreateBoothZona;
use App\Filament\Resources\BoothZonas\Pages\EditBoothZona;
use App\Filament\Resources\BoothZonas\Pages\ListBoothZonas;
use App\Filament\Resources\BoothZonas\Schemas\BoothZonaForm;
use App\Filament\Resources\BoothZonas\Tables\BoothZonasTable;
use App\Models\BoothZona;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BoothZonaResource extends Resource
{
    protected static ?string $model = BoothZona::class;

    protected static ?string $navigationLabel = 'Zona Booth';

    protected static ?string $modelLabel = 'Zona Booth';

    protected static ?string $pluralModelLabel = 'Zona Booth';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return BoothZonaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BoothZonasTable::configure($table);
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
            'index' => ListBoothZonas::route('/'),
            'create' => CreateBoothZona::route('/create'),
            'edit' => EditBoothZona::route('/{record}/edit'),
        ];
    }
}
