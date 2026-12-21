<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\AdminNotificationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Lamaran extends Model
{
    use AuditsChanges, HasFactory, SoftDeletes;

    protected $table = 'lamarans';

    protected $fillable = [
        'kode_registrasi',
        'lowongan_id',
        'recruitment_source_id',
        'sumber_rekrutmen',
        'pic_user_id',
        'posisi',
        'nama_lengkap',
        'nik',
        'no_hp',
        'email',
        'domisili',
        'pendidikan',
        'pengalaman',
        'cv_path',
        'status',
        'catatan_hr',
    ];

    protected $appends = [
        'cv_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (Lamaran $lamaran): void {
            if (blank($lamaran->kode_registrasi)) {
                $date = now('Asia/Jakarta')->format('Ymd');
                do {
                    $code = 'DLM-'.$date.'-'.strtoupper(Str::random(5));
                } while (self::where('kode_registrasi', $code)->exists());

                $lamaran->kode_registrasi = $code;
            }

            if (blank($lamaran->status)) {
                $lamaran->status = 'submitted';
            }
        });

        static::created(function (Lamaran $lamaran): void {
            AdminNotificationService::notifyNewLamaran($lamaran);
        });

        static::saved(function (Lamaran $lamaran): void {
            if (! in_array($lamaran->status, ['mcu', 'accepted'], true)) {
                return;
            }

            if (! $lamaran->wasRecentlyCreated && ! $lamaran->wasChanged('status')) {
                return;
            }

            $kandidat = Kandidat::query()
                ->with('user')
                ->where(function ($q) use ($lamaran): void {
                    if (filled($lamaran->nik)) {
                        $q->where('nik', trim((string) $lamaran->nik));
                    }
                    if (filled($lamaran->email)) {
                        $email = strtolower(trim((string) $lamaran->email));
                        $q->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$email]));
                    }
                })
                ->first();

            $kandidat?->syncToPemberkasan($lamaran);

            if (in_array($lamaran->status, ['accepted', 'onboarding'], true)) {
                $karyawan = $lamaran->syncToKaryawan($kandidat);
                $lamaran->ensureOnboardingExists($karyawan);
            }
        });

        static::deleting(function (Lamaran $lamaran): void {
            if ($lamaran->isForceDeleting() && $lamaran->cv_path && Storage::disk('public')->exists($lamaran->cv_path)) {
                Storage::disk('public')->delete($lamaran->cv_path);
            }
        });
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class);
    }

    public function recruitmentSource(): BelongsTo
    {
        return $this->belongsTo(RecruitmentSource::class, 'recruitment_source_id');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class, 'lamaran_id');
    }

    public function offerings(): HasMany
    {
        return $this->hasMany(Offering::class, 'lamaran_id');
    }

    public function latestOffering(): HasOne
    {
        return $this->hasOne(Offering::class, 'lamaran_id')->latestOfMany('id');
    }

    public function onboarding(): HasOne
    {
        return $this->hasOne(Onboarding::class, 'lamaran_id');
    }

    public function ensureOnboardingExists(Karyawan $karyawan): Onboarding
    {
        return Onboarding::firstOrCreate(
            ['lamaran_id' => $this->id],
            [
                'karyawan_id' => $karyawan->id,
                'offering_id' => $this->latestOffering?->id,
                'nama_karyawan' => $this->nama_lengkap ?: ($karyawan->user?->name ?? 'Karyawan Baru'),
                'posisi' => $this->posisi ?: $karyawan->posisi,
                'tanggal_mulai' => $this->latestOffering?->tanggal_mulai_kerja ?? now('Asia/Jakarta')->toDateString(),
                'pic_user_id' => $this->pic_user_id,
                'status' => 'belum_mulai',
            ]
        );
    }

    public function getCvUrlAttribute(): ?string
    {
        return $this->cv_path ? Storage::disk('public')->url($this->cv_path) : null;
    }

    public function syncToKaryawan(?Kandidat $kandidat = null): Karyawan
    {
        $user = $kandidat?->user;

        if (! $user && filled($this->email)) {
            $email = strtolower(trim((string) $this->email));
            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();
        }

        if (! $user) {
            $email = filled($this->email)
                ? strtolower(trim((string) $this->email))
                : 'karyawan.' . Str::lower(Str::random(8)) . '@donlim.local';

            $user = User::create([
                'name' => $this->nama_lengkap ?: 'Karyawan Baru',
                'email' => $email,
                'password' => Hash::make(Str::random(16)),
            ]);
        }

        $existing = Karyawan::query()->where('user_id', $user->id)->first();
        if ($existing) {
            return $existing;
        }

        $this->loadMissing('lowongan.posisi');

        $prefix = 'KRY' . now('Asia/Jakarta')->format('ym');
        do {
            $nik = $prefix . str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        } while (Karyawan::query()->where('nik', $nik)->exists());

        $karyawan = Karyawan::create([
            'user_id' => $user->id,
            'nik' => $nik,
            'posisi' => $this->lowongan?->posisi?->nama ?: ($this->posisi ?: 'Karyawan Baru'),
            'departemen_id' => $this->lowongan?->departemen_id,
            'role' => 'karyawan',
        ]);

        $karyawan->syncUserRole();

        return $karyawan;
    }
}
