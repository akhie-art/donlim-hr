<?php

namespace App\Filament\Resources\Lamarans\Tables;

use App\Filament\Resources\Lamarans\Schemas\LamaranForm;
use App\Models\Blacklist;
use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\UjianToken;
use App\Services\CandidateEmailService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class LamaransTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lowongan', 'recruitmentSource', 'pic']))
            ->columns([
                TextColumn::make('kode_registrasi')
                    ->label(fn () => __('Kode Reg'))
                    ->badge()
                    ->color('gray')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama_lengkap')
                    ->label(fn () => __('Pelamar'))
                    ->description(fn (Lamaran $record): string => "NIK: {$record->nik} • {$record->no_hp}")
                    ->searchable(['nama_lengkap', 'nik', 'email'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('posisi')
                    ->label(fn () => __('Posisi / Lowongan'))
                    ->description(fn (Lamaran $record): ?string => $record->lowongan?->judul)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('pendidikan')
                    ->label(fn () => __('Pendidikan'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('domisili')
                    ->label(fn () => __('Domisili'))
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sumber_rekrutmen')
                    ->label(fn () => __('Sumber'))
                    ->getStateUsing(fn (Lamaran $record): ?string => $record->recruitmentSource?->name ?? $record->sumber_rekrutmen)
                    ->badge()
                    ->color('info')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('pic.name')
                    ->label(fn () => __('PIC Rekrutmen'))
                    ->placeholder('-')
                    ->toggleable(),
                ViewColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->disabledClick()
                    ->view('filament.tables.inline-status', [
                        'field' => 'status',
                        'noteField' => 'catatan_hr',
                        'options' => LamaranForm::statusOptions(),
                        'tones' => [
                            'accepted' => 'success',
                            'onboarding' => 'info',
                            'rejected' => 'danger',
                            'offering' => 'primary',
                            'interview' => 'primary',
                            'mcu' => 'primary',
                            'screening' => 'info',
                            'psikotes' => 'info',
                            'submitted' => 'warning',
                        ],
                    ])
                    ->sortable(),
                ViewColumn::make('catatan_hr')
                    ->label(fn () => __('Catatan HR'))
                    ->disabledClick()
                    ->view('filament.tables.inline-note', [
                        'field' => 'catatan_hr',
                        'placeholder' => __('Tulis catatan HR...'),
                    ]),
                TextColumn::make('blacklist_flag')
                    ->label(__('Blacklist'))
                    ->badge()
                    ->getStateUsing(fn (Lamaran $record): ?string => self::isRecordBlacklisted($record) ? __('Terdaftar Blacklist') : null)
                    ->color('danger')
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label(fn () => __('Tanggal Melamar'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options(LamaranForm::statusOptions()),
                SelectFilter::make('lowongan_id')
                    ->label(fn () => __('Lowongan'))
                    ->relationship('lowongan', 'judul')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('pic_user_id')
                    ->label(fn () => __('PIC Rekrutmen'))
                    ->relationship('pic', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('recruitment_source_id')
                    ->label(fn () => __('Sumber Rekrutmen'))
                    ->relationship('recruitmentSource', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')
                            ->label(__('Dari Tanggal')),
                        DatePicker::make('until')
                            ->label(__('Sampai Tanggal')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(fn () => __('Lihat'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (Lamaran $record): string => __('Detail Lamaran: :name', ['name' => $record->nama_lengkap]))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(fn () => __('Tutup'))
                    ->modalContent(function (Lamaran $record) {
                        $record->loadMissing('lowongan');
                        $kandidat = Kandidat::with('user')
                            ->where(function ($q) use ($record): void {
                                if (filled($record->nik)) {
                                    $q->where('nik', $record->nik);
                                }
                                if (filled($record->email)) {
                                    $q->orWhereHas('user', fn ($u) => $u->where('email', $record->email));
                                }
                            })
                            ->first();

                        $blacklist = Blacklist::findActiveForLamaran($record);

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
                            $path = $key === 'cv'
                                ? ($record->cv_path ?: $kandidat?->{$column})
                                : $kandidat?->{$column};
                            $url = filled($path) ? Storage::disk('public')->url($path) : null;
                            $ext = $path ? strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)) : '';
                            $documents[] = [
                                'key' => $key,
                                'label' => $docLabels[$key] ?? $key,
                                'url' => $url,
                                'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
                            ];
                        }

                        $lamarans = Lamaran::query()
                            ->where(function ($q) use ($record): void {
                                if (filled($record->nik)) {
                                    $q->where('nik', $record->nik);
                                }
                                if (filled($record->email)) {
                                    $q->orWhere('email', $record->email);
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

                        $statusKey = strtolower((string) ($record->status ?? 'submitted'));
                        $posisi = $record->posisi ?: ($record->lowongan?->judul ?? '-');

                        $payload = [
                            'locale' => app()->getLocale(),
                            'default_tab' => 'biodata',
                            'name' => $record->nama_lengkap ?? '-',
                            'email' => $record->email ?? ($kandidat?->user?->email ?? '-'),
                            'nik' => $record->nik ?? '-',
                            'no_hp' => $record->no_hp ?? '-',
                            'domisili' => $record->domisili ?? ($kandidat?->domisili ?? '-'),
                            'pendidikan' => $record->pendidikan ?? ($kandidat?->pendidikan ?? '-'),
                            'pengalaman' => $record->pengalaman ?: ($kandidat?->pengalaman ?? ''),
                            'keterangan_berkas' => $kandidat?->keterangan_berkas ?? '',
                            'photo_url' => filled($kandidat?->pas_foto_path) ? Storage::disk('public')->url($kandidat->pas_foto_path) : null,
                            'created_at' => $record->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                            'blacklist' => $blacklist ? [
                                'kategori' => Blacklist::kategoriOptions()[$blacklist->kategori] ?? $blacklist->kategori,
                                'tipe' => Blacklist::tipeOptions()[$blacklist->tipe] ?? $blacklist->tipe,
                                'alasan' => $blacklist->alasan,
                            ] : null,
                            'verifikasi' => [
                                'status' => match ($statusKey) {
                                    'accepted' => 'verified',
                                    'rejected' => 'revisi',
                                    default => 'pending',
                                },
                                'status_label' => ($record->kode_registrasi ? "{$record->kode_registrasi} · " : '')
                                    . "{$posisi} ("
                                    . (LamaranForm::statusOptions()[$statusKey] ?? $statusKey)
                                    . ')',
                                'catatan_hr' => $record->catatan_hr,
                                'submitted_at' => $record->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                            ],
                            'documents' => $documents,
                            'lamarans' => $lamarans,
                        ];

                        return view('filament.kandidats.view-modal', ['payload' => $payload]);
                    }),
                Action::make('previewCv')
                    ->label(fn () => __('CV'))
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->visible(fn (Lamaran $record): bool => filled($record->cv_path))
                    ->action(function (Lamaran $record, $livewire): void {
                        $url = Storage::disk('public')->url($record->cv_path);
                        $ext = strtolower(pathinfo((string) $record->cv_path, PATHINFO_EXTENSION));
                        $payload = [
                            'label' => 'CV — ' . ($record->nama_lengkap ?? $record->kode_registrasi),
                            'url' => $url,
                            'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
                        ];
                        $livewire->js('window.openDocPreviewModal?.(' . json_encode($payload) . ')');
                    }),
                Action::make('sendEmail')
                    ->label(fn (Lamaran $record): string => match (strtolower((string) $record->status)) {
                        'psikotes' => __('Kirim Token Email'),
                        'interview' => __('Kirim Interview Email'),
                        'mcu' => __('Kirim MCU Email'),
                        'accepted' => __('Kirim Diterima Email'),
                        'rejected' => __('Kirim Ditolak Email'),
                        default => __('Kirim Email'),
                    })
                    ->icon('heroicon-o-envelope')
                    ->color(fn (Lamaran $record): string => $record->status === 'rejected' ? 'danger' : 'primary')
                    ->visible(fn (Lamaran $record): bool => filter_var((string) $record->email, FILTER_VALIDATE_EMAIL) !== false)
                    ->modalHeading(fn (Lamaran $record): string => __('Kirim Email ke :name (:email)', [
                        'name' => $record->nama_lengkap,
                        'email' => $record->email,
                    ]))
                    ->form(function (Lamaran $record): array {
                        $defaults = CandidateEmailService::defaultForLamaran($record);
                        $fields = [];

                        if (strtolower((string) $record->status) === 'psikotes') {
                            $fields[] = Select::make('ujian_token_id')
                                ->label(__('Pilih Token Psikotes / Ujian'))
                                ->options(fn () => UjianToken::query()
                                    ->with('ujian')
                                    ->where('is_active', true)
                                    ->orderByDesc('id')
                                    ->get()
                                    ->filter(fn (UjianToken $t): bool => $t->isValidNow())
                                    ->mapWithKeys(fn (UjianToken $t): array => [
                                        $t->id => "{$t->token} — " . ($t->ujian?->nama_ujian ?? 'Psikotes Online'),
                                    ])
                                    ->all())
                                ->searchable()
                                ->preload()
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set) use ($record): void {
                                    $token = $state ? UjianToken::with('ujian')->find($state) : null;
                                    $updated = CandidateEmailService::defaultForLamaran($record, $token);
                                    $set('subject', $updated['subject']);
                                    $set('message', $updated['body']);
                                });
                        }

                        $fields[] = TextInput::make('subject')
                            ->label(__('Subjek Email'))
                            ->default($defaults['subject'])
                            ->maxLength(200)
                            ->required();
                        $fields[] = Textarea::make('message')
                            ->label(__('Isi Email'))
                            ->default($defaults['body'])
                            ->rows(9)
                            ->required();

                        return $fields;
                    })
                    ->action(function (Lamaran $record, array $data): void {
                        $res = app(CandidateEmailService::class)->sendSingle(
                            email: (string) $record->email,
                            name: (string) ($record->nama_lengkap ?: 'Kandidat'),
                            subject: (string) $data['subject'],
                            body: (string) $data['message'],
                            event: 'lamaran_email_' . strtolower((string) ($record->status ?? 'info')),
                        );

                        if ($res['ok']) {
                            Notification::make()
                                ->title(__('Email berhasil dikirim ke :email', ['email' => $record->email]))
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title(__('Gagal mengirim email'))
                                ->body((string) $res['error'])
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('broadcastEmail')
                        ->label(__('Broadcast Email'))
                        ->icon('heroicon-o-megaphone')
                        ->color('info')
                        ->modalHeading(__('Broadcast Email ke Pelamar Terpilih'))
                        ->modalDescription(__('Gunakan variabel {nama}, {posisi}, {kode_registrasi}, atau {catatan} agar setiap pelamar menerima email yang terpersonalisasi.'))
                        ->form([
                            Select::make('template')
                                ->label(__('Template Email'))
                                ->options(CandidateEmailService::lamaranTemplateOptions())
                                ->default('custom')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set, $get): void {
                                    $tokenId = $get('ujian_token_id');
                                    $token = $tokenId ? UjianToken::with('ujian')->find($tokenId) : null;
                                    $tpl = CandidateEmailService::templateContent((string) $state, $token);
                                    $set('subject', $tpl['subject']);
                                    $set('message', $tpl['body']);
                                })
                                ->required(),
                            Select::make('ujian_token_id')
                                ->label(__('Token Psikotes (Opsional)'))
                                ->options(fn () => UjianToken::query()
                                    ->with('ujian')
                                    ->where('is_active', true)
                                    ->orderByDesc('id')
                                    ->get()
                                    ->filter(fn (UjianToken $t): bool => $t->isValidNow())
                                    ->mapWithKeys(fn (UjianToken $t): array => [
                                        $t->id => "{$t->token} — " . ($t->ujian?->nama_ujian ?? 'Psikotes Online'),
                                    ])
                                    ->all())
                                ->searchable()
                                ->preload()
                                ->visible(fn ($get): bool => $get('template') === 'psikotes')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $token = $state ? UjianToken::with('ujian')->find($state) : null;
                                    $tpl = CandidateEmailService::templateContent('psikotes', $token);
                                    $set('subject', $tpl['subject']);
                                    $set('message', $tpl['body']);
                                }),
                            TextInput::make('subject')
                                ->label(__('Subjek Email'))
                                ->default(fn (): string => CandidateEmailService::templateContent('custom')['subject'])
                                ->maxLength(200)
                                ->required(),
                            Textarea::make('message')
                                ->label(__('Isi Pesan Email'))
                                ->default(fn (): string => CandidateEmailService::templateContent('custom')['body'])
                                ->helperText(__('Placeholder tersedia: {nama}, {posisi}, {kode_registrasi}, {catatan}'))
                                ->rows(9)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $summary = app(CandidateEmailService::class)->sendBroadcast(
                                records: $records,
                                resolver: fn (Lamaran $r): array => [
                                    'email' => $r->email,
                                    'name' => (string) ($r->nama_lengkap ?: 'Kandidat'),
                                    'vars' => CandidateEmailService::lamaranPlaceholders($r),
                                ],
                                subjectTemplate: (string) $data['subject'],
                                bodyTemplate: (string) $data['message'],
                                event: 'lamaran_broadcast_' . ($data['template'] ?? 'custom'),
                            );

                            $notif = Notification::make()
                                ->title(__('Broadcast Email Selesai'))
                                ->body(__('Terkirim: :sent | Dilewati (tanpa email): :skipped | Gagal: :failed', [
                                    'sent' => $summary['sent'],
                                    'skipped' => $summary['skipped'],
                                    'failed' => $summary['failed'],
                                ]));

                            if ($summary['failed'] > 0 && $summary['sent'] === 0) {
                                $notif->danger()->send();
                            } elseif ($summary['failed'] > 0) {
                                $notif->warning()->send();
                            } else {
                                $notif->success()->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('bulkUpdateStatus')
                        ->label(__('Ubah Status Terpilih'))
                        ->icon('heroicon-o-arrow-path')
                        ->color('primary')
                        ->visible(fn (): bool => auth()->user()?->can('edit_lamarans') ?? false)
                        ->form([
                            Select::make('status')
                                ->label(__('Status Baru'))
                                ->options(LamaranForm::statusOptions())
                                ->native(false)
                                ->required(),
                            Textarea::make('catatan_hr')
                                ->label(__('Catatan HR (Opsional — kosongkan jika tidak ingin menimpa)'))
                                ->rows(2),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $updated = 0;
                            foreach ($records as $record) {
                                /** @var Lamaran $record */
                                if (Gate::denies('update', $record)) {
                                    continue;
                                }
                                $payload = ['status' => $data['status']];
                                if (filled($data['catatan_hr'] ?? null)) {
                                    $payload['catatan_hr'] = $data['catatan_hr'];
                                }
                                $record->update($payload);
                                $updated++;
                            }

                            Notification::make()
                                ->title(__(':count lamaran berhasil diperbarui.', ['count' => $updated]))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function isRecordBlacklisted(Lamaran $record): bool
    {
        $index = request()->attributes->get('donlim_active_blacklist_index');

        if (! is_array($index)) {
            $niks = [];
            $emails = [];
            $hps = [];

            foreach (Blacklist::query()->active()->get(['nik', 'email', 'no_hp']) as $entry) {
                $nik = trim((string) $entry->nik);
                if ($nik !== '') {
                    $niks[$nik] = true;
                }
                $email = strtolower(trim((string) $entry->email));
                if ($email !== '') {
                    $emails[$email] = true;
                }
                $hp = preg_replace('/\D/', '', (string) $entry->no_hp) ?? '';
                if (strlen($hp) >= 9) {
                    $hps[$hp] = true;
                }
            }

            $index = ['niks' => $niks, 'emails' => $emails, 'hps' => $hps];
            request()->attributes->set('donlim_active_blacklist_index', $index);
        }

        $cleanNik = trim((string) $record->nik);
        if ($cleanNik !== '' && isset($index['niks'][$cleanNik])) {
            return true;
        }

        $cleanEmail = strtolower(trim((string) $record->email));
        if ($cleanEmail !== '' && isset($index['emails'][$cleanEmail])) {
            return true;
        }

        $cleanHp = preg_replace('/\D/', '', (string) $record->no_hp) ?? '';
        if (strlen($cleanHp) >= 9 && isset($index['hps'][$cleanHp])) {
            return true;
        }

        return false;
    }
}
