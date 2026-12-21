<?php

namespace App\Filament\Resources\Onboardings;

use App\Filament\Resources\Onboardings\Pages\CreateOnboarding;
use App\Filament\Resources\Onboardings\Pages\EditOnboarding;
use App\Filament\Resources\Onboardings\Pages\ListOnboardings;
use App\Models\Kandidat;
use App\Models\Karyawan;
use App\Models\Lamaran;
use App\Models\Offering;
use App\Models\Onboarding;
use App\Models\PemberkasanMcu;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class OnboardingResource extends Resource
{
    protected static ?string $model = Onboarding::class;

    protected static ?string $slug = 'onboardings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Onboarding');
    }

    public static function getModelLabel(): string
    {
        return __('Onboarding');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Data Onboarding Karyawan Baru'))
                ->columns(2)
                ->schema([
                    Hidden::make('lamaran_id')->dehydrated(),
                    Hidden::make('karyawan_id')->dehydrated(),
                    Hidden::make('offering_id')->dehydrated(),
                    Select::make('nama_karyawan')
                        ->label(__('Nama Kandidat'))
                        ->options(function (?Onboarding $record): array {
                            $opts = Lamaran::whereIn('status', ['accepted', 'onboarding'])
                                ->orderByDesc('id')
                                ->get()
                                ->mapWithKeys(fn (Lamaran $l): array => [
                                    $l->nama_lengkap => trim("{$l->nama_lengkap} — {$l->posisi}" . ($l->kode_registrasi ? " ({$l->kode_registrasi})" : '')),
                                ])
                                ->all();

                            if ($record && $record->nama_karyawan && ! array_key_exists($record->nama_karyawan, $opts)) {
                                $opts[$record->nama_karyawan] = $record->nama_karyawan;
                            }

                            return $opts;
                        })
                        ->searchable()
                        ->preload()
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function ($state, $set): void {
                            if (! $state) {
                                $set('lamaran_id', null);
                                $set('karyawan_id', null);
                                $set('offering_id', null);

                                return;
                            }

                            $lamaran = Lamaran::whereIn('status', ['accepted', 'onboarding'])
                                ->where('nama_lengkap', $state)
                                ->latest('id')
                                ->first();
                            if (! $lamaran) {
                                return;
                            }

                            $set('lamaran_id', $lamaran->id);
                            $set('posisi', $lamaran->posisi);

                            $karyawan = $lamaran->nik
                                ? Karyawan::where('nik', $lamaran->nik)->first()
                                : null;
                            $set('karyawan_id', $karyawan?->id);

                            $offering = Offering::where('lamaran_id', $lamaran->id)->latest('id')->first();
                            $set('offering_id', $offering?->id);
                        }),
                    TextInput::make('posisi')->label(__('Posisi'))->maxLength(255),
                    DatePicker::make('tanggal_mulai')->label(__('Tanggal Mulai Kerja'))->default(now('Asia/Jakarta')->toDateString()),
                    Select::make('pic_user_id')
                        ->label(__('PIC Onboarding'))
                        ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->native(false),
                    Select::make('status')
                        ->label(__('Status Onboarding'))
                        ->options([
                            'belum_mulai' => __('Belum Mulai'),
                            'berjalan' => __('Berjalan'),
                            'selesai' => __('Selesai'),
                        ])
                        ->default('belum_mulai')
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function ($state, $set): void {
                            $set('progress_percent', match ($state) {
                                'selesai' => 100,
                                'berjalan' => 50,
                                default => 0,
                            });
                        }),
                    TextInput::make('progress_percent')
                        ->label(__('Progres (%)'))
                        ->suffix('%')
                        ->default(0)
                        ->disabled()
                        ->dehydrated(),
                    Textarea::make('catatan')->label(__('Catatan'))->rows(2)->columnSpanFull(),
                ]),
            Placeholder::make('lamaran_sync_card')
                ->hiddenLabel()
                ->columnSpanFull()
                ->visible(fn (Get $get): bool => filled($get('lamaran_id')))
                ->content(function (Get $get) {
                    $lamaran = Lamaran::find($get('lamaran_id'));
                    if (! $lamaran) {
                        return null;
                    }

                    $kandidat = $lamaran->nik
                        ? Kandidat::where('nik', $lamaran->nik)->first()
                        : ($lamaran->email ? Kandidat::where('email', $lamaran->email)->first() : null);

                    $mcu = PemberkasanMcu::where('lamaran_id', $lamaran->id)->latest('id')->first();

                    $docDefs = [
                        ['key' => 'pas_foto', 'label' => 'Pas Foto', 'col' => 'pas_foto_path'],
                        ['key' => 'cv', 'label' => 'CV / Riwayat Hidup', 'col' => 'cv_path'],
                        ['key' => 'surat_lamaran', 'label' => 'Surat Lamaran', 'col' => 'surat_lamaran_path'],
                        ['key' => 'ktp', 'label' => 'KTP', 'col' => 'ktp_path'],
                        ['key' => 'kk', 'label' => 'Kartu Keluarga (KK)', 'col' => 'kk_path'],
                        ['key' => 'ijazah', 'label' => 'Ijazah Terakhir', 'col' => 'ijazah_path'],
                        ['key' => 'skck', 'label' => 'SKCK', 'col' => 'skck_path'],
                        ['key' => 'npwp_bpjs', 'label' => 'NPWP / BPJS', 'col' => 'npwp_bpjs_path'],
                        ['key' => 'mcu_file', 'label' => 'Hasil MCU / Surat Sehat', 'col' => 'mcu_file_path'],
                    ];

                    $documents = [];
                    foreach ($docDefs as $def) {
                        $col = $def['col'];
                        $path = ($mcu?->{$col} ?: null)
                            ?? ($kandidat?->{$col} ?: null)
                            ?? ($col === 'cv_path' ? ($lamaran->cv_path ?: null) : null);

                        $documents[] = [
                            'key' => $def['key'],
                            'label' => $def['label'],
                            'url' => $path ? \Illuminate\Support\Facades\Storage::disk('public')->url($path) : null,
                        ];
                    }

                    return view('filament.resources.onboardings.lamaran-sync-card', [
                        'lamaran' => [
                            'id' => $lamaran->id,
                            'kode_registrasi' => $lamaran->kode_registrasi,
                            'nama_lengkap' => $lamaran->nama_lengkap,
                            'posisi' => $lamaran->posisi,
                            'nik' => $lamaran->nik,
                            'email' => $lamaran->email,
                            'no_hp' => $lamaran->no_hp,
                            'pendidikan' => $lamaran->pendidikan,
                            'domisili' => $lamaran->domisili,
                            'status' => $lamaran->status,
                            'documents' => $documents,
                        ],
                    ]);
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['karyawan', 'lamaran', 'pic']))
            ->columns([
                TextColumn::make('nama_karyawan')
                    ->label(__('Karyawan'))
                    ->weight('bold')
                    ->description(function (Onboarding $r): ?string {
                        $nik = $r->karyawan?->nik ?: $r->lamaran?->nik;
                        $kode = $r->lamaran?->kode_registrasi;
                        $parts = array_filter([
                            $nik ? "NIK: {$nik}" : null,
                            $kode ? "Lamaran: {$kode}" : null,
                        ]);

                        return $parts !== [] ? implode(' · ', $parts) : null;
                    })
                    ->searchable(),
                TextColumn::make('posisi')->label(__('Posisi'))->placeholder('-')->searchable(),
                TextColumn::make('tanggal_mulai')->label(__('Tanggal Masuk'))->date('d M Y')->placeholder('-')->sortable(),
                TextColumn::make('pic.name')->label(__('PIC'))->placeholder('-'),
                TextColumn::make('progress_percent')
                    ->label(__('Progres'))
                    ->badge()
                    ->formatStateUsing(fn ($s): string => ((int) $s).'%')
                    ->color(fn ($s): string => (int) $s >= 100 ? 'success' : ((int) $s > 0 ? 'info' : 'gray'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $s): string => match ($s) {
                        'selesai' => __('Selesai'),
                        'berjalan' => __('Berjalan'),
                        default => __('Belum Mulai'),
                    })
                    ->color(fn (?string $s): string => match ($s) {
                        'selesai' => 'success',
                        'berjalan' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'belum_mulai' => __('Belum Mulai'),
                    'berjalan' => __('Berjalan'),
                    'selesai' => __('Selesai'),
                ]),
            ])
            ->recordActions([
                EditAction::make()->label(__('Edit')),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOnboardings::route('/'),
            'create' => CreateOnboarding::route('/create'),
            'edit' => EditOnboarding::route('/{record}/edit'),
        ];
    }
}
