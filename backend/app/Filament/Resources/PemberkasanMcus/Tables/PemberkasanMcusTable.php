<?php

namespace App\Filament\Resources\PemberkasanMcus\Tables;

use App\Filament\Resources\Lamarans\Schemas\LamaranForm;
use App\Filament\Resources\PemberkasanMcus\Schemas\PemberkasanMcuForm;
use App\Models\Blacklist;
use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Support\PublicFileHelper;
use App\Support\WhatsAppHelper;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

class PemberkasanMcusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_lengkap')
                    ->label(fn () => __('Kandidat'))
                    ->description(fn (PemberkasanMcu $record): string => "NIK: {$record->nik} • {$record->no_hp}")
                    ->searchable(['nama_lengkap', 'nik', 'no_hp'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('berkas_diunggah')
                    ->label(fn () => __('Berkas Diunggah'))
                    ->state('files')
                    ->disabledClick()
                    ->html()
                    ->formatStateUsing(function (PemberkasanMcu $record): HtmlString {
                        $files = [
                            'CV' => $record->cv_path,
                            'Surat Lamaran' => $record->surat_lamaran_path,
                            'KTP' => $record->ktp_path,
                            'KK' => $record->kk_path,
                            'Ijazah' => $record->ijazah_path,
                            'Foto' => $record->pas_foto_path,
                            'SKCK' => $record->skck_path,
                            'NPWP/BPJS' => $record->npwp_bpjs_path,
                            'MCU' => $record->mcu_file_path,
                        ];

                        $links = [];
                        foreach ($files as $label => $path) {
                            if (filled($path)) {
                                $links[] = PublicFileHelper::badgeHtml($label, (string) $path);
                            }
                        }

                        if ($links === []) {
                            return new HtmlString(
                                '<span class="doc-badge-empty">'
                                . e(__('Belum ada berkas'))
                                . '</span>'
                            );
                        }

                        return new HtmlString('<div style="display:flex;flex-wrap:nowrap;align-items:center;gap:6px;white-space:nowrap;">' . implode('', $links) . '</div>');
                    }),
                ViewColumn::make('status_verifikasi_hr')
                    ->label(fn () => __('Status Verifikasi'))
                    ->disabledClick()
                    ->view('filament.tables.inline-status', [
                        'field' => 'status_verifikasi_hr',
                        'noteField' => 'catatan_hr',
                        'options' => PemberkasanMcuForm::verifikasiOptions(),
                        'tones' => [
                            'verified' => 'success',
                            'revisi' => 'danger',
                            'pending' => 'warning',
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
                TextColumn::make('submitted_at')
                    ->label(fn () => __('Dikirim'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status_verifikasi_hr')
                    ->label(fn () => __('Status Verifikasi'))
                    ->options(PemberkasanMcuForm::verifikasiOptions()),
            ])
            ->recordActions([
                Action::make('view')
                    ->label(fn () => __('Lihat'))
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (PemberkasanMcu $record): string => __('Detail Pemberkasan & MCU: :name', ['name' => $record->nama_lengkap]))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(fn () => __('Tutup'))
                    ->modalContent(function (PemberkasanMcu $record) {
                        $record->loadMissing('lamaran');
                        $kandidat = filled($record->nik)
                            ? Kandidat::with('user')->where('nik', $record->nik)->first()
                            : null;
                        $blacklist = $kandidat ? Blacklist::findActiveForKandidat($kandidat) : null;

                        $docMap = [
                            'cv' => ['label' => 'CV / Daftar Riwayat Hidup', 'col' => 'cv_path'],
                            'surat_lamaran' => ['label' => 'Surat Lamaran', 'col' => 'surat_lamaran_path'],
                            'ktp' => ['label' => 'KTP', 'col' => 'ktp_path'],
                            'kk' => ['label' => 'Kartu Keluarga (KK)', 'col' => 'kk_path'],
                            'ijazah' => ['label' => 'Ijazah Terakhir', 'col' => 'ijazah_path'],
                            'pas_foto' => ['label' => 'Pas Foto', 'col' => 'pas_foto_path'],
                            'skck' => ['label' => 'SKCK', 'col' => 'skck_path'],
                            'npwp_bpjs' => ['label' => 'NPWP / BPJS', 'col' => 'npwp_bpjs_path'],
                            'mcu_file' => ['label' => 'Hasil / Berkas MCU', 'col' => 'mcu_file_path'],
                        ];

                        $documents = [];
                        foreach ($docMap as $key => $meta) {
                            $path = $record->{$meta['col']};
                            $url = filled($path) ? Storage::disk('public')->url($path) : null;
                            $ext = $path ? strtolower(pathinfo((string) $path, PATHINFO_EXTENSION)) : '';
                            $documents[] = [
                                'key' => $key,
                                'label' => $meta['label'],
                                'url' => $url,
                                'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
                            ];
                        }

                        $lamarans = Lamaran::query()
                            ->where(function ($q) use ($record, $kandidat): void {
                                if (filled($record->nik)) {
                                    $q->where('nik', $record->nik);
                                }
                                if ($record->lamaran_id) {
                                    $q->orWhere('id', $record->lamaran_id);
                                }
                                if (filled($kandidat?->user?->email)) {
                                    $q->orWhere('email', $kandidat->user->email);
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

                        $verifikasiStatus = (string) ($record->status_verifikasi_hr ?? 'pending');
                        $payload = [
                            'locale' => app()->getLocale(),
                            'default_tab' => 'documents',
                            'name' => $record->nama_lengkap ?? '-',
                            'email' => $kandidat?->user?->email ?? ($record->lamaran?->email ?? '-'),
                            'nik' => $record->nik ?? '-',
                            'no_hp' => $record->no_hp ?? '-',
                            'wa_url' => WhatsAppHelper::buildUrl($record->no_hp, 'Halo ' . ($record->nama_lengkap ?? '') . ', kami dari Tim HR PT Donlim Technology Indonesia.'),
                            'domisili' => $kandidat?->domisili ?? ($record->lamaran?->domisili ?? '-'),
                            'pendidikan' => $kandidat?->pendidikan ?? ($record->lamaran?->pendidikan ?? '-'),
                            'pengalaman' => $kandidat?->pengalaman ?? '',
                            'keterangan_berkas' => $record->keterangan_pemberkasan ?? '',
                            'photo_url' => filled($record->pas_foto_path) ? Storage::disk('public')->url($record->pas_foto_path) : null,
                            'created_at' => $record->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') ?? '-',
                            'blacklist' => $blacklist ? [
                                'kategori' => Blacklist::kategoriOptions()[$blacklist->kategori] ?? $blacklist->kategori,
                                'tipe' => Blacklist::tipeOptions()[$blacklist->tipe] ?? $blacklist->tipe,
                                'alasan' => $blacklist->alasan,
                            ] : null,
                            'verifikasi' => [
                                'status' => $verifikasiStatus,
                                'status_label' => PemberkasanMcuForm::verifikasiOptions()[$verifikasiStatus] ?? $verifikasiStatus,
                                'catatan_hr' => $record->catatan_hr,
                                'submitted_at' => $record->submitted_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                            ],
                            'documents' => $documents,
                            'lamarans' => $lamarans,
                        ];

                        return view('filament.kandidats.view-modal', ['payload' => $payload]);
                    }),
                Action::make('uploadMcu')
                    ->label(fn () => __('Upload MCU'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->visible(fn (): bool => (auth()->user()?->can('verify_pemberkasan_mcus') ?? false)
                        && ! (auth()->user()?->can('edit_pemberkasan_mcus') ?? false))
                    ->modalHeading(fn (PemberkasanMcu $record): string => __('Upload MCU: :name', ['name' => $record->nama_lengkap]))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(fn () => __('Simpan'))
                    ->fillForm(fn (PemberkasanMcu $record): array => [
                        'mcu_file_path' => $record->mcu_file_path,
                    ])
                    ->form([
                        FileUpload::make('mcu_file_path')
                            ->label(fn () => __('Hasil / Berkas MCU'))
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable(),
                    ])
                    ->action(function (PemberkasanMcu $record, array $data): void {
                        Gate::authorize('update', $record);

                        $record->update([
                            'mcu_file_path' => $data['mcu_file_path'] ?? null,
                        ]);

                        Notification::make()
                            ->title(__('Berkas MCU berhasil disimpan.'))
                            ->success()
                            ->send();
                    }),
                EditAction::make()
                    ->visible(fn (): bool => auth()->user()?->can('edit_pemberkasan_mcus') ?? false),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
