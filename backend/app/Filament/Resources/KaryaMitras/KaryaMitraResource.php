<?php

namespace App\Filament\Resources\KaryaMitras;

use App\Filament\Resources\KaryaMitras\Pages\CreateKaryaMitra;
use App\Filament\Resources\KaryaMitras\Pages\EditKaryaMitra;
use App\Filament\Resources\KaryaMitras\Pages\ListKaryaMitras;
use App\Filament\Resources\KaryaMitras\RelationManagers\HasilsRelationManager;
use App\Filament\Resources\KaryaMitras\RelationManagers\KontribusisRelationManager;
use App\Filament\Resources\KaryaMitras\Schemas\KaryaMitraForm;
use App\Filament\Resources\KaryaMitras\Tables\KaryaMitrasTable;
use App\Models\KaryaMitra;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KaryaMitraResource extends Resource
{
    protected static ?string $model = KaryaMitra::class;

    protected static ?string $navigationLabel = 'Kolaborasi Karya';
    protected static ?string $modelLabel = 'Kolaborasi Karya';
    protected static ?string $pluralModelLabel = 'Kolaborasi Karya';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?string $recordTitleAttribute = 'peran';

    public static function form(Schema $schema): Schema
    {
        return KaryaMitraForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KaryaMitrasTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            KontribusisRelationManager::class,
            HasilsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListKaryaMitras::route('/'),
            'create' => CreateKaryaMitra::route('/create'),
            'edit'   => EditKaryaMitra::route('/{record}/edit'),
        ];
    }
}
