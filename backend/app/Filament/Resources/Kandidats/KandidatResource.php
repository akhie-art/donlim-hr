<?php

namespace App\Filament\Resources\Kandidats;

use App\Filament\Resources\Kandidats\Pages\CreateKandidat;
use App\Filament\Resources\Kandidats\Pages\EditKandidat;
use App\Filament\Resources\Kandidats\Pages\ListKandidats;
use App\Filament\Resources\Lamarans\Schemas\LamaranForm;
use App\Models\Blacklist;
use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\User;
use App\Support\PublicFileHelper;
use App\Support\WhatsAppHelper;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use UnitEnum;

class KandidatResource extends Resource
{
    protected static ?string $model = Kandidat::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-circle';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Akun Kandidat';

    protected static ?string $pluralModelLabel = 'Akun Kandidat';

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('Akun Kandidat');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Akun Kandidat');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Akun Kandidat');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Profil Akun Kandidat'))
                    ->icon('heroicon-o-user-circle')
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label(fn () => __('Akun User (Login)'))
                            ->options(fn () => User::orderBy('name')->pluck('email', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required()
                            ->unique(ignoreRecord: true),
                        TextInput::make('nik')
                            ->label('NIK KTP')
                            ->required()
                            ->length(16)
                            ->maxLength(16)
                            ->unique(ignoreRecord: true),
                        TextInput::make('no_hp')
                            ->label(fn () => __('No. HP / WhatsApp'))
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('domisili')
                            ->label(fn () => __('Domisili'))
                            ->maxLength(150),
                        TextInput::make('pendidikan')
                            ->label(fn () => __('Pendidikan Terakhir'))
                            ->maxLength(100),
                        Textarea::make('pengalaman')
                            ->label(fn () => __('Ringkasan Pengalaman'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make(fn () => __('Berkas Profil Kandidat'))
                    ->icon('heroicon-o-paper-clip')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('cv_path')
                            ->label('CV / Daftar Riwayat Hidup')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('surat_lamaran_path')
                            ->label('Surat Lamaran')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('ktp_path')
                            ->label('KTP')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('kk_path')
                            ->label('Kartu Keluarga (KK)')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('ijazah_path')
                            ->label('Ijazah Terakhir')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('pas_foto_path')
                            ->label('Pas Foto Latar Merah')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->image()
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('skck_path')
                            ->label('SKCK Aktif')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('npwp_bpjs_path')
                            ->label('NPWP / BPJS')
                            ->disk('public')
                            ->directory('kandidat-berkas')
                            ->downloadable()
                            ->openable(),
                        Textarea::make('keterangan_berkas')
                            ->label('Catatan Kandidat')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->label(fn () => __('Nama Kandidat'))
                    ->description(fn (Kandidat $record): string => (string) ($record->user?->email ?? '-'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('nik')
                    ->label('NIK KTP')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('no_hp')
                    ->label(fn () => __('No. HP'))
                    ->searchable(),
                TextColumn::make('domisili')
                    ->label(fn () => __('Domisili'))
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('pendidikan')
                    ->label(fn () => __('Pendidikan'))
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('berkas_profil')
                    ->label('Berkas Profil')
                    ->disabledClick()
                    ->html()
                    ->getStateUsing(function (Kandidat $record): HtmlString {
                        $files = [
                            'CV' => $record->cv_path,
                            'Lamaran' => $record->surat_lamaran_path,
                            'KTP' => $record->ktp_path,
                            'KK' => $record->kk_path,
                            'Ijazah' => $record->ijazah_path,
                            'Foto' => $record->pas_foto_path,
                            'SKCK' => $record->skck_path,
                            'NPWP/BPJS' => $record->npwp_bpjs_path,
                        ];

                        $links = [];
                        foreach ($files as $label => $path) {
                            if (filled($path)) {
                                $links[] = PublicFileHelper::badgeHtml($label, (string) $path);
                            }
                        }

                        if ($links === []) {
                            return new HtmlString('<span class="doc-badge-empty">' . e(__('Belum ada')) . '</span>');
                        }

                        return new HtmlString('<div style="display:flex;flex-wrap:nowrap;align-items:center;gap:6px;white-space:nowrap;">' . implode('', $links) . '</div>');
                    }),
                TextColumn::make('blacklist_status')
                    ->label(__('Blacklist'))
                    ->badge()
                    ->getStateUsing(fn (Kandidat $record): string => Blacklist::findActiveForKandidat($record) ? __('Blacklist') : __('Normal'))
                    ->color(fn (string $state): string => $state === __('Blacklist') ? 'danger' : 'success'),
                TextColumn::make('created_at')
                    ->label(fn () => __('Terdaftar'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('view')
                    ->label(fn () => __('Lihat'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (Kandidat $record): string => __('Detail Akun Kandidat: :name', ['name' => $record->user?->name ?? $record->nik]))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(fn () => __('Tutup'))
                    ->modalContent(function (Kandidat $record) {
                        $record->loadMissing('user');
                        $blacklist = Blacklist::findActiveForKandidat($record);

                        $docLabels = [
                            'cv' => 'CV / Daftar Riwayat Hidup',
                            'surat_lamaran' => 'Surat Lamaran',
                            'ktp' => 'KTP',
                            'kk' => 'Kartu Keluarga (KK)',
                            'ijazah' => 'Ijazah Terakhir',
                            'pas_foto' => 'Pas Foto',
                            'skck' => 'SKCK',
                            'npwp_bpjs' => 'NPWP / BPJS',
                        ];

                        $documents = [];
                        foreach (Kandidat::DOCUMENT_MAP as $key => $column) {
                            $path = $record->{$column};
                            $documents[] = PublicFileHelper::previewPayload(
                                $docLabels[$key] ?? $key,
                                is_string($path) ? $path : null,
                                $key
                            );
                        }

                        $lamarans = Lamaran::query()
                            ->where(function ($q) use ($record): void {
                                if (filled($record->nik)) {
                                    $q->where('nik', $record->nik);
                                }
                                if (filled($record->user?->email)) {
                                    $q->orWhere('email', $record->user->email);
                                }
                            })
                            ->latest('created_at')
                            ->get()
                            ->map(fn (Lamaran $l): array => [
                                'id' => $l->id,
                                'kode_registrasi' => $l->kode_registrasi,
                                'posisi' => $l->posisi,
                                'status' => strtolower((string) $l->status),
                                'status_label' => LamaranForm::statusOptions()[strtolower((string) $l->status)] ?? $l->status,
                                'catatan_hr' => $l->catatan_hr,
                                'created_at' => $l->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                            ])
                            ->values()
                            ->all();

                        $payload = [
                            'locale' => app()->getLocale(),
                            'name' => $record->user?->name ?? '-',
                            'email' => $record->user?->email ?? '-',
                            'nik' => $record->nik ?? '-',
                            'no_hp' => $record->no_hp ?? '-',
                            'wa_url' => WhatsAppHelper::buildUrl($record->no_hp, 'Halo ' . ($record->user?->name ?? '') . ', kami dari Tim HR PT Donlim Technology Indonesia.'),
                            'domisili' => $record->domisili ?? '-',
                            'pendidikan' => $record->pendidikan ?? '-',
                            'pengalaman' => $record->pengalaman ?? '',
                            'keterangan_berkas' => $record->keterangan_berkas ?? '',
                            'photo_url' => PublicFileHelper::exists($record->pas_foto_path)
                                ? PublicFileHelper::url($record->pas_foto_path)
                                : null,
                            'created_at' => $record->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                            'blacklist' => $blacklist ? [
                                'kategori' => Blacklist::kategoriOptions()[$blacklist->kategori] ?? $blacklist->kategori,
                                'tipe' => Blacklist::tipeOptions()[$blacklist->tipe] ?? $blacklist->tipe,
                                'alasan' => $blacklist->alasan,
                            ] : null,
                            'documents' => $documents,
                            'lamarans' => $lamarans,
                        ];

                        return view('filament.kandidats.view-modal', ['payload' => $payload]);
                    }),
                Action::make('blacklist')
                    ->label(__('Blacklist'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (Kandidat $record): bool => (auth()->user()?->can('create_blacklists') ?? false) && Blacklist::findActiveForKandidat($record) === null)
                    ->modalHeading(fn (Kandidat $record): string => __('Masukkan ke Blacklist: :name', ['name' => $record->user?->name ?? $record->nik]))
                    ->form([
                        Select::make('kategori')
                            ->label(__('Kategori Alasan'))
                            ->options(Blacklist::kategoriOptions())
                            ->default('pelanggaran_disiplin')
                            ->native(false)
                            ->required(),
                        Select::make('tipe')
                            ->label(__('Tipe Blacklist'))
                            ->options(Blacklist::tipeOptions())
                            ->default(Blacklist::TIPE_PERMANEN)
                            ->native(false)
                            ->live()
                            ->required(),
                        DatePicker::make('berlaku_sampai')
                            ->label(__('Berlaku Sampai'))
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->visible(fn (Get $get): bool => $get('tipe') === Blacklist::TIPE_SEMENTARA)
                            ->required(fn (Get $get): bool => $get('tipe') === Blacklist::TIPE_SEMENTARA),
                        Textarea::make('alasan')
                            ->label(__('Alasan & Catatan'))
                            ->rows(3)
                            ->required()
                            ->placeholder(__('Jelaskan alasan kandidat dimasukkan ke daftar hitam...')),
                        Checkbox::make('tolak_lamaran_aktif')
                            ->label(__('Tolak otomatis semua lamaran aktif milik kandidat ini'))
                            ->default(true),
                    ])
                    ->action(function (Kandidat $record, array $data): void {
                        Blacklist::create([
                            'nik' => $record->nik,
                            'nama' => $record->user?->name ?: ($record->nik ?? 'Kandidat'),
                            'email' => $record->user?->email,
                            'no_hp' => $record->no_hp,
                            'sumber' => Blacklist::SUMBER_KANDIDAT,
                            'kandidat_id' => $record->id,
                            'kategori' => $data['kategori'],
                            'tipe' => $data['tipe'],
                            'berlaku_sampai' => $data['tipe'] === Blacklist::TIPE_SEMENTARA ? ($data['berlaku_sampai'] ?? null) : null,
                            'alasan' => $data['alasan'],
                            'status' => Blacklist::STATUS_AKTIF,
                            'dibuat_oleh' => auth()->id(),
                        ]);

                        if (! empty($data['tolak_lamaran_aktif'])) {
                            Lamaran::query()
                                ->whereNotIn('status', ['accepted', 'rejected'])
                                ->where(function ($q) use ($record): void {
                                    if (filled($record->nik)) {
                                        $q->where('nik', $record->nik);
                                    }
                                    if (filled($record->user?->email)) {
                                        $q->orWhereRaw('LOWER(email) = ?', [strtolower((string) $record->user->email)]);
                                    }
                                })
                                ->update(['status' => 'rejected']);
                        }

                        Notification::make()
                            ->title('Kandidat dimasukkan ke Blacklist')
                            ->body(($record->user?->name ?? $record->nik).' kini tidak dapat melamar ulang.')
                            ->danger()
                            ->send();
                    }),
                Action::make('cabutBlacklist')
                    ->label(__('Cabut Blacklist'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Kandidat $record): bool => (auth()->user()?->can('edit_blacklists') ?? false) && Blacklist::findActiveForKandidat($record) !== null)
                    ->modalHeading(fn (Kandidat $record): string => __('Cabut Blacklist: :name', ['name' => $record->user?->name ?? $record->nik]))
                    ->form([
                        Textarea::make('alasan_pencabutan')
                            ->label(__('Alasan Pencabutan'))
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function (Kandidat $record, array $data): void {
                        $active = Blacklist::findActiveForKandidat($record);
                        if ($active) {
                            $active->update([
                                'status' => Blacklist::STATUS_DICABUT,
                                'dicabut_oleh' => auth()->id(),
                                'dicabut_pada' => now(),
                                'alasan_pencabutan' => $data['alasan_pencabutan'],
                            ]);
                        }

                        Notification::make()
                            ->title('Blacklist kandidat dicabut')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListKandidats::route('/'),
            'create' => CreateKandidat::route('/create'),
            'edit' => EditKandidat::route('/{record}/edit'),
        ];
    }
}
