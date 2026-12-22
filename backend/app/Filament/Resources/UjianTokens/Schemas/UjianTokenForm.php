<?php

namespace App\Filament\Resources\UjianTokens\Schemas;

use App\Models\Psikotes;
use App\Models\Ujian;
use App\Models\UjianToken;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UjianTokenForm
{
    /**
     * @return array<string, string>
     */
    protected static function allowedTargetOptions(?UjianToken $record): array
    {
        $user = auth()->user();
        $isEdit = $record !== null;

        $canUjian = $isEdit
            ? ($user?->can('edit_ujian_tokens') ?? false)
            : ($user?->can('create_ujian_tokens') ?? false);
        $canPsikotes = $isEdit
            ? ($user?->can('edit_psikotes_tokens') ?? false)
            : ($user?->can('create_psikotes_tokens') ?? false);

        $options = [];
        if ($canPsikotes) {
            $options['psikotes'] = __('Psikotes');
        }
        if ($canUjian) {
            $options['ujian'] = __('Daftar Ujian');
        }

        if ($options === [] && $record) {
            return $record->isPsikotesToken()
                ? ['psikotes' => __('Psikotes')]
                : ['ujian' => __('Daftar Ujian')];
        }

        return $options;
    }

    protected static function defaultTargetType(?UjianToken $record): string
    {
        if ($record) {
            return $record->isPsikotesToken() ? 'psikotes' : 'ujian';
        }

        $options = self::allowedTargetOptions(null);
        if (isset($options['psikotes']) && ! isset($options['ujian'])) {
            return 'psikotes';
        }
        if (isset($options['ujian']) && ! isset($options['psikotes'])) {
            return 'ujian';
        }

        return 'psikotes';
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Token'))
                    ->icon('heroicon-o-key')
                    ->columns(2)
                    ->schema([
                        Select::make('target_type')
                            ->label(fn () => __('Jenis Paket'))
                            ->options(fn (?UjianToken $record): array => self::allowedTargetOptions($record))
                            ->default(fn (?UjianToken $record): string => self::defaultTargetType($record))
                            ->afterStateHydrated(function ($component, ?UjianToken $record): void {
                                $component->state(self::defaultTargetType($record));
                            })
                            ->disabled(fn (?UjianToken $record): bool => count(self::allowedTargetOptions($record)) <= 1)
                            ->dehydrated(false)
                            ->live()
                            ->afterStateUpdated(function ($state, $get, $set, ?UjianToken $record): void {
                                if ($state === 'ujian') {
                                    $set('psikotes_id', null);
                                } else {
                                    $set('ujian_id', null);
                                }

                                // Pada mode buat baru, sesuaikan otomatis awalan kode token (PSI- / UJN-)
                                if ($record === null) {
                                    $currentToken = strtoupper(trim((string) ($get('token') ?? '')));
                                    if ($currentToken === '' || preg_match('/^(PSI|UJN)-[A-Z0-9]{6}$/', $currentToken) === 1) {
                                        $set('token', UjianToken::generateCode((string) $state));
                                    }
                                }
                            })
                            ->native(false)
                            ->required(),

                        Select::make('ujian_id')
                            ->label(fn () => __('Daftar Ujian'))
                            ->placeholder(fn () => __('Pilih paket ujian...'))
                            ->options(function () {
                                return Ujian::orderBy('nama_ujian')->get()->mapWithKeys(function ($u) {
                                    $kategori = $u->jenis === 'karyawan_baru' ? __('Semua Karyawan Baru') : __('Perorangan');

                                    return [$u->id => "{$u->nama_ujian} ({$kategori})"];
                                });
                            })
                            ->visible(fn ($get, ?UjianToken $record): bool => ($get('target_type') ?? self::defaultTargetType($record)) === 'ujian')
                            ->required(fn ($get, ?UjianToken $record): bool => ($get('target_type') ?? self::defaultTargetType($record)) === 'ujian')
                            ->searchable()
                            ->preload()
                            ->native(false),

                        Select::make('psikotes_id')
                            ->label(fn () => __('Psikotes'))
                            ->placeholder(fn () => __('Pilih paket psikotes...'))
                            ->options(fn () => Psikotes::orderBy('nama_ujian')->pluck('nama_ujian', 'id')->all())
                            ->visible(fn ($get, ?UjianToken $record): bool => ($get('target_type') ?? self::defaultTargetType($record)) === 'psikotes')
                            ->required(fn ($get, ?UjianToken $record): bool => ($get('target_type') ?? self::defaultTargetType($record)) === 'psikotes')
                            ->searchable()
                            ->preload()
                            ->native(false),

                        TextInput::make('token')
                            ->label(fn () => __('Kode Token'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->default(fn (?UjianToken $record): string => UjianToken::generateCode(self::defaultTargetType($record)))
                            ->helperText(fn ($get, ?UjianToken $record): string => ($get('target_type') ?? self::defaultTargetType($record)) === 'psikotes'
                                ? __('Format otomatis Psikotes: awalan PSI-')
                                : __('Format otomatis Daftar Ujian: awalan UJN-'))
                            ->placeholder(fn () => __('Contoh: PSI-AB12CD'))
                            ->extraInputAttributes(['class' => 'font-mono font-bold uppercase tracking-wider'])
                            ->suffixAction(
                                Action::make('generateRandom')
                                    ->icon('heroicon-m-arrow-path')
                                    ->tooltip('Generate Acak')
                                    ->action(function ($get, $set, ?UjianToken $record): void {
                                        $type = (string) ($get('target_type') ?? self::defaultTargetType($record));
                                        $set('token', UjianToken::generateCode($type));
                                    })
                            ),

                        TextInput::make('keterangan')
                            ->label(fn () => __('Keterangan / Sesi'))
                            ->placeholder(fn () => __('Contoh: Sesi Pagi / Batch 1'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Akses & Batasan'))
                    ->icon('heroicon-o-adjustments-horizontal')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')
                            ->label(fn () => __('Status Token Aktif'))
                            ->default(true),

                        TextInput::make('kuota_penggunaan')
                            ->label(fn () => __('Batas Kuota'))
                            ->numeric()
                            ->minValue(1)
                            ->placeholder(fn () => __('Tak terbatas'))
                            ->suffix(fn () => __('Peserta')),

                        DateTimePicker::make('masa_berlaku_mulai')
                            ->label(fn () => __('Mulai Berlaku'))
                            ->seconds(false),

                        DateTimePicker::make('masa_berlaku_selesai')
                            ->label(fn () => __('Berakhir'))
                            ->seconds(false),

                        TextInput::make('jumlah_digunakan')
                            ->label(fn () => __('Terpakai'))
                            ->numeric()
                            ->disabled()
                            ->visibleOn('edit')
                            ->suffix(fn () => __('Peserta')),
                    ]),
            ]);
    }
}
