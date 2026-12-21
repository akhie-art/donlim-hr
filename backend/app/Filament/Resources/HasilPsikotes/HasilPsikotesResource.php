<?php

namespace App\Filament\Resources\HasilPsikotes;

use App\Filament\Resources\HasilPsikotes\Pages\ListHasilPsikotes;
use App\Models\HasilPsikotes;
use App\Models\Psikotes;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use UnitEnum;

class HasilPsikotesResource extends Resource
{
    protected static ?string $model = HasilPsikotes::class;

    protected static ?string $slug = 'penilaian-psikotes';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Examination';

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('Examination');
    }

    public static function getNavigationLabel(): string
    {
        return __('Penilaian Psikotes');
    }

    public static function getModelLabel(): string
    {
        return __('Penilaian Psikotes');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Penilaian Psikotes');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_hasil_psikotes') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_hasil_psikotes') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('edit_hasil_psikotes') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete_hasil_psikotes') ?? false;
    }

    protected static function syncAutoScore(Get $get, Set $set): void
    {
        $auto = (float) ($get('nilai_otomatis') ?? 0);
        $manual = (float) ($get('nilai_manual') ?? 0);
        $total = min(100.0, round(max(0.0, $auto + $manual), 2));

        $set('nilai', $total);
        $set('status', HasilPsikotes::resolveStatusFromScore($total, false));
    }

    protected static function renderSummaryHtml(HasilPsikotes $record): ?HtmlString
    {
        $summary = $record->kraepelin_summary;
        if (is_array($summary) && $summary !== []) {
            $dijawab = (int) ($summary['total_dijawab'] ?? 0);
            $benar = (int) ($summary['total_benar'] ?? 0);
            $salah = (int) ($summary['total_salah'] ?? 0);
            $akurasi = number_format((float) ($summary['akurasi'] ?? 0), 2);
            $avgCol = number_format((float) ($summary['rata_rata_per_kolom'] ?? 0), 2);

            $cards = [
                [__('Total Dijawab'), (string) $dijawab, '#0f172a', '#f8fafc'],
                [__('Benar'), (string) $benar, '#15803d', '#f0fdf4'],
                [__('Salah'), (string) $salah, '#b91c1c', '#fef2f2'],
                [__('Akurasi (Nilai)'), $akurasi.'%', '#1d4ed8', '#eff6ff'],
                [__('Rata-rata/Kolom'), $avgCol, '#475569', '#f8fafc'],
            ];

            $html = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(105px,1fr));gap:8px;">';
            foreach ($cards as [$lbl, $val, $fg, $bg]) {
                $html .= '<div style="padding:8px 10px;border-radius:8px;border:1px solid #e2e8f0;background:'.$bg.';">'
                    .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e($lbl).'</div>'
                    .'<div style="font-size:16px;font-weight:700;color:'.$fg.';margin-top:2px;">'.e($val).'</div>'
                    .'</div>';
            }
            $html .= '</div>';

            return new HtmlString($html);
        }

        $details = $record->detail_jawaban;
        if (is_array($details) && $details !== []) {
            $objektif = array_filter($details, fn ($r) => is_array($r) && ($r['tipe'] ?? '') !== 'ur');
            $uraian = array_filter($details, fn ($r) => is_array($r) && ($r['tipe'] ?? '') === 'ur');
            $benarCount = count(array_filter($objektif, fn ($r) => ($r['benar'] ?? false) === true));
            $objCount = count($objektif);
            $urCount = count($uraian);

            $html = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:8px;">'
                .'<div style="padding:8px 10px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;">'
                .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e(__('Soal Objektif Benar')).'</div>'
                .'<div style="font-size:16px;font-weight:700;color:#15803d;margin-top:2px;">'.$benarCount.' / '.$objCount.'</div>'
                .'</div>'
                .'<div style="padding:8px 10px;border-radius:8px;border:1px solid #e2e8f0;background:#eff6ff;">'
                .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e(__('Nilai Otomatis')).'</div>'
                .'<div style="font-size:16px;font-weight:700;color:#1d4ed8;margin-top:2px;">'.number_format((float) ($record->nilai_otomatis ?? 0), 2).'</div>'
                .'</div>'
                .'<div style="padding:8px 10px;border-radius:8px;border:1px solid #e2e8f0;background:#fefce8;">'
                .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e(__('Soal Uraian')).'</div>'
                .'<div style="font-size:16px;font-weight:700;color:#a16207;margin-top:2px;">'.$urCount.'</div>'
                .'</div>'
                .'</div>';

            return new HtmlString($html);
        }

        return null;
    }

    protected static function renderDiscHtml(HasilPsikotes $record): ?HtmlString
    {
        $disc = $record->hasil_disc;
        if (! is_array($disc) || $disc === []) {
            return null;
        }

        $scores = is_array($disc['scores'] ?? null) ? $disc['scores'] : [];
        $dominant = (string) ($disc['dominant'] ?? '-');
        $mode = (string) ($disc['mode'] ?? 'most_least');

        $dims = [
            'D' => ['Dominance', '#dc2626', '#fef2f2'],
            'I' => ['Influence', '#d97706', '#fffbeb'],
            'S' => ['Steadiness', '#16a34a', '#f0fdf4'],
            'C' => ['Compliance', '#2563eb', '#eff6ff'],
        ];

        $html = '<div style="margin-bottom:8px;font-size:12px;color:#475569;">'
            .'<strong>Mode:</strong> '.e($mode === 'likert' ? 'Likert (24 Pernyataan)' : 'Most / Least (10 Baris)')
            .' &nbsp;·&nbsp; <strong>Profil Dominan:</strong> <span style="font-weight:700;color:#0f172a;">'.e($dominant).'</span>'
            .'</div>';
        $html .= '<div style="display:grid;grid-template-columns:repeat(4,minmax(80px,1fr));gap:8px;">';
        foreach ($dims as $key => [$label, $fg, $bg]) {
            $val = $scores[$key] ?? 0;
            $html .= '<div style="padding:8px 10px;border-radius:8px;border:1px solid #e2e8f0;background:'.$bg.';">'
                .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e($key.' — '.$label).'</div>'
                .'<div style="font-size:18px;font-weight:700;color:'.$fg.';margin-top:2px;">'.e((string) $val).'</div>'
                .'</div>';
        }
        $html .= '</div>';

        return new HtmlString($html);
    }

    protected static function renderGrafisHtml(HasilPsikotes $record): ?HtmlString
    {
        $grafis = $record->hasil_grafis;
        if (! is_array($grafis) || $grafis === []) {
            return null;
        }

        $img = (string) ($grafis['image_data'] ?? '');
        $profile = is_array($grafis['profile'] ?? null) ? $grafis['profile'] : [];
        $fields = [
            'nama_tokoh' => 'Nama Tokoh',
            'jenis_kelamin' => 'Jenis Kelamin',
            'usia' => 'Usia',
            'pekerjaan' => 'Pekerjaan',
            'hobi' => 'Hobi',
            'cita_cita' => 'Cita-cita',
            'kelebihan' => 'Kelebihan',
            'kekurangan' => 'Kekurangan',
        ];

        $html = '<div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;align-items:start;">';
        $html .= '<div style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#ffffff;text-align:center;">';
        if (str_starts_with($img, 'data:image/')) {
            $html .= '<img src="'.e($img).'" alt="Gambar DAP" style="max-width:100%;max-height:340px;margin:0 auto;border-radius:6px;" />';
        } else {
            $html .= '<div style="padding:32px;color:#94a3b8;font-size:12px;">Tidak ada gambar</div>';
        }
        $html .= '</div>';

        $html .= '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">';
        foreach ($fields as $key => $label) {
            $val = trim((string) ($profile[$key] ?? ''));
            $html .= '<div style="padding:8px 10px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;">'
                .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e($label).'</div>'
                .'<div style="font-size:13px;color:#0f172a;margin-top:2px;">'.e($val !== '' ? $val : '-').'</div>'
                .'</div>';
        }
        $html .= '</div></div>';

        return new HtmlString($html);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Ringkasan Hasil Modul Psikotes'))
                    ->icon('heroicon-o-chart-bar')
                    ->visible(fn (?HasilPsikotes $record): bool => $record !== null && (
                        (is_array($record->kraepelin_summary) && $record->kraepelin_summary !== [])
                        || (is_array($record->detail_jawaban) && $record->detail_jawaban !== [])
                        || (is_array($record->hasil_disc) && $record->hasil_disc !== [])
                        || (is_array($record->hasil_grafis) && $record->hasil_grafis !== [])
                    ))
                    ->schema([
                        Placeholder::make('summary_auto')
                            ->label(fn () => __('Ringkasan Objektif & Kraepelin'))
                            ->visible(fn (?HasilPsikotes $record): bool => $record !== null && self::renderSummaryHtml($record) !== null)
                            ->content(fn (?HasilPsikotes $record): ?HtmlString => $record ? self::renderSummaryHtml($record) : null),
                        Placeholder::make('summary_disc')
                            ->label(fn () => __('Profil Kepribadian DISC'))
                            ->visible(fn (?HasilPsikotes $record): bool => $record !== null && self::renderDiscHtml($record) !== null)
                            ->content(fn (?HasilPsikotes $record): ?HtmlString => $record ? self::renderDiscHtml($record) : null),
                        Placeholder::make('summary_grafis')
                            ->label(fn () => __('Tes Grafis (Draw A Person / DAP)'))
                            ->visible(fn (?HasilPsikotes $record): bool => $record !== null && self::renderGrafisHtml($record) !== null)
                            ->content(fn (?HasilPsikotes $record): ?HtmlString => $record ? self::renderGrafisHtml($record) : null),
                    ]),
                Section::make(fn () => __('Penilaian Psikotes'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columns(2)
                    ->schema([
                        Select::make('psikotes_id')
                            ->label(fn () => __('Paket Psikotes'))
                            ->options(fn () => Psikotes::orderByDesc('id')->pluck('nama_ujian', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        TextInput::make('nama_peserta')
                            ->label(fn () => __('Nama Peserta'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('nik')
                            ->label('NIK')
                            ->maxLength(50),
                        TextInput::make('posisi')
                            ->label(fn () => __('Posisi'))
                            ->maxLength(255),
                        TextInput::make('nilai_otomatis')
                            ->label(fn () => __('Nilai Otomatis (PG/Kraepelin)'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncAutoScore($get, $set)),
                        TextInput::make('nilai_manual')
                            ->label(fn () => __('Nilai Manual (Uraian/Tambahan)'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->default(0)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncAutoScore($get, $set)),
                        TextInput::make('nilai')
                            ->label(fn () => __('Nilai Akhir'))
                            ->helperText(fn () => __('Otomatis terhitung dari Nilai Otomatis + Manual (KKM: 70)'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if ($state !== null && $state !== '') {
                                    $set('status', HasilPsikotes::resolveStatusFromScore((float) $state, false));
                                }
                            }),
                        Select::make('status')
                            ->label(fn () => __('Status'))
                            ->options([
                                'Menunggu Penilaian' => __('Menunggu Penilaian'),
                                'Lulus' => __('Lulus'),
                                'Tidak Lulus' => __('Tidak Lulus'),
                            ])
                            ->default('Menunggu Penilaian')
                            ->native(false)
                            ->required(),
                        DateTimePicker::make('waktu_selesai')
                            ->label(fn () => __('Waktu Selesai')),
                        Textarea::make('catatan_hr')
                            ->label(fn () => __('Catatan HR'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_peserta')
                    ->label(fn () => __('Peserta'))
                    ->description(function (HasilPsikotes $record): ?string {
                        $parts = array_filter([
                            $record->nik ? "NIK: {$record->nik}" : null,
                            $record->token_ujian ? "Token: {$record->token_ujian}" : null,
                        ]);

                        return $parts !== [] ? implode(' · ', $parts) : null;
                    })
                    ->searchable(['nama_peserta', 'nik', 'token_ujian'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('psikotes.nama_ujian')
                    ->label(fn () => __('Paket Psikotes'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('posisi')
                    ->label(fn () => __('Posisi'))
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('nilai_otomatis')
                    ->label(fn () => __('Nilai Otomatis'))
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('-')
                    ->description(function (HasilPsikotes $record): ?string {
                        if (is_array($record->kraepelin_summary) && $record->kraepelin_summary !== []) {
                            $b = (int) ($record->kraepelin_summary['total_benar'] ?? 0);
                            $d = (int) ($record->kraepelin_summary['total_dijawab'] ?? 0);

                            return "Kraepelin: {$b}/{$d} benar";
                        }

                        if (is_array($record->detail_jawaban) && $record->detail_jawaban !== []) {
                            $obj = array_filter($record->detail_jawaban, fn ($r) => is_array($r) && ($r['tipe'] ?? '') !== 'ur');
                            $benar = count(array_filter($obj, fn ($r) => ($r['benar'] ?? false) === true));
                            if (count($obj) > 0) {
                                return "Objektif: {$benar}/".count($obj).' benar';
                            }
                        }

                        return null;
                    })
                    ->sortable(),
                TextColumn::make('nilai')
                    ->label(fn () => __('Nilai Akhir'))
                    ->badge()
                    ->formatStateUsing(fn ($state): string => $state !== null ? number_format((float) $state, 2) : '-')
                    ->color(fn ($state): string => match (true) {
                        $state === null => 'gray',
                        (float) $state >= HasilPsikotes::PASSING_GRADE => 'success',
                        default => 'danger',
                    })
                    ->sortable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Lulus' => 'success',
                        'Tidak Lulus' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('waktu_selesai')
                    ->label(fn () => __('Waktu Selesai'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'Menunggu Penilaian' => __('Menunggu Penilaian'),
                        'Lulus' => __('Lulus'),
                        'Tidak Lulus' => __('Tidak Lulus'),
                    ]),
            ])
            ->recordActions([
                Action::make('nilai')
                    ->label(fn () => __('Beri Nilai'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->can('edit_hasil_psikotes') ?? false)
                    ->modalHeading(fn (HasilPsikotes $record): string => __('Penilaian Psikotes: :name', ['name' => $record->nama_peserta]))
                    ->fillForm(function (HasilPsikotes $record): array {
                        $auto = $record->nilai_otomatis !== null ? (float) $record->nilai_otomatis : 0.0;
                        $manual = $record->nilai_manual !== null ? (float) $record->nilai_manual : 0.0;
                        $total = $record->nilai !== null
                            ? (float) $record->nilai
                            : min(100.0, round($auto + $manual, 2));

                        $data = [
                            'nilai_otomatis' => $auto,
                            'nilai_manual' => $manual,
                            'nilai' => $total,
                            'status' => $record->status ?: HasilPsikotes::resolveStatusFromScore($total, false),
                            'catatan_hr' => $record->catatan_hr,
                        ];

                        if (is_array($record->detail_jawaban)) {
                            foreach ($record->detail_jawaban as $row) {
                                if (is_array($row) && ($row['tipe'] ?? '') === 'ur') {
                                    $sid = (int) ($row['soal_id'] ?? 0);
                                    if ($sid > 0) {
                                        $data["skor_ur_{$sid}"] = isset($row['skor']) && is_numeric($row['skor'])
                                            ? (float) $row['skor']
                                            : 0;
                                    }
                                }
                            }
                        }

                        return $data;
                    })
                    ->form(function (HasilPsikotes $record): array {
                        $components = [];

                        $summaryHtml = self::renderSummaryHtml($record);
                        if ($summaryHtml !== null) {
                            $components[] = Placeholder::make('rekap_otomatis')
                                ->label(fn () => __('Ringkasan Penilaian Otomatis'))
                                ->content($summaryHtml);
                        }

                        $uraianRows = is_array($record->detail_jawaban)
                            ? array_values(array_filter($record->detail_jawaban, fn ($r) => is_array($r) && ($r['tipe'] ?? '') === 'ur'))
                            : [];

                        if ($uraianRows !== []) {
                            $totalBobot = 0.0;
                            foreach ($record->detail_jawaban as $r) {
                                if (is_array($r)) {
                                    $totalBobot += max(0.0, (float) ($r['bobot'] ?? 10));
                                }
                            }
                            if ($totalBobot <= 0) {
                                $totalBobot = count($record->detail_jawaban) * 10.0;
                            }

                            $uraianIds = array_map(fn ($r) => (int) ($r['soal_id'] ?? 0), $uraianRows);

                            foreach ($uraianRows as $row) {
                                $sid = (int) ($row['soal_id'] ?? 0);
                                $bobot = (float) ($row['bobot'] ?? 10);
                                $jawabanTeks = (string) ($row['jawaban'] ?? '-');
                                $pertanyaan = (string) ($row['pertanyaan'] ?? '');

                                $components[] = TextInput::make("skor_ur_{$sid}")
                                    ->label("Skor Uraian #{$row['urutan']} (Maks. {$bobot}): ".str($pertanyaan)->limit(70))
                                    ->helperText('Jawaban peserta: '.($jawabanTeks !== '' ? $jawabanTeks : '(tidak dijawab)'))
                                    ->numeric()
                                    ->minValue(0)
                                    ->maxValue($bobot)
                                    ->step('0.5')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set) use ($uraianIds, $totalBobot): void {
                                        $sumManualMentah = 0.0;
                                        foreach ($uraianIds as $id) {
                                            $sumManualMentah += (float) ($get("skor_ur_{$id}") ?? 0);
                                        }
                                        $nilaiManual = $totalBobot > 0
                                            ? min(100.0, round(($sumManualMentah / $totalBobot) * 100, 2))
                                            : 0.0;
                                        $set('nilai_manual', $nilaiManual);
                                        self::syncAutoScore($get, $set);
                                    });
                            }
                        }

                        $components[] = TextInput::make('nilai_otomatis')
                            ->label(fn () => __('Nilai Otomatis'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncAutoScore($get, $set));

                        $components[] = TextInput::make('nilai_manual')
                            ->label(fn () => __('Nilai Manual / Tambahan'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncAutoScore($get, $set));

                        $components[] = TextInput::make('nilai')
                            ->label(fn () => __('Nilai Akhir (Otomatis)'))
                            ->helperText(fn () => __('Otomatis = Nilai Otomatis + Nilai Manual (KKM: 70)'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if ($state !== null && $state !== '') {
                                    $set('status', HasilPsikotes::resolveStatusFromScore((float) $state, false));
                                }
                            });

                        $components[] = Select::make('status')
                            ->label(fn () => __('Status'))
                            ->options([
                                'Menunggu Penilaian' => __('Menunggu Penilaian'),
                                'Lulus' => __('Lulus'),
                                'Tidak Lulus' => __('Tidak Lulus'),
                            ])
                            ->native(false)
                            ->required();

                        $components[] = Textarea::make('catatan_hr')
                            ->label(fn () => __('Catatan HR'))
                            ->rows(3);

                        return $components;
                    })
                    ->action(function (HasilPsikotes $record, array $data): void {
                        $detailJawaban = $record->detail_jawaban;
                        if (is_array($detailJawaban)) {
                            foreach ($detailJawaban as &$row) {
                                if (is_array($row) && ($row['tipe'] ?? '') === 'ur') {
                                    $sid = (int) ($row['soal_id'] ?? 0);
                                    if ($sid > 0 && array_key_exists("skor_ur_{$sid}", $data)) {
                                        $row['skor'] = (float) $data["skor_ur_{$sid}"];
                                    }
                                }
                            }
                            unset($row);
                        }

                        $auto = isset($data['nilai_otomatis']) && $data['nilai_otomatis'] !== ''
                            ? (float) $data['nilai_otomatis']
                            : (float) ($record->nilai_otomatis ?? 0);
                        $manual = isset($data['nilai_manual']) && $data['nilai_manual'] !== ''
                            ? (float) $data['nilai_manual']
                            : (float) ($record->nilai_manual ?? 0);
                        $nilai = isset($data['nilai']) && $data['nilai'] !== ''
                            ? min(100.0, round((float) $data['nilai'], 2))
                            : min(100.0, round($auto + $manual, 2));

                        $record->update([
                            'nilai_otomatis' => round($auto, 2),
                            'nilai_manual' => round($manual, 2),
                            'nilai' => $nilai,
                            'status' => $data['status'] ?: HasilPsikotes::resolveStatusFromScore($nilai, false),
                            'catatan_hr' => $data['catatan_hr'] ?? null,
                            'detail_jawaban' => $detailJawaban,
                        ]);

                        Notification::make()
                            ->title(__('Penilaian Psikotes berhasil disimpan'))
                            ->success()
                            ->send();
                    }),
                Action::make('recalculate')
                    ->label(fn () => __('Hitung Ulang'))
                    ->icon('heroicon-o-calculator')
                    ->color('info')
                    ->visible(fn (): bool => auth()->user()?->can('edit_hasil_psikotes') ?? false)
                    ->action(function (HasilPsikotes $record): void {
                        $record->recalculateScore();

                        Notification::make()
                            ->title(__('Nilai berhasil dihitung ulang otomatis'))
                            ->body("Nilai Akhir: {$record->nilai} ({$record->status})")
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
            'index' => ListHasilPsikotes::route('/'),
        ];
    }
}
