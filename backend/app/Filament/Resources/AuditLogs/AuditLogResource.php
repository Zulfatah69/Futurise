<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationLabel = 'Jejak Audit';
    protected static ?string $modelLabel = 'Jejak Audit';
    protected static ?string $pluralModelLabel = 'Jejak Audit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),

                TextColumn::make('actor_name')
                    ->label('Aktor')
                    ->searchable(),

                TextColumn::make('actor_role')
                    ->label('Role')
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->searchable(),

                TextColumn::make('auditable_type')
                    ->label('Entitas')
                    ->searchable(),

                TextColumn::make('auditable_id')
                    ->label('ID')
                    ->placeholder('-'),

                TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(60)
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('auditable_type')
                    ->label('Entitas')
                    ->options([
                        'Tagihan'       => 'Tagihan',
                        'Pembayaran'    => 'Pembayaran',
                        'Pengeluaran'   => 'Pengeluaran',
                        'DukunganInKind' => 'Dukungan In-Kind',
                        'Penilaian'     => 'Penilaian',
                        'BoothPenghuni' => 'Booth Penghuni',
                        'ReportExport'  => 'Ekspor Laporan',
                    ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
