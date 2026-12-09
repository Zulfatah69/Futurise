<?php

namespace App\Filament\Resources\PengunjungFestivals;

use App\Filament\Resources\PengunjungFestivals\Pages\CreatePengunjungFestival;
use App\Filament\Resources\PengunjungFestivals\Pages\EditPengunjungFestival;
use App\Filament\Resources\PengunjungFestivals\Pages\ListPengunjungFestivals;
use App\Filament\Resources\PengunjungFestivals\RelationManagers\KunjungansRelationManager;
use App\Filament\Resources\PengunjungFestivals\Schemas\PengunjungFestivalForm;
use App\Filament\Resources\PengunjungFestivals\Tables\PengunjungFestivalsTable;
use App\Models\PengunjungFestival;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PengunjungFestivalResource extends Resource
{
    protected static ?string $model = PengunjungFestival::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'kode_tiket';

    protected static ?string $navigationLabel = 'Pendaftaran Festival';
    protected static ?string $modelLabel = 'Pendaftaran Festival';
    protected static ?string $pluralModelLabel = 'Pendaftaran Festival';

    public static function form(Schema $schema): Schema
    {
        return PengunjungFestivalForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PengunjungFestivalsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            KunjungansRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPengunjungFestivals::route('/'),
            'create' => CreatePengunjungFestival::route('/create'),
            'edit' => EditPengunjungFestival::route('/{record}/edit'),
        ];
    }
}
