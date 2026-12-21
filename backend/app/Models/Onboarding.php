<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Onboarding extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $fillable = [
        'karyawan_id',
        'lamaran_id',
        'offering_id',
        'nama_karyawan',
        'posisi',
        'tanggal_mulai',
        'pic_user_id',
        'status',
        'progress_percent',
        'catatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'progress_percent' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Onboarding $onboarding): void {
            if (! $onboarding->status) {
                $onboarding->status = 'belum_mulai';
            }
        });

        static::saving(function (Onboarding $onboarding): void {
            if ($onboarding->lamaran_id) {
                $lamaran = Lamaran::find($onboarding->lamaran_id);
                if ($lamaran) {
                    if (blank($onboarding->nama_karyawan)) {
                        $onboarding->nama_karyawan = $lamaran->nama_lengkap;
                    }
                    if (blank($onboarding->posisi)) {
                        $onboarding->posisi = $lamaran->posisi;
                    }
                }
            }

            $status = $onboarding->status ?: 'belum_mulai';
            $onboarding->status = $status;
            $onboarding->progress_percent = match ($status) {
                'selesai' => 100,
                'berjalan' => 50,
                default => 0,
            };
        });
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(Offering::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }
}
