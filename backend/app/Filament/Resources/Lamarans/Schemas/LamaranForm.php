<?php

namespace App\Filament\Resources\Lamarans\Schemas;

use App\Models\Lowongan;
use App\Models\RecruitmentSource;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LamaranForm
{
    public static function statusOptions(): array
    {
        return [
            'submitted' => __('Submitted'),
            'screening' => __('Screening'),
            'psikotes' => __('Psikotes'),
            'interview' => __('Interview'),
            'mcu' => __('MCU'),
            'offering' => __('Offering'),
            'onboarding' => __('Onboarding'),
            'accepted' => __('Accepted (Diterima)'),
            'rejected' => __('Rejected (Ditolak)'),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Data Pelamar & Posisi'))
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kode_registrasi')
                            ->label(fn () => __('Kode Registrasi'))
                            ->placeholder(__('Otomatis di-generate jika dikosongkan'))
                            ->disabled(fn (string $operation): bool => $operation === 'edit')
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Select::make('lowongan_id')
                            ->label(fn () => __('Lowongan'))
                            ->options(fn () => Lowongan::orderByDesc('id')->pluck('judul', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                if ($state && blank($get('posisi'))) {
                                    $judul = Lowongan::whereKey($state)->value('judul');
                                    if ($judul) {
                                        $set('posisi', $judul);
                                    }
                                }
                            }),
                        TextInput::make('posisi')
                            ->label(fn () => __('Posisi Dilamar'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('nama_lengkap')
                            ->label(fn () => __('Nama Lengkap'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('nik')
                            ->label('NIK (KTP)')
                            ->required()
                            ->length(16)
                            ->maxLength(16),
                        TextInput::make('no_hp')
                            ->label(fn () => __('No. HP / WhatsApp'))
                            ->tel()
                            ->required()
                            ->maxLength(50),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(255),
                        TextInput::make('domisili')
                            ->label(fn () => __('Domisili'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('pendidikan')
                            ->label(fn () => __('Pendidikan Terakhir'))
                            ->placeholder('SMA/SMK / D3 / S1')
                            ->required()
                            ->maxLength(150),
                        FileUpload::make('cv_path')
                            ->label(fn () => __('File CV (PDF, maks 2MB)'))
                            ->disk('public')
                            ->directory('cv')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(2048)
                            ->downloadable()
                            ->openable(),
                        Textarea::make('pengalaman')
                            ->label(fn () => __('Pengalaman Kerja'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Status Seleksi & Catatan HR'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label(fn () => __('Status Seleksi'))
                            ->options(self::statusOptions())
                            ->default('submitted')
                            ->native(false)
                            ->required(),
                        Select::make('pic_user_id')
                            ->label(fn () => __('PIC Rekrutmen'))
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('recruitment_source_id')
                            ->label(fn () => __('Sumber Rekrutmen'))
                            ->options(fn () => RecruitmentSource::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (?string $state, callable $set): void {
                                if ($state) {
                                    $name = RecruitmentSource::whereKey($state)->value('name');
                                    if ($name) {
                                        $set('sumber_rekrutmen', $name);
                                    }
                                }
                            }),
                        TextInput::make('sumber_rekrutmen')
                            ->label(fn () => __('Keterangan Sumber'))
                            ->placeholder('Website Karir / LinkedIn / Referral...')
                            ->maxLength(120),
                        Textarea::make('catatan_hr')
                            ->label(fn () => __('Catatan HR'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
