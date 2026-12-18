<?php

namespace App\Filament\Resources\Interviews;

use App\Filament\Resources\Interviews\Pages\CreateInterview;
use App\Filament\Resources\Interviews\Pages\EditInterview;
use App\Filament\Resources\Interviews\Pages\ListInterviews;
use App\Models\Interview;
use App\Models\Lamaran;
use App\Models\User;
use App\Services\CandidateEmailService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class InterviewResource extends Resource
{
    protected static ?string $model = Interview::class;

    protected static ?string $slug = 'interviews';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Interview');
    }

    public static function getModelLabel(): string
    {
        return __('Interview');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Jadwal Interview'))
                ->columns(2)
                ->schema([
                    Select::make('lamaran_id')
                        ->label(__('Kandidat / Lamaran'))
                        ->options(fn () => Lamaran::latest('id')->get()->mapWithKeys(fn (Lamaran $l) => [
                            $l->id => "{$l->nama_lengkap} — {$l->posisi} ({$l->kode_registrasi})",
                        ])->all())
                        ->required()
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->columnSpanFull(),
                    Select::make('interviewer_user_id')
                        ->label(__('Interviewer'))
                        ->placeholder(__('Pilih'))
                        ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->required(),
                    Select::make('tahap')
                        ->label(__('Jenis'))
                        ->options([
                            'HR Interview' => 'HR Interview',
                            'User Interview' => 'User Interview',
                            'Manajer / Direksi Interview' => 'Manajer / Direksi Interview',
                            'Final Interview' => 'Final Interview',
                        ])
                        ->default('HR Interview')
                        ->native(false)
                        ->required(),
                    DateTimePicker::make('scheduled_at')
                        ->label(__('Tanggal dan waktu'))
                        ->seconds(false)
                        ->required(),
                    TextInput::make('location_or_link')
                        ->label(__('Meeting link'))
                        ->placeholder('https://meet.google.com/... atau lokasi ruangan')
                        ->maxLength(255),
                    Textarea::make('catatan')
                        ->label(__('Catatan'))
                        ->rows(3),
                    Textarea::make('rekomendasi')
                        ->label(__('Rekomendasi'))
                        ->rows(3),
                    Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'SCHEDULED' => 'SCHEDULED',
                            'COMPLETED' => 'COMPLETED',
                            'RESCHEDULED' => 'RESCHEDULED',
                            'NO SHOW' => 'NO SHOW',
                            'CANCELLED' => 'CANCELLED',
                        ])
                        ->default('SCHEDULED')
                        ->native(false)
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['lamaran', 'interviewer']))
            ->columns([
                TextColumn::make('lamaran.nama_lengkap')
                    ->label(__('Kandidat / Lamaran'))
                    ->weight('bold')
                    ->description(fn (Interview $r): ?string => $r->lamaran?->posisi)
                    ->searchable(),
                TextColumn::make('interviewer_display')
                    ->label(__('Interviewer'))
                    ->state(fn (Interview $r): string => $r->displayInterviewer()),
                TextColumn::make('tahap')
                    ->label(__('Jenis'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'hr' => 'HR Interview',
                        'user' => 'User Interview',
                        'direksi' => 'Manajer / Direksi Interview',
                        'final' => 'Final Interview',
                        default => (string) ($state ?? '-'),
                    })
                    ->color('info'),
                TextColumn::make('scheduled_at')
                    ->label(__('Tanggal dan waktu'))
                    ->dateTime('d M Y, H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('location_or_link')
                    ->label(__('Meeting link'))
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('catatan')
                    ->label(__('Catatan'))
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('rekomendasi')
                    ->label(__('Rekomendasi'))
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) ($state ?? '-')))
                    ->color(fn (?string $state): string => match (strtoupper((string) ($state ?? ''))) {
                        'COMPLETED', 'SELESAI' => 'success',
                        'SCHEDULED', 'TERJADWAL' => 'info',
                        'RESCHEDULED', 'DIJADWAL_ULANG' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->defaultSort('scheduled_at', 'desc')
            ->filters([
                SelectFilter::make('tahap')
                    ->label(__('Jenis'))
                    ->options([
                        'HR Interview' => 'HR Interview',
                        'User Interview' => 'User Interview',
                        'Manajer / Direksi Interview' => 'Manajer / Direksi Interview',
                        'Final Interview' => 'Final Interview',
                    ]),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'SCHEDULED' => 'SCHEDULED',
                        'COMPLETED' => 'COMPLETED',
                        'RESCHEDULED' => 'RESCHEDULED',
                        'NO SHOW' => 'NO SHOW',
                        'CANCELLED' => 'CANCELLED',
                    ]),
            ])
            ->recordActions([
                Action::make('sendInterviewEmail')
                    ->label(__('Kirim Email'))
                    ->icon('heroicon-o-envelope')
                    ->color('primary')
                    ->visible(fn (Interview $record): bool => filter_var((string) $record->lamaran?->email, FILTER_VALIDATE_EMAIL) !== false)
                    ->modalHeading(fn (Interview $record): string => __('Kirim Email Undangan ke :name', [
                        'name' => $record->lamaran?->nama_lengkap ?? 'Kandidat',
                    ]))
                    ->form(function (Interview $record): array {
                        $defaults = CandidateEmailService::defaultForInterview($record);

                        return [
                            TextInput::make('subject')
                                ->label(__('Subjek Email'))
                                ->default($defaults['subject'])
                                ->maxLength(200)
                                ->required(),
                            Textarea::make('message')
                                ->label(__('Isi Email'))
                                ->default($defaults['body'])
                                ->rows(9)
                                ->required(),
                        ];
                    })
                    ->action(function (Interview $record, array $data): void {
                        $lamaran = $record->lamaran;
                        $link = (string) ($record->location_or_link ?? '');
                        $actionUrl = filter_var($link, FILTER_VALIDATE_URL) ? $link : null;

                        $res = app(CandidateEmailService::class)->sendSingle(
                            email: (string) ($lamaran?->email ?? ''),
                            name: (string) ($lamaran?->nama_lengkap ?: 'Kandidat'),
                            subject: (string) $data['subject'],
                            body: (string) $data['message'],
                            event: 'interview_email',
                            actionUrl: $actionUrl,
                            actionLabel: $actionUrl ? 'Buka Link Meeting' : null,
                        );

                        if ($res['ok']) {
                            Notification::make()
                                ->title(__('Email undangan interview terkirim ke :email', ['email' => $lamaran?->email]))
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
                    BulkAction::make('broadcastInterviewEmail')
                        ->label(__('Broadcast Email'))
                        ->icon('heroicon-o-megaphone')
                        ->color('info')
                        ->modalHeading(__('Broadcast Email ke Peserta Interview Terpilih'))
                        ->modalDescription(__('Gunakan variabel {nama}, {posisi}, {jenis}, {tanggal}, {meeting_link}, atau {catatan} untuk personalisasi otomatis.'))
                        ->form([
                            Select::make('template')
                                ->label(__('Template Email'))
                                ->options(CandidateEmailService::interviewTemplateOptions())
                                ->default('interview_invitation')
                                ->live()
                                ->afterStateUpdated(function ($state, Set $set): void {
                                    $tpl = CandidateEmailService::templateContent((string) $state);
                                    $set('subject', $tpl['subject']);
                                    $set('message', $tpl['body']);
                                })
                                ->required(),
                            TextInput::make('subject')
                                ->label(__('Subjek Email'))
                                ->default(fn (): string => CandidateEmailService::templateContent('interview_invitation')['subject'])
                                ->maxLength(200)
                                ->required(),
                            Textarea::make('message')
                                ->label(__('Isi Pesan Email'))
                                ->default(fn (): string => CandidateEmailService::templateContent('interview_invitation')['body'])
                                ->helperText(__('Placeholder tersedia: {nama}, {posisi}, {jenis}, {tanggal}, {meeting_link}, {catatan}'))
                                ->rows(9)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data): void {
                            $records->loadMissing('lamaran.lowongan');

                            $summary = app(CandidateEmailService::class)->sendBroadcast(
                                records: $records,
                                resolver: function (Interview $r): array {
                                    $link = (string) ($r->location_or_link ?? '');
                                    $actionUrl = filter_var($link, FILTER_VALIDATE_URL) ? $link : null;

                                    return [
                                        'email' => $r->lamaran?->email,
                                        'name' => (string) ($r->lamaran?->nama_lengkap ?: 'Kandidat'),
                                        'vars' => CandidateEmailService::interviewPlaceholders($r),
                                        'actionUrl' => $actionUrl,
                                        'actionLabel' => $actionUrl ? 'Buka Link Meeting' : null,
                                    ];
                                },
                                subjectTemplate: (string) $data['subject'],
                                bodyTemplate: (string) $data['message'],
                                event: 'interview_broadcast_' . ($data['template'] ?? 'custom'),
                            );

                            $notif = Notification::make()
                                ->title(__('Broadcast Email Interview Selesai'))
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInterviews::route('/'),
            'create' => CreateInterview::route('/create'),
            'edit' => EditInterview::route('/{record}/edit'),
        ];
    }
}
