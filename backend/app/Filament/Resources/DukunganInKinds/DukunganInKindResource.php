<?php

namespace App\Filament\Resources\DukunganInKinds;

use App\Filament\Resources\DukunganInKinds\Pages\CreateDukunganInKind;
use App\Filament\Resources\DukunganInKinds\Pages\EditDukunganInKind;
use App\Filament\Resources\DukunganInKinds\Pages\ListDukunganInKinds;
use App\Models\DukunganInKind;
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

class DukunganInKindResource extends Resource
{
    protected static ?string $model = DukunganInKind::class;

    protected static ?string $navigationLabel = 'Dukungan Barang/Jasa';
    protected static ?string $modelLabel = 'Dukungan In-Kind';
    protected static ?string $pluralModelLabel = 'Dukungan Barang/Jasa (Non-Kas)';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $recordTitleAttribute = 'nama_pemberi';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('festival_id')
                ->label('Festival')
                ->relationship('festival', 'nama')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('nama_pemberi')
                ->label('Nama Pemberi Dukungan')
                ->required()
                ->maxLength(150),

            Select::make('sponsor_id')
                ->label('Sponsor (Opsional)')
                ->relationship('sponsor', 'nama')
                ->searchable()
                ->nullable(),

            Select::make('mitra_id')
                ->label('Mitra (Opsional)')
                ->relationship('mitra', 'nama')
                ->searchable()
                ->nullable(),

            Select::make('jenis_dukungan')
                ->label('Jenis Dukungan (Non-Kas BR-08)')
                ->options([
                    'barang'    => 'Barang',
                    'jasa'      => 'Jasa',
                    'fasilitas' => 'Fasilitas',
                    'media'     => 'Media',
                    'lainnya'   => 'Lainnya',
                ])
                ->default('barang')
                ->required(),

            TextInput::make('estimasi_nilai')
                ->label('Estimasi Nilai (Non-Kas Rp)')
                ->numeric()
                ->minValue(0)
                ->prefix('Rp')
                ->default(0)
                ->helperText('BR-08: Nilai estimasi barang/jasa dicatat terpisah dan tidak dihitung sebagai saldo kas.'),

            TextInput::make('deskripsi')
                ->label('Deskripsi Barang / Jasa')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),

            DatePicker::make('tanggal_terima')
                ->label('Tanggal Serah Terima'),

            Select::make('status')
                ->label('Status')
                ->options([
                    'dijanjikan' => 'Dijanjikan',
                    'diterima'   => 'Diterima',
                    'selesai'    => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                ])
                ->default('dijanjikan')
                ->required(),

            FileUpload::make('bukti_serah_terima')
                ->label('Bukti Serah Terima (Privat)')
                ->disk('local')
                ->directory('bukti-in-kind')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_pemberi')
                    ->label('Pemberi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('jenis_dukungan')
                    ->label('Jenis')
                    ->badge(),

                TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->limit(45)
                    ->searchable(),

                TextColumn::make('estimasi_nilai')
                    ->label('Estimasi Nilai (Non-Kas)')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'diterima', 'selesai' => 'success',
                        'dijanjikan'          => 'warning',
                        'dibatalkan'          => 'danger',
                        default               => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'dijanjikan' => 'Dijanjikan',
                        'diterima'   => 'Diterima',
                        'selesai'    => 'Selesai',
                        'dibatalkan' => 'Dibatalkan',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListDukunganInKinds::route('/'),
            'create' => CreateDukunganInKind::route('/create'),
            'edit'   => EditDukunganInKind::route('/{record}/edit'),
        ];
    }
}
