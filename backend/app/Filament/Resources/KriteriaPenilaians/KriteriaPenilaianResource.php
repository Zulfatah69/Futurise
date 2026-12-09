<?php

namespace App\Filament\Resources\KriteriaPenilaians;

use App\Filament\Resources\KriteriaPenilaians\Pages\CreateKriteriaPenilaian;
use App\Filament\Resources\KriteriaPenilaians\Pages\EditKriteriaPenilaian;
use App\Filament\Resources\KriteriaPenilaians\Pages\ListKriteriaPenilaians;
use App\Filament\Resources\KriteriaPenilaians\Schemas\KriteriaPenilaianForm;
use App\Filament\Resources\KriteriaPenilaians\Tables\KriteriaPenilaiansTable;
use App\Models\KriteriaPenilaian;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class KriteriaPenilaianResource extends Resource
{
    protected static ?string $model = KriteriaPenilaian::class;

    protected static ?string $navigationLabel = 'Kriteria Penilaian';

    protected static ?string $modelLabel = 'Kriteria Penilaian';

    protected static ?string $pluralModelLabel = 'Kriteria Penilaian';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return KriteriaPenilaianForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return KriteriaPenilaiansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKriteriaPenilaians::route('/'),
            'create' => CreateKriteriaPenilaian::route('/create'),
            'edit' => EditKriteriaPenilaian::route('/{record}/edit'),
        ];
    }
}
