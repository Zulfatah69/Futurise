<?php

namespace App\Filament\Resources\InteraksiKaryas;

use App\Filament\Resources\InteraksiKaryas\Pages\CreateInteraksiKarya;
use App\Filament\Resources\InteraksiKaryas\Pages\EditInteraksiKarya;
use App\Filament\Resources\InteraksiKaryas\Pages\ListInteraksiKaryas;
use App\Filament\Resources\InteraksiKaryas\Schemas\InteraksiKaryaForm;
use App\Filament\Resources\InteraksiKaryas\Tables\InteraksiKaryasTable;
use App\Models\InteraksiKarya;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InteraksiKaryaResource extends Resource
{
    protected static ?string $model = InteraksiKarya::class;

    protected static ?string $navigationLabel = 'Voting & Ulasan Karya';
    protected static ?string $modelLabel = 'Interaksi Karya';
    protected static ?string $pluralModelLabel = 'Interaksi Karya';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'jenis';

    public static function form(Schema $schema): Schema
    {
        return InteraksiKaryaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InteraksiKaryasTable::configure($table);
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
            'index' => ListInteraksiKaryas::route('/'),
            'create' => CreateInteraksiKarya::route('/create'),
            'edit' => EditInteraksiKarya::route('/{record}/edit'),
        ];
    }
}
