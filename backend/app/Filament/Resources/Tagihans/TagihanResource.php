<?php

namespace App\Filament\Resources\Tagihans;

use App\Filament\Resources\Tagihans\Pages\CreateTagihan;
use App\Filament\Resources\Tagihans\Pages\EditTagihan;
use App\Filament\Resources\Tagihans\Pages\ListTagihans;
use App\Filament\Resources\Tagihans\RelationManagers\AlokasisRelationManager;
use App\Models\Tagihan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TagihanResource extends Resource
{
    protected static ?string $model = Tagihan::class;

    protected static ?string $navigationLabel = 'Tagihan & Invoice';
    protected static ?string $modelLabel = 'Tagihan';
    protected static ?string $pluralModelLabel = 'Tagihan & Invoice';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static ?string $recordTitleAttribute = 'nomor_tagihan';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('festival_id')
                ->label('Festival')
                ->relationship('festival', 'nama')
                ->searchable()
                ->preload()
                ->required(),

            TextInput::make('nomor_tagihan')
                ->label('Nomor Tagihan')
                ->default(fn () => Tagihan::generateInvoiceNumber())
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(50),

            TextInput::make('nama_pembayar')
                ->label('Nama Pembayar / Organisasi')
                ->required()
                ->maxLength(150),

            Select::make('kategori')
                ->label('Kategori Tagihan')
                ->options([
                    'registrasi_peserta' => 'Registrasi Peserta',
                    'booth_kampus'       => 'Booth Kampus',
                    'booth_industri'     => 'Booth Industri',
                    'sponsorship'        => 'Sponsorship',
                    'lainnya'            => 'Lainnya',
                ])
                ->default('lainnya')
                ->required(),

            Select::make('peserta_id')
                ->label('Peserta (Opsional)')
                ->relationship('peserta', 'nama_lengkap')
                ->searchable()
                ->nullable(),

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

            TextInput::make('jumlah_tagihan')
                ->label('Jumlah Tagihan (Rp)')
                ->numeric()
                ->minValue(1)
                ->prefix('Rp')
                ->required(),

            TextInput::make('total_terbayar')
                ->label('Total Terbayar (Rp)')
                ->prefix('Rp')
                ->disabled()
                ->dehydrated(false),

            DatePicker::make('jatuh_tempo')
                ->label('Jatuh Tempo'),

            Select::make('status')
                ->label('Status Pembayaran')
                ->options([
                    'belum_bayar' => 'Belum Bayar',
                    'sebagian'    => 'Sebagian',
                    'lunas'       => 'Lunas',
                    'dibatalkan'  => 'Dibatalkan',
                ])
                ->default('belum_bayar')
                ->required(),

            Textarea::make('deskripsi')
                ->label('Deskripsi Tagihan')
                ->maxLength(255)
                ->columnSpanFull(),

            TextInput::make('catatan')
                ->label('Catatan Internal')
                ->maxLength(255)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_tagihan')
                    ->label('No. Tagihan')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('festival.nama')
                    ->label('Festival')
                    ->searchable(),

                TextColumn::make('nama_pembayar')
                    ->label('Pembayar')
                    ->searchable(),

                TextColumn::make('kategori')
                    ->label('Kategori')
                    ->badge(),

                TextColumn::make('jumlah_tagihan')
                    ->label('Tagihan')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('total_terbayar')
                    ->label('Terbayar')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'lunas'       => 'success',
                        'sebagian'    => 'info',
                        'belum_bayar' => 'warning',
                        'dibatalkan'  => 'danger',
                        default       => 'gray',
                    }),

                TextColumn::make('jatuh_tempo')
                    ->label('Jatuh Tempo')
                    ->date('d M Y')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'belum_bayar' => 'Belum Bayar',
                        'sebagian'    => 'Sebagian',
                        'lunas'       => 'Lunas',
                        'dibatalkan'  => 'Dibatalkan',
                    ]),
                SelectFilter::make('kategori')
                    ->options([
                        'registrasi_peserta' => 'Registrasi Peserta',
                        'booth_kampus'       => 'Booth Kampus',
                        'booth_industri'     => 'Booth Industri',
                        'sponsorship'        => 'Sponsorship',
                        'lainnya'            => 'Lainnya',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AlokasisRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListTagihans::route('/'),
            'create' => CreateTagihan::route('/create'),
            'edit'   => EditTagihan::route('/{record}/edit'),
        ];
    }
}
