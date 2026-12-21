<?php

namespace App\Filament\Resources\Offerings;

use App\Filament\Resources\Offerings\Pages\CreateOffering;
use App\Filament\Resources\Offerings\Pages\EditOffering;
use App\Filament\Resources\Offerings\Pages\ListOfferings;
use App\Models\Lamaran;
use App\Models\Offering;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OfferingResource extends Resource
{
    protected static ?string $model = Offering::class;

    protected static ?string $slug = 'offerings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Offering');
    }

    public static function getModelLabel(): string
    {
        return __('Offering');
    }

    protected static function parseIdr(mixed $val): float
    {
        $d = preg_replace('/[^\d]/', '', (string) ($val ?? ''));

        return $d !== '' ? (float) $d : 0.0;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Penawaran Kerja (Offering)'))
                ->icon('heroicon-o-document-check')
                ->columns(2)
                ->schema([
                    Select::make('lamaran_id')
                        ->label(__('Kandidat / Lamaran'))
                        ->options(function (?Offering $record): array {
                            return Lamaran::with('lowongan')
                                ->where(function ($q) use ($record): void {
                                    $q->where('status', 'offering');
                                    if ($record?->lamaran_id) {
                                        $q->orWhere('id', $record->lamaran_id);
                                    }
                                })
                                ->latest('id')
                                ->get()
                                ->mapWithKeys(fn (Lamaran $l): array => [
                                    $l->id => "{$l->nama_lengkap} — {$l->posisi} ({$l->kode_registrasi})",
                                ])
                                ->all();
                        })
                        ->required()
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function ($state, Set $set): void {
                            if (! $state) {
                                return;
                            }
                            $lamaran = Lamaran::with('lowongan')->find($state);
                            if ($lamaran) {
                                $set('posisi', $lamaran->posisi ?: ($lamaran->lowongan?->judul ?? ''));
                            }
                        })
                        ->columnSpanFull(),
                    DatePicker::make('tanggal_offering')
                        ->label(__('Tanggal offering'))
                        ->default(now('Asia/Jakarta')->toDateString()),
                    TextInput::make('posisi')
                        ->label(__('Posisi'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('gaji_pokok')
                        ->label(__('Gaji pokok'))
                        ->prefix('Rp')
                        ->placeholder('4.500.000')
                        ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                        ->stripCharacters('.')
                        ->formatStateUsing(fn($state): ?string => filled($state) ? number_format((float) $state, 0, ',', '.') : null)
                        ->dehydrateStateUsing(fn($state): float => self::parseIdr($state))
                        ->required(),
                    TextInput::make('tunjangan')
                        ->label(__('Tunjangan'))
                        ->prefix('Rp')
                        ->placeholder('500.000')
                        ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                        ->stripCharacters('.')
                        ->formatStateUsing(fn($state): ?string => filled($state) ? number_format((float) $state, 0, ',', '.') : '0')
                        ->dehydrateStateUsing(fn($state): float => self::parseIdr($state)),
                    TextInput::make('tunjangan_kinerja')
                        ->label(__('Tunjangan kinerja'))
                        ->prefix('Rp')
                        ->placeholder('0')
                        ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                        ->stripCharacters('.')
                        ->formatStateUsing(fn($state): ?string => filled($state) ? number_format((float) $state, 0, ',', '.') : '0')
                        ->dehydrateStateUsing(fn($state): float => self::parseIdr($state)),
                    TextInput::make('komponen_lain')
                        ->label(__('Komponen lain'))
                        ->placeholder('BPJS / Transport / Makan')
                        ->maxLength(255),
                    Textarea::make('tanggapan_kandidat')
                        ->label(__('Tanggapan kandidat'))
                        ->rows(3),
                    Textarea::make('catatan')
                        ->label(__('Catatan'))
                        ->rows(3),
                    Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'DRAFT' => 'DRAFT',
                            'SENT' => 'SENT',
                            'ACCEPTED' => 'ACCEPTED',
                            'DECLINED' => 'DECLINED',
                            'EXPIRED' => 'EXPIRED',
                        ])
                        ->default('DRAFT')
                        ->native(false)
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn($query) => $query->with(['lamaran']))
            ->columns([
                TextColumn::make('kode_offering')->label(__('Kode'))->fontFamily('mono')->weight('bold')->searchable(),
                TextColumn::make('lamaran.nama_lengkap')
                    ->label(__('Kandidat / Lamaran'))
                    ->weight('bold')
                    ->description(fn(Offering $r): string => (string) $r->posisi)
                    ->searchable(),
                TextColumn::make('tanggal_offering')->label(__('Tanggal offering'))->date('d M Y')->placeholder('-')->sortable(),
                TextColumn::make('gaji_pokok')->label(__('Gaji pokok'))->money('IDR', decimalPlaces: 0, locale: 'id')->sortable(),
                TextColumn::make('tunjangan')->label(__('Tunjangan'))->money('IDR', decimalPlaces: 0, locale: 'id')->toggleable(),
                TextColumn::make('tunjangan_kinerja')->label(__('Tunjangan kinerja'))->money('IDR', decimalPlaces: 0, locale: 'id')->toggleable(),
                TextColumn::make('komponen_lain')->label(__('Komponen lain'))->placeholder('-')->toggleable(),
                TextColumn::make('total_kompensasi')->label(__('Total Kompensasi'))->money('IDR', decimalPlaces: 0, locale: 'id')->sortable(),
                TextColumn::make('tanggapan_kandidat')->label(__('Tanggapan kandidat'))->limit(30)->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) ($state ?? '-')))
                    ->color(fn (?string $state): string => match (strtoupper((string) ($state ?? ''))) {
                        'ACCEPTED', 'DITERIMA' => 'success',
                        'SENT', 'DIKIRIM' => 'info',
                        'DRAFT' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'DRAFT' => 'DRAFT',
                    'SENT' => 'SENT',
                    'ACCEPTED' => 'ACCEPTED',
                    'DECLINED' => 'DECLINED',
                    'EXPIRED' => 'EXPIRED',
                ]),
            ])
            ->recordActions([
                Action::make('downloadPdf')
                    ->label(__('PDF'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn(Offering $record): string => route('admin.offerings.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('acceptOffering')
                    ->label(__('Terima & Onboarding'))
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn(Offering $r): bool => in_array(strtoupper((string) $r->status), ['DRAFT', 'SENT', 'DIKIRIM'], true) && (auth()->user()?->can('edit_offerings') ?? false))
                    ->requiresConfirmation()
                    ->modalHeading(__('Konfirmasi Offering Diterima?'))
                    ->modalDescription(__('Status lamaran akan otomatis berubah menjadi Diterima, data karyawan dibuat, dan checklist Onboarding akan disiapkan.'))
                    ->action(function (Offering $r): void {
                        $r->update([
                            'status' => 'ACCEPTED',
                            'responded_at' => now(),
                        ]);

                        if ($r->lamaran) {
                            $r->lamaran->update(['status' => 'accepted']);
                        }

                        Notification::make()
                            ->title(__('Offering diterima & Onboarding dibuat'))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOfferings::route('/'),
            'create' => CreateOffering::route('/create'),
            'edit' => EditOffering::route('/{record}/edit'),
        ];
    }
}
