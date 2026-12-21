<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HasilPsikotes extends Model
{
    use AuditsChanges, HasFactory, SoftDeletes;

    public const PASSING_GRADE = 70.0;

    protected $table = 'hasil_psikotes';

    protected $fillable = [
        'psikotes_id',
        'token_ujian',
        'nama_peserta',
        'nik',
        'posisi',
        'nilai_otomatis',
        'nilai_manual',
        'nilai',
        'status',
        'catatan_hr',
        'kraepelin_summary',
        'hasil_disc',
        'hasil_grafis',
        'detail_jawaban',
        'waktu_selesai',
    ];

    protected $casts = [
        'nilai_otomatis' => 'decimal:2',
        'nilai_manual' => 'decimal:2',
        'nilai' => 'decimal:2',
        'kraepelin_summary' => 'array',
        'hasil_disc' => 'array',
        'hasil_grafis' => 'array',
        'detail_jawaban' => 'array',
        'waktu_selesai' => 'datetime',
    ];

    public function psikotes(): BelongsTo
    {
        return $this->belongsTo(Psikotes::class, 'psikotes_id');
    }

    /**
     * Tentukan status otomatis berdasarkan nilai akhir dan passing grade (70).
     */
    public static function resolveStatusFromScore(?float $nilai, bool $hasPendingManual = false): string
    {
        if ($hasPendingManual) {
            return 'Menunggu Penilaian';
        }

        if ($nilai === null) {
            return 'Menunggu Penilaian';
        }

        return $nilai >= self::PASSING_GRADE ? 'Lulus' : 'Tidak Lulus';
    }

    /**
     * Hitung nilai otomatis untuk paket Psikotes (Kraepelin maupun Standar: PG, PG Kompleks, Benar/Salah, Uraian).
     *
     * @param  array<int|string, mixed>  $jawaban
     * @param  array<string, mixed>|null  $kraepelinResult
     * @return array{
     *     nilai_otomatis: float,
     *     nilai_manual: float,
     *     nilai: float,
     *     status: string,
     *     terjawab: int,
     *     has_manual: bool,
     *     kraepelin_summary: ?array<string, mixed>,
     *     detail_jawaban: array<int, array<string, mixed>>,
     *     catatan_auto: ?string
     * }
     */
    public static function evaluateAnswers(Psikotes $psikotes, array $jawaban, ?array $kraepelinResult = null): array
    {
        $activeModules = method_exists($psikotes, 'activeModules')
            ? $psikotes->activeModules()
            : [$psikotes->tipe_ujian ?? Ujian::TIPE_STANDAR];

        $hasKraepelin = $kraepelinResult !== null && ($psikotes->tipe_ujian === Ujian::TIPE_KRAEPELIN || in_array(Ujian::TIPE_KRAEPELIN, $activeModules, true));
        $kraepelinSummary = null;
        $kraepelinScore = null;
        $kraepelinTerjawab = 0;
        $catatanAuto = null;

        if ($hasKraepelin) {
            $kraepelinTerjawab = (int) ($kraepelinResult['total_dijawab'] ?? 0);
            $benar = (int) ($kraepelinResult['total_benar'] ?? 0);
            $salah = (int) ($kraepelinResult['total_salah'] ?? 0);
            $akurasi = $kraepelinTerjawab > 0
                ? round(($benar / $kraepelinTerjawab) * 100, 2)
                : round((float) ($kraepelinResult['akurasi'] ?? 0), 2);
            $akurasi = min(100.0, max(0.0, $akurasi));
            $rata = round((float) ($kraepelinResult['rata_rata_per_kolom'] ?? 0), 2);

            $kraepelinSummary = [
                'total_dijawab' => $kraepelinTerjawab,
                'total_benar' => $benar,
                'total_salah' => $salah,
                'akurasi' => $akurasi,
                'rata_rata_per_kolom' => $rata,
                'per_kolom' => is_array($kraepelinResult['per_kolom'] ?? null) ? $kraepelinResult['per_kolom'] : [],
            ];
            $kraepelinScore = $akurasi;
            $catatanAuto = "Kraepelin: Dijawab {$kraepelinTerjawab}, Benar {$benar}, Salah {$salah}, Akurasi {$akurasi}%, Rata-rata {$rata}/kolom.";

            if (! in_array(Ujian::TIPE_STANDAR, $activeModules, true) && empty($psikotes->butir_soal)) {
                return [
                    'nilai_otomatis' => $akurasi,
                    'nilai_manual' => 0.0,
                    'nilai' => $akurasi,
                    'status' => self::resolveStatusFromScore($akurasi, false),
                    'terjawab' => $kraepelinTerjawab,
                    'has_manual' => false,
                    'kraepelin_summary' => $kraepelinSummary,
                    'detail_jawaban' => [],
                    'catatan_auto' => $catatanAuto,
                ];
            }
        }

        $butirSoals = is_array($psikotes->butir_soal) ? array_values($psikotes->butir_soal) : [];
        $totalBobot = 0.0;
        foreach ($butirSoals as $soal) {
            if (is_array($soal)) {
                $totalBobot += max(0.0, (float) ($soal['bobot'] ?? 10));
            }
        }
        if ($totalBobot <= 0 && count($butirSoals) > 0) {
            $totalBobot = count($butirSoals) * 10.0;
        }

        $skorAutoMentah = 0.0;
        $terjawab = 0;
        $hasManual = false;
        $detailJawaban = [];

        foreach ($butirSoals as $idx => $soal) {
            if (! is_array($soal)) {
                continue;
            }

            $soalId = (int) ($soal['soal_id'] ?? $soal['id'] ?? ($idx + 1));
            $tipe = (string) ($soal['tipe'] ?? 'pg');
            $bobot = (float) ($soal['bobot'] ?? 10);
            $ans = $jawaban[$soalId] ?? $jawaban[(string) $soalId] ?? null;

            $isAnswered = $ans !== null && $ans !== '' && $ans !== [];
            if ($isAnswered) {
                $terjawab++;
            }

            $benar = null;
            $skorMentah = null;

            if ($tipe === 'pg') {
                $kunciIdx = isset($soal['jawaban_index']) ? (int) $soal['jawaban_index'] : -1;
                $benar = $isAnswered && is_numeric($ans) && (int) $ans === $kunciIdx;
                $skorMentah = $benar ? $bobot : 0.0;
                $skorAutoMentah += $skorMentah;
            } elseif ($tipe === 'pg_kompleks') {
                $kunciArr = is_array($soal['kunci_ganda'] ?? null)
                    ? array_values(array_map('intval', $soal['kunci_ganda']))
                    : (json_decode((string) ($soal['kunci'] ?? '[]'), true) ?: []);
                sort($kunciArr);

                $ansArr = is_array($ans)
                    ? array_values(array_map('intval', $ans))
                    : (is_string($ans) ? (json_decode($ans, true) ?: []) : []);
                sort($ansArr);

                $benar = $kunciArr !== [] && $kunciArr === $ansArr;
                $skorMentah = $benar ? $bobot : 0.0;
                $skorAutoMentah += $skorMentah;
            } elseif ($tipe === 'bs') {
                $kunciBs = trim(strtolower((string) ($soal['jawaban_singkat'] ?? '')));
                $ansBs = trim(strtolower((string) $ans));
                $benar = $ansBs !== '' && $kunciBs !== '' && $ansBs === $kunciBs;
                $skorMentah = $benar ? $bobot : 0.0;
                $skorAutoMentah += $skorMentah;
            } else {
                $hasManual = true;
            }

            $detailJawaban[] = [
                'soal_id' => $soalId,
                'urutan' => $idx + 1,
                'tipe' => $tipe,
                'pertanyaan' => (string) ($soal['pertanyaan'] ?? ''),
                'opsi' => is_array($soal['opsi'] ?? null) ? array_values($soal['opsi']) : [],
                'bobot' => $bobot,
                'jawaban' => $ans,
                'benar' => $benar,
                'skor' => $skorMentah,
            ];
        }

        $standarScore = $totalBobot > 0
            ? min(100.0, round(($skorAutoMentah / $totalBobot) * 100, 2))
            : 0.0;

        if ($kraepelinScore !== null && $totalBobot > 0) {
            $nilaiOtomatis = round(($standarScore + $kraepelinScore) / 2, 2);
        } elseif ($kraepelinScore !== null) {
            $nilaiOtomatis = $kraepelinScore;
        } else {
            $nilaiOtomatis = $standarScore;
        }

        return [
            'nilai_otomatis' => $nilaiOtomatis,
            'nilai_manual' => 0.0,
            'nilai' => $nilaiOtomatis,
            'status' => self::resolveStatusFromScore($nilaiOtomatis, $hasManual),
            'terjawab' => $terjawab + $kraepelinTerjawab,
            'has_manual' => $hasManual,
            'kraepelin_summary' => $kraepelinSummary,
            'detail_jawaban' => $detailJawaban,
            'catatan_auto' => $catatanAuto,
        ];
    }

    /**
     * Hitung ulang nilai otomatis, nilai akhir, dan status dari data tersimpan (Kraepelin / detail_jawaban).
     */
    public function recalculateScore(): void
    {
        $psikotes = $this->psikotes;

        // 1. Jika ada rekap Kraepelin, hitung akurasi otomatis
        if (is_array($this->kraepelin_summary) && $this->kraepelin_summary !== []) {
            $dijawab = (int) ($this->kraepelin_summary['total_dijawab'] ?? 0);
            $benar = (int) ($this->kraepelin_summary['total_benar'] ?? 0);
            $akurasi = $dijawab > 0
                ? round(($benar / $dijawab) * 100, 2)
                : round((float) ($this->kraepelin_summary['akurasi'] ?? 0), 2);
            $akurasi = min(100.0, max(0.0, $akurasi));

            $this->update([
                'nilai_otomatis' => $akurasi,
                'nilai_manual' => 0,
                'nilai' => $akurasi,
                'status' => self::resolveStatusFromScore($akurasi, false),
            ]);

            return;
        }

        // 2. Jika ada detail jawaban & paket psikotes, hitung ulang soal objektif + manual
        if ($psikotes && is_array($this->detail_jawaban) && $this->detail_jawaban !== []) {
            $jawabanMap = [];
            $existingManualScores = [];
            foreach ($this->detail_jawaban as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $sid = (int) ($row['soal_id'] ?? 0);
                if ($sid > 0) {
                    $jawabanMap[$sid] = $row['jawaban'] ?? null;
                    if (($row['tipe'] ?? '') === 'ur' && isset($row['skor']) && is_numeric($row['skor'])) {
                        $existingManualScores[$sid] = (float) $row['skor'];
                    }
                }
            }

            $eval = self::evaluateAnswers($psikotes, $jawabanMap);
            $butirSoals = is_array($psikotes->butir_soal) ? array_values($psikotes->butir_soal) : [];
            $totalBobot = 0.0;
            foreach ($butirSoals as $s) {
                if (is_array($s)) {
                    $totalBobot += max(0.0, (float) ($s['bobot'] ?? 10));
                }
            }
            if ($totalBobot <= 0 && count($butirSoals) > 0) {
                $totalBobot = count($butirSoals) * 10.0;
            }

            $skorManualMentah = 0.0;
            $hasUnscoredManual = false;
            $updatedDetails = $eval['detail_jawaban'];
            foreach ($updatedDetails as &$row) {
                if (($row['tipe'] ?? '') === 'ur') {
                    $sid = (int) ($row['soal_id'] ?? 0);
                    if (array_key_exists($sid, $existingManualScores)) {
                        $row['skor'] = $existingManualScores[$sid];
                        $skorManualMentah += $existingManualScores[$sid];
                    } else {
                        $hasUnscoredManual = true;
                    }
                }
            }
            unset($row);

            $nilaiManual = $totalBobot > 0
                ? min(100.0, round(($skorManualMentah / $totalBobot) * 100, 2))
                : round((float) ($this->nilai_manual ?? 0), 2);
            $nilaiAkhir = min(100.0, round($eval['nilai_otomatis'] + $nilaiManual, 2));

            $this->update([
                'nilai_otomatis' => $eval['nilai_otomatis'],
                'nilai_manual' => $nilaiManual,
                'nilai' => $nilaiAkhir,
                'detail_jawaban' => $updatedDetails,
                'status' => self::resolveStatusFromScore($nilaiAkhir, $hasUnscoredManual),
            ]);

            return;
        }

        // 3. Fallback: hitung dari nilai_otomatis + nilai_manual atau nilai yang sudah ada
        if ($this->nilai_otomatis !== null || $this->nilai_manual !== null) {
            $nilaiAkhir = min(100.0, round((float) ($this->nilai_otomatis ?? 0) + (float) ($this->nilai_manual ?? 0), 2));
            $this->update([
                'nilai' => $nilaiAkhir,
                'status' => self::resolveStatusFromScore($nilaiAkhir, false),
            ]);
        } elseif ($this->nilai !== null) {
            $this->update([
                'status' => self::resolveStatusFromScore((float) $this->nilai, false),
            ]);
        }
    }
}
