<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Psikotes extends Model
{
    use AuditsChanges, HasFactory;

    protected $table = 'psikotes';

    protected $fillable = [
        'nama_ujian',
        'tipe_ujian',
        'modules',
        'durasi_menit',
        'jenis',
        'departemen_id',
        'posisi',
        'karyawan_id',
        'kraepelin_config',
        'paket_config',
        'butir_soal',
    ];

    protected $casts = [
        'durasi_menit' => 'integer',
        'modules' => 'array',
        'kraepelin_config' => 'array',
        'paket_config' => 'array',
        'butir_soal' => 'array',
    ];

    /**
     * @return list<string>
     */
    public function activeModules(): array
    {
        if (is_array($this->modules) && count($this->modules) > 0) {
            return array_values($this->modules);
        }

        return [$this->tipe_ujian ?: 'standar'];
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }
}
