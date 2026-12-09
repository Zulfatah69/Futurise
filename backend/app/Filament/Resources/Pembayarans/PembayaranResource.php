<?php

namespace App\Filament\Resources\Pembayarans;

use App\Exceptions\DomainException;
use App\Filament\Resources\Pembayarans\Pages\CreatePembayaran;
use App\Filament\Resources\Pembayarans\Pages\EditPembayaran;
use App\Filament\Resources\Pembayarans\Pages\ListPembayarans;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\KeuanganService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PembayaranResource extends Resource
{
    protected static ?string $model = Pembayaran::class;

    protected static ?string $navigationLabel = 'Verifikasi Pembayaran';
    protected static ?string $modelLabel = 'Pembayaran';
    protected static ?string $pluralModelLabel = 'Verifikasi Pembayaran';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $recordTitleAttribute = 'nomor_referensi';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('festival_id')
                ->label('Festival')
                ->relationship('festival', 'nama')
                ->searchable()
                ->preload()
                ->required(),

            Select::make('tagihan_id')
                ->label('Tagihan Terkait (Opsional)')
                ->relationship('tagihan', 'nomor_tagihan')
                ->searchable()
                ->nullable(),

            TextInput::make('nomor_referensi')
                ->label('Nomor Referensi Transfer / Kwitansi')
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(80),

            TextInput::make('nama_pengirim')
                ->label('Nama Pengirim')
                ->required()
                ->maxLength(150),

            Select::make('metode')
                ->label('Metode Pembayaran')
                ->options([
                    'transfer_bank' => 'Transfer Bank',
                    'qris'          => 'QRIS',
                    'tunai'         => 'Tunai',
                    'lainnya'       => 'Lainnya',
                ])
                ->default('transfer_bank')
                ->required(),

            TextInput::make('jumlah_bayar')
                ->label('Jumlah Bayar (Rp)')
                ->numeric()
                ->minValue(1)
                ->prefix('Rp')
                ->required(),

            DatePicker::make('tanggal_bayar')
                ->label('Tanggal Bayar')
                ->default(now())
                ->required(),

            FileUpload::make('bukti_bayar')
                ->label('Bukti Pembayaran (Privat)')
                ->disk('local')
                ->directory('bukti-pembayaran')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                ->maxSize(5120)
                ->columnSpanFull(),

            TextInput::make('status')
                ->label('Status Verifikasi')
                ->default('menunggu_verifikasi')
                ->disabled()
                ->dehydrated(false)
                ->helperText('BR-06: Bukti bayar harus diverifikasi melalui aksi Verifikasi oleh role keuangan.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nomor_referensi')
                    ->label('No. Referensi')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tagihan.nomor_tagihan')
                    ->label('No. Tagihan')
                    ->placeholder('-'),

                TextColumn::make('nama_pengirim')
                    ->label('Pengirim')
                    ->searchable(),

                TextColumn::make('jumlah_bayar')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->sortable(),

                TextColumn::make('tanggal_bayar')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'terverifikasi'       => 'success',
                        'menunggu_verifikasi' => 'warning',
                        'ditolak'             => 'danger',
                        default               => 'gray',
                    }),

                TextColumn::make('verifier.name')
                    ->label('Diverifikasi Oleh')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'menunggu_verifikasi' => 'Menunggu Verifikasi',
                        'terverifikasi'       => 'Terverifikasi',
                        'ditolak'             => 'Ditolak',
                    ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('verify')
                    ->label('Verifikasi')
                    ->color('success')
                    ->visible(fn (Pembayaran $record): bool => $record->status === 'menunggu_verifikasi')
                    ->requiresConfirmation()
                    ->action(function (Pembayaran $record): void {
                        try {
                            /** @var User $user */
                            $user = auth()->user();
                            app(KeuanganService::class)->verifyPayment($record, $user, true, 'Diverifikasi melalui panel admin.');
                            Notification::make()->title('Pembayaran berhasil diverifikasi.')->success()->send();
                        } catch (DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('reject')
                    ->label('Tolak')
                    ->color('danger')
                    ->visible(fn (Pembayaran $record): bool => $record->status === 'menunggu_verifikasi')
                    ->form([
                        TextInput::make('catatan_verifikasi')
                            ->label('Alasan Penolakan')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (Pembayaran $record, array $data): void {
                        try {
                            /** @var User $user */
                            $user = auth()->user();
                            app(KeuanganService::class)->verifyPayment($record, $user, false, $data['catatan_verifikasi']);
                            Notification::make()->title('Pembayaran ditolak.')->warning()->send();
                        } catch (DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),

                EditAction::make()
                    ->visible(fn (Pembayaran $record): bool => $record->status !== 'terverifikasi'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => ListPembayarans::route('/'),
            'create' => CreatePembayaran::route('/create'),
            'edit'   => EditPembayaran::route('/{record}/edit'),
        ];
    }
}
