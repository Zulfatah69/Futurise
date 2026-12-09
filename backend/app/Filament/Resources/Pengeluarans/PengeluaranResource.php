<?php

namespace App\Filament\Resources\Pengeluarans;

use App\Filament\Resources\Pengeluarans\Pages\CreatePengeluaran;
use App\Filament\Resources\Pengeluarans\Pages\EditPengeluaran;
use App\Filament\Resources\Pengeluarans\Pages\ListPengeluarans;
use App\Models\Pengeluaran;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PengeluaranResource extends Resource
{
    protected static ?string $model = Pengeluaran::class;

    protected static ?string $navigationLabel = 'Pengeluaran Kas';
    protected static ?string $modelLabel = 'Pengeluaran';
    protected static ?string $pluralModelLabel = 'Pengeluaran Kas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $recordTitleAttribute = 'deskripsi';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('festival_id')
                ->label('Festival')
                ->relationship('festival', 'nama')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('kategori')
                ->label('Kategori Pengeluaran')
                ->required()
                ->maxLength(80),

            TextInput::make('deskripsi')
                ->label('Deskripsi')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            TextInput::make('vendor')
                ->label('Vendor / Penerima')
                ->maxLength(150),

            TextInput::make('jumlah')
                ->label('Jumlah (Rp)')
                ->numeric()
                ->minValue(1)
                ->prefix('Rp')
                ->required(),

            DatePicker::make('tanggal')
                ->label('Tanggal Pengeluaran')
                ->default(now())
                ->required(),

            Select::make('status')
                ->label('Status')
                ->options([
                    'diajukan'   => 'Diajukan',
                    'disetujui'  => 'Disetujui',
                    'dibayarkan' => 'Dibayarkan',
                    'ditolak'    => 'Ditolak',
                ])
                ->default('diajukan')
                ->required(),

            FileUpload::make('bukti_pengeluaran')
                ->label('Bukti / Nota Pengeluaran (Privat)')
                ->disk('local')
                ->directory('bukti-pengeluaran')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge()
                    ->searchable(),

                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->limit(45)
                    ->searchable(),

                TextColumn::make('vendor')
                    ->label('Vendor')
                    ->placeholder('-'),

                TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'dibayarkan', 'disetujui' => 'success',
                        'diajukan'                => 'warning',
                        'ditolak'                 => 'danger',
                        default                   => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'diajukan'   => 'Diajukan',
                        'disetujui'  => 'Disetujui',
                        'dibayarkan' => 'Dibayarkan',
                        'ditolak'    => 'Ditolak',
                    ]),
            ])
            ->defaultSort('tanggal', 'desc')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListPengeluarans::route('/'),
            'create' => CreatePengeluaran::route('/create'),
            'edit'   => EditPengeluaran::route('/{record}/edit'),
        ];
    }
}
