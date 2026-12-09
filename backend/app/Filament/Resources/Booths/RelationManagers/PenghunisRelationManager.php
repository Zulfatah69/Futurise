<?php

namespace App\Filament\Resources\Booths\RelationManagers;

use App\Exceptions\DomainException;
use App\Models\Booth;
use App\Models\BoothPenghuni;
use App\Models\Karya;
use App\Models\Mitra;
use App\Models\Sponsor;
use App\Services\BoothService;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PenghunisRelationManager extends RelationManager
{
    protected static string $relationship = 'penghunis';

    protected static ?string $title = 'Penghuni Booth';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('karya_id')
                ->label('Karya (Pilih salah satu entitas)')
                ->options(fn (): array => Karya::query()
                    ->where('festival_id', $this->getOwnerRecord()->festival_id)
                    ->where('status', 'lolos')
                    ->orderBy('judul')
                    ->pluck('judul', 'id')
                    ->all())
                ->searchable()
                ->nullable(),

            Select::make('sponsor_id')
                ->label('Sponsor (Opsional)')
                ->options(fn (): array => Sponsor::query()
                    ->where('aktif', true)
                    ->orderBy('nama')
                    ->pluck('nama', 'id')
                    ->all())
                ->searchable()
                ->nullable(),

            Select::make('mitra_id')
                ->label('Mitra (Opsional)')
                ->options(fn (): array => Mitra::query()
                    ->where('aktif', true)
                    ->orderBy('nama')
                    ->pluck('nama', 'id')
                    ->all())
                ->searchable()
                ->nullable(),

            TextInput::make('nama_tampil')
                ->label('Nama Tampil di Booth')
                ->maxLength(150),

            DatePicker::make('tanggal')
                ->label('Tanggal')
                ->required(),

            TimePicker::make('jam_mulai')
                ->label('Jam Mulai')
                ->seconds(false)
                ->required(),

            TimePicker::make('jam_selesai')
                ->label('Jam Selesai')
                ->seconds(false)
                ->after('jam_mulai')
                ->required(),

            Select::make('status')
                ->label('Status')
                ->options([
                    'dipesan'      => 'Dipesan',
                    'dikonfirmasi' => 'Dikonfirmasi',
                    'check_in'     => 'Check-in',
                    'selesai'      => 'Selesai',
                    'batal'        => 'Batal',
                ])
                ->default('dipesan')
                ->required(),

            TextInput::make('catatan')
                ->label('Catatan')
                ->maxLength(255)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_tampil')
            ->columns([
                TextColumn::make('nama_tampil')
                    ->label('Nama Tampil')
                    ->placeholder('-'),

                TextColumn::make('karya.judul')
                    ->label('Karya')
                    ->placeholder('-'),

                TextColumn::make('sponsor.nama')
                    ->label('Sponsor')
                    ->placeholder('-'),

                TextColumn::make('mitra.nama')
                    ->label('Mitra')
                    ->placeholder('-'),

                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('jam_mulai')
                    ->label('Mulai'),

                TextColumn::make('jam_selesai')
                    ->label('Selesai'),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Alokasikan Penghuni')
                    ->using(function (array $data): Model {
                        try {
                            /** @var Booth $booth */
                            $booth = $this->getOwnerRecord();

                            return app(BoothService::class)->allocateOccupant($booth, $data);
                        } catch (DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            throw ValidationException::withMessages([
                                'tanggal' => $e->getMessage(),
                            ]);
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (Model $record, array $data): Model {
                        try {
                            /** @var Booth $booth */
                            $booth = $this->getOwnerRecord();
                            /** @var BoothPenghuni $record */

                            return app(BoothService::class)->allocateOccupant($booth, $data, $record);
                        } catch (DomainException $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();

                            throw ValidationException::withMessages([
                                'tanggal' => $e->getMessage(),
                            ]);
                        }
                    }),
                DeleteAction::make()
                    ->using(function (Model $record): bool {
                        /** @var BoothPenghuni $record */
                        app(BoothService::class)->removeOccupant($record);

                        return true;
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
