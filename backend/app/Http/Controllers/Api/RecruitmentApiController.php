<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\CandidateOtpMail;
use App\Models\CandidateEmailOtp;
use App\Models\HasilPsikotes;
use App\Models\HasilUjian;
use App\Models\JawabanPeserta;
use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Models\Psikotes;
use App\Models\Ujian;
use App\Models\UjianToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RecruitmentApiController extends Controller
{
    /**
     * Endpoint khusus cek status lamaran berdasarkan NIK atau kode registrasi (exact match).
     * Hanya mengembalikan ringkasan status yang aman tanpa mengekspos PII sensitif.
     */
    public function lamaranStatus(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Lamaran::class);

        $query = trim((string) $request->query('query', (string) $request->query('nik', '')));

        if ($query === '') {
            return response()->json([
                'data' => ['found' => false],
            ]);
        }

        $normalizedCode = strtoupper($query);

        $lamaran = Lamaran::query()
            ->with(['lowongan.departemen'])
            ->where(function ($q) use ($query, $normalizedCode): void {
                $q->where('nik', $query)
                    ->orWhereRaw('UPPER(kode_registrasi) = ?', [$normalizedCode]);
            })
            ->latest('created_at')
            ->first();

        if (! $lamaran) {
            return response()->json([
                'data' => ['found' => false],
            ]);
        }

        $pemberkasan = PemberkasanMcu::query()
            ->where(function ($q) use ($lamaran): void {
                $q->where('lamaran_id', $lamaran->id)
                    ->orWhere('nik', $lamaran->nik);
            })
            ->latest('created_at')
            ->first();

        return response()->json([
            'data' => [
                'found' => true,
                'kode_registrasi' => $lamaran->kode_registrasi,
                'nik' => $lamaran->nik,
                'nama' => $lamaran->nama_lengkap ?: 'Kandidat',
                'posisi' => $lamaran->posisi ?: ($lamaran->lowongan?->judul ?? '-'),
                'departemen' => $lamaran->lowongan?->departemen?->nama ?? '-',
                'lokasi' => $lamaran->lowongan?->lokasi ?? 'JIPS Demak, Jawa Tengah',
                'status' => strtolower((string) ($lamaran->status ?? 'submitted')),
                'catatan_hr' => $lamaran->catatan_hr,
                'tanggal_daftar' => $lamaran->created_at?->format('Y-m-d'),
                'pemberkasan_mcu' => $pemberkasan ? [
                    'jenis_kegiatan' => $pemberkasan->jenis_kegiatan,
                    'status_verifikasi_hr' => $pemberkasan->status_verifikasi_hr,
                    'catatan_hr' => $pemberkasan->catatan_hr,
                ] : null,
            ],
        ]);
    }

    /**
     * Ringkasan lengkap Portal Kandidat: semua lamaran milik NIK/email, status pemberkasan, dan riwayat psikotes.
     */
    public function candidateOverview(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Lamaran::class);

        $nik = preg_replace('/\D/', '', (string) $request->query('nik', '')) ?? '';
        $email = strtolower(trim((string) $request->query('email', '')));

        if ($nik === '' && $email === '') {
            return response()->json([
                'data' => [
                    'lamarans' => [],
                    'pemberkasan_mcu' => null,
                    'riwayat_psikotes' => [],
                ],
            ]);
        }

        $lamarans = Lamaran::query()
            ->with(['lowongan.departemen'])
            ->where(function ($q) use ($nik, $email): void {
                if ($nik !== '') {
                    $q->where('nik', $nik);
                }
                if ($email !== '') {
                    $nik !== '' ? $q->orWhereRaw('LOWER(email) = ?', [$email]) : $q->whereRaw('LOWER(email) = ?', [$email]);
                }
            })
            ->latest('created_at')
            ->get();

        $lamaranIds = $lamarans->pluck('id')->all();
        $resolvedNik = $nik !== '' ? $nik : (string) ($lamarans->first()?->nik ?? '');

        $kandidat = null;
        if ($nik !== '' || $email !== '') {
            $kandidat = Kandidat::query()
                ->with('user')
                ->where(function ($q) use ($nik, $email): void {
                    if ($nik !== '') {
                        $q->where('nik', $nik);
                    }
                    if ($email !== '') {
                        $nik !== ''
                            ? $q->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$email]))
                            : $q->whereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$email]));
                    }
                })
                ->first();
        }

        $pemberkasan = null;
        if ($lamaranIds !== [] || $resolvedNik !== '') {
            $pemberkasan = PemberkasanMcu::query()
                ->where(function ($q) use ($lamaranIds, $resolvedNik): void {
                    if ($lamaranIds !== []) {
                        $q->whereIn('lamaran_id', $lamaranIds);
                    }
                    if ($resolvedNik !== '') {
                        $lamaranIds !== [] ? $q->orWhere('nik', $resolvedNik) : $q->where('nik', $resolvedNik);
                    }
                })
                ->latest('created_at')
                ->first();
        }

        $riwayatUjian = $lamaranIds !== []
            ? HasilUjian::query()
                ->with('ujian')
                ->whereIn('lamaran_id', $lamaranIds)
                ->latest('created_at')
                ->get()
                ->map(fn (HasilUjian $h): array => [
                    'id' => $h->id,
                    'nama_ujian' => $h->ujian?->nama_ujian ?? 'Psikotes Online',
                    'token_ujian' => $h->token_ujian,
                    'status' => $h->status,
                    'waktu_selesai' => $h->waktu_selesai?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                    '_sort' => $h->created_at?->timestamp ?? 0,
                ])
                ->all()
            : [];

        $riwayatPsikotesTable = $resolvedNik !== ''
            ? HasilPsikotes::query()
                ->with('psikotes')
                ->where('nik', $resolvedNik)
                ->latest('created_at')
                ->get()
                ->map(fn (HasilPsikotes $h): array => [
                    'id' => 1000000 + $h->id,
                    'nama_ujian' => $h->psikotes?->nama_ujian ?? 'Psikotes Online',
                    'token_ujian' => $h->token_ujian,
                    'status' => $h->status,
                    'waktu_selesai' => $h->waktu_selesai?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                    '_sort' => $h->created_at?->timestamp ?? 0,
                ])
                ->all()
            : [];

        $riwayatPsikotes = collect([...$riwayatUjian, ...$riwayatPsikotesTable])
            ->sortByDesc('_sort')
            ->map(function (array $item): array {
                unset($item['_sort']);

                return $item;
            })
            ->values()
            ->all();

        $mergedFiles = [];
        $fileUrls = [];
        foreach (Kandidat::DOCUMENT_MAP as $key => $column) {
            $path = filled($kandidat?->{$column})
                ? (string) $kandidat->{$column}
                : (filled($pemberkasan?->{$column}) ? (string) $pemberkasan->{$column} : null);
            $mergedFiles[$key] = $path !== null;
            $fileUrls[$key] = $path !== null ? Storage::disk('public')->url($path) : null;
        }
        $uploadedCount = count(array_filter($mergedFiles));
        $hasAnyDocSummary = $pemberkasan !== null || $uploadedCount > 0;
        $docTimestamp = $kandidat?->berkas_updated_at ?? $pemberkasan?->submitted_at;

        return response()->json([
            'data' => [
                'profile' => $kandidat ? $this->formatCandidateProfileFields($kandidat) : null,
                'lamarans' => $lamarans->map(fn (Lamaran $l): array => [
                    'id' => $l->id,
                    'lowongan_id' => $l->lowongan_id,
                    'kode_registrasi' => $l->kode_registrasi,
                    'nik' => $l->nik,
                    'nama' => $l->nama_lengkap,
                    'posisi' => $l->posisi ?: ($l->lowongan?->judul ?? '-'),
                    'departemen' => $l->lowongan?->departemen?->nama ?? '-',
                    'lokasi' => $l->lowongan?->lokasi ?? 'JIPS Demak, Jawa Tengah',
                    'status' => strtolower((string) ($l->status ?? 'submitted')),
                    'catatan_hr' => $l->catatan_hr,
                    'tanggal_daftar' => $l->created_at?->format('Y-m-d'),
                ])->values()->all(),
                'pemberkasan_mcu' => $hasAnyDocSummary ? [
                    'id' => $pemberkasan?->id ?? ($kandidat?->id ?? 0),
                    'status_verifikasi_hr' => $pemberkasan?->status_verifikasi_hr ?? 'profile_saved',
                    'catatan_hr' => $pemberkasan?->catatan_hr,
                    'keterangan_pemberkasan' => $kandidat?->keterangan_berkas ?? $pemberkasan?->keterangan_pemberkasan,
                    'uploaded_count' => $uploadedCount,
                    'files' => $mergedFiles,
                    'file_urls' => $fileUrls,
                    'submitted_at' => $docTimestamp?->timezone('Asia/Jakarta')->format('d M Y, H:i').' WIB',
                ] : null,
                'riwayat_psikotes' => $riwayatPsikotes,
            ],
        ]);
    }

    /**
     * Endpoint atomik untuk submit psikotes secara batch:
     * - Kunci baris UjianToken dengan lockForUpdate() untuk mencegah race condition kuota.
     * - Hitung skor pilihan ganda di sisi server.
     * - Simpan HasilUjian + bulk-insert seluruh JawabanPeserta dalam 1 transaksi DB.
     * - Increment jumlah_digunakan secara atomik.
     */
    public function submitPsikotes(Request $request): JsonResponse
    {
        Gate::authorize('create', HasilUjian::class);

        $validated = $request->validate([
            'ujian_id' => ['nullable', 'integer', 'exists:ujians,id'],
            'psikotes_id' => ['nullable', 'integer', 'exists:psikotes,id'],
            'source_type' => ['nullable', 'string', 'in:ujian,psikotes'],
            'token' => ['nullable', 'string', 'max:100'],
            'nama_ujian' => ['nullable', 'string', 'max:200'],
            'nama_peserta' => ['nullable', 'string', 'max:255'],
            'nik' => ['nullable', 'string', 'max:32'],
            'waktu_mulai' => ['nullable', 'date'],
            'jawaban' => ['nullable', 'array'],
            'kraepelin_result' => ['nullable', 'array'],
            'kraepelin_result.total_dijawab' => ['nullable', 'integer', 'min:0'],
            'kraepelin_result.total_benar' => ['nullable', 'integer', 'min:0'],
            'kraepelin_result.total_salah' => ['nullable', 'integer', 'min:0'],
            'kraepelin_result.akurasi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'kraepelin_result.rata_rata_per_kolom' => ['nullable', 'numeric', 'min:0'],
            'kraepelin_result.per_kolom' => ['nullable', 'array'],
            'disc_result' => ['nullable', 'array'],
            'grafis_result' => ['nullable', 'array'],
        ]);

        if (empty($validated['ujian_id']) && empty($validated['psikotes_id'])) {
            return response()->json([
                'message' => 'ID ujian atau psikotes wajib diisi.',
            ], 422);
        }

        $tokenCode = strtoupper(trim((string) ($validated['token'] ?? '')));
        $jawaban = $validated['jawaban'] ?? [];
        $appTimezone = config('app.timezone', 'Asia/Jakarta');

        $waktuMulai = ! empty($validated['waktu_mulai'])
            ? Carbon::parse($validated['waktu_mulai'])->timezone($appTimezone)
            : now($appTimezone);
        $waktuSelesai = now($appTimezone);

        try {
            $result = DB::transaction(function () use ($validated, $tokenCode, $jawaban, $waktuMulai, $waktuSelesai): array {
                $lockedToken = null;
                if ($tokenCode !== '') {
                    $lockedToken = UjianToken::query()
                        ->where('token', $tokenCode)
                        ->lockForUpdate()
                        ->first();

                    if (! $lockedToken || ! $lockedToken->is_active) {
                        abort(422, 'Token psikotes tidak ditemukan atau sudah tidak aktif.');
                    }

                    if ($lockedToken->kuota_penggunaan !== null && $lockedToken->jumlah_digunakan >= $lockedToken->kuota_penggunaan) {
                        abort(422, 'Kuota penggunaan token psikotes sudah habis.');
                    }

                    $now = now();
                    if ($lockedToken->masa_berlaku_mulai && $now->lt($lockedToken->masa_berlaku_mulai)) {
                        abort(422, 'Token psikotes belum memasuki masa berlaku.');
                    }
                    if ($lockedToken->masa_berlaku_selesai && $now->gt($lockedToken->masa_berlaku_selesai)) {
                        abort(422, 'Masa berlaku token psikotes sudah berakhir.');
                    }
                }

                $psikotesId = ! empty($validated['psikotes_id'])
                    ? (int) $validated['psikotes_id']
                    : ($lockedToken?->psikotes_id ? (int) $lockedToken->psikotes_id : null);

                $isPsikotesSource = ($validated['source_type'] ?? null) === 'psikotes'
                    || ($psikotesId !== null && empty($validated['ujian_id']));

                if ($isPsikotesSource && $psikotesId !== null) {
                    $psikotes = Psikotes::findOrFail($psikotesId);
                    $kraepelinResult = is_array($validated['kraepelin_result'] ?? null)
                        ? $validated['kraepelin_result']
                        : null;

                    $nik = trim((string) ($validated['nik'] ?? ''));
                    if ($nik !== '' && $tokenCode !== '') {
                        $alreadySubmitted = HasilPsikotes::query()
                            ->where('nik', $nik)
                            ->where('token_ujian', $tokenCode)
                            ->exists();

                        if ($alreadySubmitted) {
                            abort(422, 'Anda sudah menyelesaikan psikotes untuk token ini sebelumnya.');
                        }
                    }

                    $lamaran = $nik !== ''
                        ? Lamaran::query()->where('nik', $nik)->latest('created_at')->first()
                        : null;

                    $namaPeserta = trim((string) ($validated['nama_peserta'] ?? ''));
                    if ($namaPeserta === '' && $lamaran !== null) {
                        $namaPeserta = (string) $lamaran->nama_lengkap;
                    }
                    if ($namaPeserta === '') {
                        $label = $tokenCode !== '' ? $tokenCode : ($validated['nama_ujian'] ?? $psikotes->nama_ujian);
                        $namaPeserta = "Peserta ({$label})";
                    }

                    $eval = HasilPsikotes::evaluateAnswers($psikotes, $jawaban, $kraepelinResult);
                    $discResult = is_array($validated['disc_result'] ?? null) ? $validated['disc_result'] : null;
                    $grafisResult = is_array($validated['grafis_result'] ?? null) ? $validated['grafis_result'] : null;

                    $activeModules = method_exists($psikotes, 'activeModules') ? $psikotes->activeModules() : [$psikotes->tipe_ujian ?? 'standar'];
                    $needsManualReview = $eval['has_manual'] || in_array('grafis', $activeModules, true) || ($grafisResult !== null && $grafisResult !== []);
                    $finalStatus = $needsManualReview ? 'Menunggu Penilaian' : $eval['status'];

                    $hasilPsikotes = HasilPsikotes::create([
                        'psikotes_id' => $psikotes->id,
                        'token_ujian' => $tokenCode !== '' ? $tokenCode : null,
                        'nama_peserta' => $namaPeserta,
                        'nik' => $nik !== '' ? $nik : null,
                        'posisi' => $lamaran?->posisi,
                        'nilai_otomatis' => $eval['nilai_otomatis'],
                        'nilai_manual' => $eval['nilai_manual'],
                        'nilai' => $eval['nilai'],
                        'status' => $finalStatus,
                        'catatan_hr' => $eval['catatan_auto'],
                        'kraepelin_summary' => $eval['kraepelin_summary'],
                        'hasil_disc' => $discResult,
                        'hasil_grafis' => $grafisResult,
                        'detail_jawaban' => $eval['detail_jawaban'] !== [] ? $eval['detail_jawaban'] : null,
                        'waktu_selesai' => $waktuSelesai->format('Y-m-d H:i:s'),
                    ]);

                    if ($lockedToken) {
                        $lockedToken->increment('jumlah_digunakan');
                    }

                    return [
                        'hasil_psikotes_id' => $hasilPsikotes->id,
                        'nilai_pilihan_ganda' => $eval['nilai_otomatis'],
                        'nilai_total' => $eval['nilai'],
                        'status' => $hasilPsikotes->status,
                        'terjawab' => $eval['terjawab'],
                        'waktu_selesai' => $waktuSelesai->format('Y-m-d H:i:s'),
                    ];
                }

                $ujian = Ujian::with('soal')->findOrFail((int) $validated['ujian_id']);
                $soals = $ujian->soal->keyBy('id');
                $kraepelinResult = is_array($validated['kraepelin_result'] ?? null)
                    ? $validated['kraepelin_result']
                    : null;

                $totalSkorPg = 0.0;
                $totalNilaiAkhir = 0.0;
                $kraepelinSummary = null;
                $hasManualQuestions = false;
                $answerRows = [];
                $nowTs = now();
                $urutan = 1;

                if ($ujian->tipe_ujian === Ujian::TIPE_KRAEPELIN && $kraepelinResult !== null) {
                    $akurasi = round((float) ($kraepelinResult['akurasi'] ?? 0), 2);
                    $totalNilaiAkhir = $akurasi;
                    $kraepelinSummary = [
                        'total_dijawab' => (int) ($kraepelinResult['total_dijawab'] ?? 0),
                        'total_benar' => (int) ($kraepelinResult['total_benar'] ?? 0),
                        'total_salah' => (int) ($kraepelinResult['total_salah'] ?? 0),
                        'akurasi' => $akurasi,
                        'rata_rata_per_kolom' => round((float) ($kraepelinResult['rata_rata_per_kolom'] ?? 0), 2),
                        'per_kolom' => is_array($kraepelinResult['per_kolom'] ?? null) ? $kraepelinResult['per_kolom'] : [],
                    ];
                } else {
                    foreach ($jawaban as $soalId => $ans) {
                        if ($ans === null || $ans === '') {
                            continue;
                        }

                        $soal = $soals->get((int) $soalId);
                        if (! $soal) {
                            continue;
                        }

                        $tipe = (string) ($soal->tipe ?? 'pg');
                        $isPg = $tipe === 'pg';
                        $bobot = (float) ($soal->pivot->bobot ?? 1);

                        $jawabanIndex = null;
                        $jawabanTeks = null;
                        $benar = null;
                        $skor = null;

                        if ($isPg && is_numeric($ans)) {
                            $jawabanIndex = (int) $ans;
                            $isCorrect = $jawabanIndex === (int) ($soal->jawaban_index ?? -1);
                            $benar = $isCorrect;
                            $skor = $isCorrect ? $bobot : 0.0;
                            $totalSkorPg += $skor;
                        } else {
                            $jawabanTeks = (string) $ans;
                            $hasManualQuestions = true;
                        }

                        $answerRows[] = [
                            'soal_id' => (int) $soalId,
                            'tipe' => $tipe,
                            'urutan' => $urutan++,
                            'jawaban_index' => $jawabanIndex,
                            'jawaban_teks' => $jawabanTeks,
                            'benar' => $benar,
                            'skor' => $skor,
                            'created_at' => $nowTs,
                            'updated_at' => $nowTs,
                        ];
                    }

                    $totalNilaiAkhir = $totalSkorPg;
                }

                $lamaranId = null;
                $nik = trim((string) ($validated['nik'] ?? ''));
                if ($nik !== '') {
                    $lamaranId = Lamaran::query()
                        ->where('nik', $nik)
                        ->latest('created_at')
                        ->value('id');
                }

                if ($lamaranId !== null && $tokenCode !== '') {
                    $alreadySubmitted = HasilUjian::query()
                        ->where('lamaran_id', $lamaranId)
                        ->where('token_ujian', $tokenCode)
                        ->exists();

                    if ($alreadySubmitted) {
                        abort(422, 'Anda sudah menyelesaikan psikotes untuk token ini sebelumnya.');
                    }
                }

                $namaPeserta = trim((string) ($validated['nama_peserta'] ?? ''));
                if ($namaPeserta === '') {
                    $label = $tokenCode !== '' ? $tokenCode : ($validated['nama_ujian'] ?? $ujian->nama_ujian);
                    $namaPeserta = "Peserta ({$label})";
                }

                $hasilPayload = [
                    'ujian_id' => $ujian->id,
                    'lamaran_id' => $lamaranId,
                    'token_ujian' => $tokenCode !== '' ? $tokenCode : null,
                    'nama_peserta' => $namaPeserta,
                    'status' => $hasManualQuestions ? 'belum_dinilai' : 'selesai_dinilai',
                    'nilai_pilihan_ganda' => $totalSkorPg,
                    'nilai_total' => $totalNilaiAkhir,
                    'kraepelin_summary' => $kraepelinSummary,
                    'waktu_mulai' => $waktuMulai->format('Y-m-d H:i:s'),
                    'waktu_selesai' => $waktuSelesai->format('Y-m-d H:i:s'),
                ];

                if ($ujian->karyawan_id) {
                    $hasilPayload['karyawan_id'] = $ujian->karyawan_id;
                }

                $hasil = HasilUjian::create($hasilPayload);

                if ($answerRows !== []) {
                    foreach ($answerRows as &$row) {
                        $row['hasil_ujian_id'] = $hasil->id;
                    }
                    unset($row);

                    JawabanPeserta::insert($answerRows);
                }

                if ($lockedToken) {
                    $lockedToken->increment('jumlah_digunakan');
                }

                return [
                    'hasil_ujian_id' => $hasil->id,
                    'nilai_pilihan_ganda' => $totalSkorPg,
                    'nilai_total' => $totalSkorPg,
                    'status' => $hasil->status,
                    'terjawab' => $kraepelinResult !== null
                        ? (int) ($kraepelinResult['total_dijawab'] ?? 0)
                        : count($answerRows),
                    'waktu_selesai' => $waktuSelesai->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'message' => 'Jawaban psikotes berhasil disimpan.',
                'data' => $result,
            ], 201);
        } catch (HttpException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * Registrasi akun kandidat ke tabel users (role 'Kandidat') + profil di tabel kandidats (FK user_id).
     */
    public function registerCandidate(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        if ($request->filled('no_hp')) {
            $rawPhone = preg_replace('/\D/', '', (string) $request->input('no_hp')) ?? '';
            if (str_starts_with($rawPhone, '62')) {
                $rawPhone = '0' . substr($rawPhone, 2);
            }
            $request->merge(['no_hp' => $rawPhone]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', 'unique:kandidats,nik'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'digits_between:10,13'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'digits_between' => ':attribute harus terdiri dari :min sampai :max digit angka.',
            'email' => 'Format :attribute tidak valid.',
            'unique' => ':attribute sudah terdaftar. Silakan masuk ke akun Anda.',
            'min.string' => ':attribute minimal :min karakter.',
        ], [
            'name' => 'Nama lengkap',
            'nik' => 'NIK KTP',
            'email' => 'Email',
            'no_hp' => 'No. HP / WhatsApp',
            'password' => 'Kata sandi',
        ]);

        $user = $this->createCandidateAccount(
            name: $validated['name'],
            email: strtolower(trim($validated['email'])),
            passwordHash: Hash::make($validated['password']),
            nik: $validated['nik'],
            noHp: $validated['no_hp'],
        );

        return response()->json([
            'message' => 'Akun kandidat berhasil didaftarkan.',
            'data' => $this->formatCandidateUser($user),
        ], 201);
    }

    /**
     * Langkah 1 registrasi OTP: validasi data calon kandidat & kirim kode 6 digit ke email.
     */
    public function requestCandidateOtp(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        if ($request->filled('no_hp')) {
            $rawPhone = preg_replace('/\D/', '', (string) $request->input('no_hp')) ?? '';
            if (str_starts_with($rawPhone, '62')) {
                $rawPhone = '0' . substr($rawPhone, 2);
            }
            $request->merge(['no_hp' => $rawPhone]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', 'unique:kandidats,nik'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_hp' => ['required', 'digits_between:10,13'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'digits_between' => ':attribute harus terdiri dari :min sampai :max digit angka.',
            'email' => 'Format :attribute tidak valid.',
            'unique' => ':attribute sudah terdaftar. Silakan masuk ke akun Anda.',
            'min.string' => ':attribute minimal :min karakter.',
        ], [
            'name' => 'Nama lengkap',
            'nik' => 'NIK KTP',
            'email' => 'Email',
            'no_hp' => 'No. HP / WhatsApp',
            'password' => 'Kata sandi',
        ]);

        $email = strtolower(trim($validated['email']));
        $cooldownError = $this->issueAndSendOtp($email, trim($validated['name']), [
            'type' => 'register',
            'name' => trim($validated['name']),
            'nik' => $validated['nik'],
            'no_hp' => trim($validated['no_hp']),
            'password_hash' => Hash::make($validated['password']),
        ]);

        if ($cooldownError) {
            return $cooldownError;
        }

        return response()->json([
            'message' => "Kode verifikasi 6 digit telah dikirim ke {$email}.",
            'email' => $email,
            'expires_in_seconds' => 600,
        ]);
    }

    /**
     * Langkah 2 registrasi OTP: verifikasi kode 6 digit lalu buat akun kandidat.
     */
    public function verifyCandidateOtp(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus 6 digit angka.',
            'email' => 'Format email tidak valid.',
        ], [
            'email' => 'Email',
            'code' => 'Kode verifikasi',
        ]);

        $email = strtolower(trim($validated['email']));
        $check = $this->verifyOtpCode($email, $validated['code']);
        if (! $check['ok']) {
            return $check['response'];
        }

        /** @var CandidateEmailOtp $otp */
        $otp = $check['otp'];
        $payload = $otp->payload ?? [];
        if (
            User::whereRaw('LOWER(email) = ?', [$email])->exists()
            || Kandidat::where('nik', $payload['nik'] ?? '')->exists()
        ) {
            $otp->delete();

            return response()->json([
                'message' => 'Email atau NIK sudah terdaftar. Silakan masuk ke akun Anda.',
                'errors' => ['code' => ['Email atau NIK sudah terdaftar.']],
            ], 422);
        }

        $user = $this->createCandidateAccount(
            name: (string) ($payload['name'] ?? 'Kandidat'),
            email: $email,
            passwordHash: (string) ($payload['password_hash'] ?? Hash::make(Str::random(32))),
            nik: (string) ($payload['nik'] ?? ''),
            noHp: (string) ($payload['no_hp'] ?? ''),
            markEmailVerified: true,
        );

        $otp->delete();

        return response()->json([
            'message' => 'Email terverifikasi. Akun kandidat berhasil didaftarkan.',
            'data' => $this->formatCandidateUser($user),
        ], 201);
    }

    /**
     * Autentikasi atau pendaftaran kandidat melalui Google OAuth.
     */
    public function googleAuthCandidate(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        if ($request->filled('no_hp')) {
            $rawPhone = preg_replace('/\D/', '', (string) $request->input('no_hp')) ?? '';
            if (str_starts_with($rawPhone, '62')) {
                $rawPhone = '0' . substr($rawPhone, 2);
            }
            $request->merge(['no_hp' => $rawPhone]);
        }

        $validated = $request->validate([
            'google_id' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['nullable', 'digits:16'],
            'no_hp' => ['nullable', 'digits_between:10,13'],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'digits_between' => ':attribute harus terdiri dari :min sampai :max digit angka.',
            'min.string' => ':attribute minimal :min karakter.',
        ], [
            'nik' => 'NIK KTP',
            'no_hp' => 'No. HP / WhatsApp',
            'password' => 'Kata sandi',
        ]);

        $email = strtolower(trim($validated['email']));
        $name = trim($validated['name']);

        try {
            $user = User::with('kandidat')
                ->where('google_id', $validated['google_id'])
                ->orWhereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($user) {
                if (! $user->google_id || ! $user->email_verified_at) {
                    $googleIdInUse = User::where('google_id', $validated['google_id'])
                        ->where('id', '!=', $user->id)
                        ->exists();

                    $user->forceFill([
                        'google_id' => $user->google_id ?: ($googleIdInUse ? null : $validated['google_id']),
                        'email_verified_at' => $user->email_verified_at ?: now(),
                    ])->save();
                }

                if (! $user->hasRole('Kandidat')) {
                    $kandidatRole = Role::firstOrCreate(['name' => 'Kandidat', 'guard_name' => 'web']);
                    $user->assignRole($kandidatRole);
                }

                if (! $user->kandidat) {
                    if (empty($validated['nik']) || empty($validated['no_hp'])) {
                        $otpError = $this->issueAndSendOtp($email, $name, [
                            'type' => 'google',
                            'google_id' => $validated['google_id'],
                            'name' => $name,
                        ], enforceCooldown: false);

                        if ($otpError) {
                            return $otpError;
                        }

                        return response()->json([
                            'needs_otp_verification' => true,
                            'needs_registration_details' => true,
                            'message' => "Kode verifikasi 6 digit telah dikirim ke {$email}. Masukkan kode terlebih dahulu sebelum mengisi NIK & No. HP.",
                            'google_profile' => [
                                'google_id' => $validated['google_id'],
                                'email' => $email,
                                'name' => $name,
                            ],
                        ]);
                    }

                    $existingNik = Kandidat::withTrashed()->where('nik', $validated['nik'])->first();
                    if ($existingNik) {
                        if ($existingNik->trashed() && (int) $existingNik->user_id === (int) $user->id) {
                            $existingNik->restore();
                            $existingNik->update(['no_hp' => trim($validated['no_hp'])]);
                        } else {
                            return response()->json([
                                'message' => 'NIK KTP sudah terdaftar pada akun lain.',
                                'errors' => ['nik' => ['NIK KTP sudah terdaftar pada akun lain.']],
                            ], 422);
                        }
                    } else {
                        Kandidat::create([
                            'user_id' => $user->id,
                            'nik' => $validated['nik'],
                            'no_hp' => trim($validated['no_hp']),
                        ]);
                    }

                    $user->forceFill([
                        'name' => $name,
                        ...(! empty($validated['password']) ? ['password' => Hash::make($validated['password'])] : []),
                    ])->save();
                }

                return response()->json([
                    'data' => $this->formatCandidateUser($user->fresh('kandidat')),
                ]);
            }

            if (empty($validated['nik']) || empty($validated['no_hp'])) {
                $otpError = $this->issueAndSendOtp($email, $name, [
                    'type' => 'google',
                    'google_id' => $validated['google_id'],
                    'name' => $name,
                ], enforceCooldown: false);

                if ($otpError) {
                    return $otpError;
                }

                return response()->json([
                    'needs_otp_verification' => true,
                    'needs_registration_details' => true,
                    'message' => "Kode verifikasi 6 digit telah dikirim ke {$email}. Masukkan kode terlebih dahulu sebelum mengisi NIK & No. HP.",
                    'google_profile' => [
                        'google_id' => $validated['google_id'],
                        'email' => $email,
                        'name' => $name,
                    ],
                ]);
            }

            if (Kandidat::withTrashed()->where('nik', $validated['nik'])->exists()) {
                return response()->json([
                    'message' => 'NIK KTP sudah terdaftar pada akun lain.',
                    'errors' => ['nik' => ['NIK KTP sudah terdaftar pada akun lain.']],
                ], 422);
            }

            $created = $this->createCandidateAccount(
                name: $name,
                email: $email,
                passwordHash: Hash::make(! empty($validated['password']) ? $validated['password'] : Str::random(32)),
                nik: $validated['nik'],
                noHp: trim($validated['no_hp']),
                markEmailVerified: true,
                googleId: $validated['google_id'],
            );

            return response()->json([
                'message' => 'Akun kandidat berhasil dibuat melalui Google.',
                'data' => $this->formatCandidateUser($created),
            ], 201);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('googleAuthCandidate failed', [
                'email' => $email,
                'error' => $e->getMessage(),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return response()->json([
                'message' => 'Gagal memproses pendaftaran Google: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Verifikasi kode OTP 6 digit untuk pendaftaran Google sebelum melengkapi NIK & No. HP.
     */
    public function verifyGoogleOtp(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'code' => ['required', 'digits:6'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus 6 digit angka.',
        ], [
            'code' => 'Kode verifikasi',
        ]);

        $email = strtolower(trim($validated['email']));
        $check = $this->verifyOtpCode($email, $validated['code']);
        if (! $check['ok']) {
            return $check['response'];
        }

        $check['otp']->delete();

        return response()->json([
            'verified' => true,
            'message' => 'Kode verifikasi benar! Silakan lengkapi NIK KTP (16 digit) dan No. HP Anda.',
        ]);
    }

    /**
     * Kirim ulang kode OTP 6 digit untuk pendaftaran via Google.
     */
    public function resendGoogleOtp(Request $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        $validated = $request->validate([
            'google_id' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));
        $name = trim($validated['name']);

        $cooldownError = $this->issueAndSendOtp($email, $name, [
            'type' => 'google',
            'google_id' => $validated['google_id'],
            'name' => $name,
        ]);

        if ($cooldownError) {
            return $cooldownError;
        }

        return response()->json([
            'message' => "Kode verifikasi baru telah dikirim ke {$email}.",
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function issueAndSendOtp(string $email, string $name, array $payload, bool $enforceCooldown = true): ?JsonResponse
    {
        if ($enforceCooldown) {
            $existing = CandidateEmailOtp::where('email', $email)->latest('id')->first();
            if ($existing && $existing->created_at && $existing->created_at->diffInSeconds(now()) < 60) {
                $wait = max(1, 60 - (int) $existing->created_at->diffInSeconds(now()));

                return response()->json([
                    'message' => "Mohon tunggu {$wait} detik sebelum meminta kode verifikasi baru.",
                ], 429);
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        CandidateEmailOtp::where('email', $email)->delete();
        CandidateEmailOtp::create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'payload' => $payload,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
        ]);

        try {
            Mail::to($email)->send(new CandidateOtpMail($code, $name));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send candidate OTP email', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Gagal mengirim email verifikasi OTP: ' . $e->getMessage(),
            ], 422);
        }

        return null;
    }

    /**
     * @return array{ok: true, otp: CandidateEmailOtp}|array{ok: false, response: JsonResponse}
     */
    private function verifyOtpCode(string $email, string $code): array
    {
        $otp = CandidateEmailOtp::where('email', $email)->latest('id')->first();

        if (! $otp) {
            return [
                'ok' => false,
                'response' => response()->json([
                    'message' => 'Kode verifikasi tidak ditemukan. Silakan daftar ulang.',
                    'errors' => ['code' => ['Kode verifikasi tidak ditemukan.']],
                ], 422),
            ];
        }

        if ($otp->expires_at->isPast()) {
            $otp->delete();

            return [
                'ok' => false,
                'response' => response()->json([
                    'message' => 'Kode verifikasi sudah kedaluwarsa. Silakan kirim ulang kode.',
                    'errors' => ['code' => ['Kode verifikasi sudah kedaluwarsa.']],
                ], 422),
            ];
        }

        if ($otp->attempts >= 5) {
            return [
                'ok' => false,
                'response' => response()->json([
                    'message' => 'Terlalu banyak percobaan salah. Silakan minta kode verifikasi baru.',
                    'errors' => ['code' => ['Terlalu banyak percobaan salah.']],
                ], 422),
            ];
        }

        if (! Hash::check($code, $otp->code_hash)) {
            $otp->increment('attempts');

            return [
                'ok' => false,
                'response' => response()->json([
                    'message' => 'Kode verifikasi tidak sesuai.',
                    'errors' => ['code' => ['Kode verifikasi tidak sesuai.']],
                ], 422),
            ];
        }

        return ['ok' => true, 'otp' => $otp];
    }

    /**
     * Verifikasi apakah akun kandidat masih aktif (belum dihapus/soft-deleted dari portal admin).
     */
    public function checkCandidateSession(int $id): JsonResponse
    {
        $user = User::with('kandidat')->find($id);
        if (! $user || ! $user->kandidat || ! $user->hasRole('Kandidat')) {
            return response()->json([
                'active' => false,
                'message' => 'Akun kandidat tidak ditemukan atau telah dihapus.',
            ], 404);
        }

        return response()->json([
            'active' => true,
            'data' => $this->formatCandidateUser($user),
        ]);
    }

    private function createCandidateAccount(
        string $name,
        string $email,
        string $passwordHash,
        string $nik,
        string $noHp,
        bool $markEmailVerified = false,
        ?string $googleId = null,
    ): User {
        return DB::transaction(function () use ($name, $email, $passwordHash, $nik, $noHp, $markEmailVerified, $googleId): User {
            $kandidatRole = Role::firstOrCreate([
                'name' => 'Kandidat',
                'guard_name' => 'web',
            ]);

            $user = User::create([
                'name' => $name,
                'email' => $email,
                'password' => $passwordHash,
            ]);

            if ($markEmailVerified || $googleId) {
                $user->forceFill([
                    'email_verified_at' => $markEmailVerified ? now() : null,
                    'google_id' => $googleId,
                ])->save();
            }

            $user->assignRole($kandidatRole);

            Kandidat::create([
                'user_id' => $user->id,
                'nik' => $nik,
                'no_hp' => $noHp,
            ]);

            return $user->load('kandidat');
        });
    }

    /**
     * Autentikasi kandidat menggunakan Email (tabel users) atau 16 digit NIK (tabel kandidats) + kata sandi.
     */
    public function loginCandidate(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false;

        if ($isEmail) {
            $user = User::with('kandidat')
                ->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
                ->first();
        } else {
            $cleanNik = preg_replace('/\D/', '', $identifier) ?? '';
            $kandidat = Kandidat::with('user')->where('nik', $cleanNik)->first();
            $user = $kandidat?->user?->setRelation('kandidat', $kandidat);
        }

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Email/NIK atau kata sandi tidak sesuai.',
                'errors' => [
                    'identifier' => ['Email/NIK atau kata sandi tidak sesuai.'],
                ],
            ], 422);
        }

        return response()->json([
            'data' => $this->formatCandidateUser($user),
        ]);
    }

    /**
     * Perbarui biodata & dokumen profil kandidat di tabel users + kandidats.
     * Hanya menyinkronkan ke pemberkasan_mcus apabila kandidat sudah memiliki lamaran di tahap mcu/accepted.
     */
    public function updateCandidateProfile(Request $request, int $id): JsonResponse
    {
        $user = User::with('kandidat')->findOrFail($id);
        Gate::authorize('update', $user);

        $kandidatId = $user->kandidat?->id;

        // Decode JSON-encoded array fields sent via multipart/form-data
        $jsonFields = [
            'alamat_ktp',
            'alamat_domisili',
            'riwayat_pendidikan',
            'riwayat_pekerjaan',
            'keahlian',
            'bahasa',
            'sertifikasi',
            'pelatihan',
        ];
        $decodedInputs = [];
        foreach ($jsonFields as $field) {
            if ($request->has($field) && is_string($request->input($field))) {
                $decoded = json_decode((string) $request->input($field), true);
                if (is_array($decoded)) {
                    $decodedInputs[$field] = $decoded;
                }
            }
        }
        if ($request->has('domisili_sama_ktp')) {
            $rawBool = $request->input('domisili_sama_ktp');
            if (is_string($rawBool)) {
                $decodedInputs['domisili_sama_ktp'] = in_array(strtolower($rawBool), ['1', 'true', 'yes', 'on'], true);
            }
        }
        if ($decodedInputs !== []) {
            $request->merge($decodedInputs);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16', Rule::unique('kandidats', 'nik')->ignore($kandidatId)],
            'no_hp' => ['required', 'string', 'min:9', 'max:50'],
            'sumber_rekrutmen' => ['nullable', 'string', 'max:120'],
            'sumber_rekrutmen_lainnya' => ['nullable', 'string', 'max:150'],
            'jenis_kelamin' => ['nullable', 'string', 'max:30'],
            'tempat_lahir' => ['nullable', 'string', 'max:120'],
            'tanggal_lahir' => ['nullable', 'date'],
            'status_pernikahan' => ['nullable', 'string', 'max:60'],
            'kontak_darurat' => ['nullable', 'string', 'max:2000'],
            'ketersediaan_mulai_bekerja' => ['nullable', 'string', 'max:80'],
            'kesediaan_kerja_shift' => ['nullable', 'string', 'max:50'],
            'ketersediaan_relokasi' => ['nullable', 'string', 'max:80'],
            'sim' => ['nullable', 'string', 'max:100'],
            'organisasi' => ['nullable', 'string', 'max:1500'],
            'prestasi' => ['nullable', 'string', 'max:1500'],
            'pengalaman_proyek' => ['nullable', 'string', 'max:2000'],
            'domisili' => ['nullable', 'string', 'max:255'],
            'alamat_ktp' => ['nullable', 'array'],
            'alamat_ktp.jalan' => ['nullable', 'string', 'max:255'],
            'alamat_ktp.kelurahan' => ['nullable', 'string', 'max:120'],
            'alamat_ktp.kecamatan' => ['nullable', 'string', 'max:120'],
            'alamat_ktp.kota' => ['nullable', 'string', 'max:120'],
            'alamat_ktp.provinsi' => ['nullable', 'string', 'max:120'],
            'alamat_ktp.kode_pos' => ['nullable', 'string', 'max:20'],
            'domisili_sama_ktp' => ['nullable', 'boolean'],
            'alamat_domisili' => ['nullable', 'array'],
            'alamat_domisili.jalan' => ['nullable', 'string', 'max:255'],
            'alamat_domisili.kelurahan' => ['nullable', 'string', 'max:120'],
            'alamat_domisili.kecamatan' => ['nullable', 'string', 'max:120'],
            'alamat_domisili.kota' => ['nullable', 'string', 'max:120'],
            'alamat_domisili.provinsi' => ['nullable', 'string', 'max:120'],
            'alamat_domisili.kode_pos' => ['nullable', 'string', 'max:20'],
            'pendidikan' => ['nullable', 'string', 'max:100'],
            'riwayat_pendidikan' => ['nullable', 'array', 'max:20'],
            'riwayat_pendidikan.*.tingkat' => ['nullable', 'string', 'max:80'],
            'riwayat_pendidikan.*.institusi' => ['nullable', 'string', 'max:200'],
            'riwayat_pendidikan.*.jurusan' => ['nullable', 'string', 'max:150'],
            'riwayat_pendidikan.*.tahun_mulai' => ['nullable', 'string', 'max:20'],
            'riwayat_pendidikan.*.tahun_selesai' => ['nullable', 'string', 'max:20'],
            'riwayat_pendidikan.*.nilai' => ['nullable', 'string', 'max:50'],
            'riwayat_pendidikan.*.keterangan' => ['nullable', 'string', 'max:300'],
            'pengalaman' => ['nullable', 'string', 'max:1500'],
            'riwayat_pekerjaan' => ['nullable', 'array', 'max:20'],
            'riwayat_pekerjaan.*.perusahaan' => ['nullable', 'string', 'max:200'],
            'riwayat_pekerjaan.*.posisi' => ['nullable', 'string', 'max:150'],
            'riwayat_pekerjaan.*.tahun_mulai' => ['nullable', 'string', 'max:20'],
            'riwayat_pekerjaan.*.tahun_selesai' => ['nullable', 'string', 'max:20'],
            'riwayat_pekerjaan.*.deskripsi' => ['nullable', 'string', 'max:1000'],
            'keahlian' => ['nullable', 'array', 'max:30'],
            'keahlian.*.nama' => ['nullable', 'string', 'max:150'],
            'keahlian.*.tingkat' => ['nullable', 'string', 'max:80'],
            'keahlian.*.keterangan' => ['nullable', 'string', 'max:300'],
            'keahlian.*.file_path' => ['nullable', 'string', 'max:500'],
            'keahlian.*.file_name' => ['nullable', 'string', 'max:255'],
            'keahlian.*.remove_file' => ['nullable', 'boolean'],
            'keahlian_files' => ['nullable', 'array'],
            'keahlian_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'bahasa' => ['nullable', 'array', 'max:20'],
            'bahasa.*.bahasa' => ['nullable', 'string', 'max:100'],
            'bahasa.*.tingkat' => ['nullable', 'string', 'max:80'],
            'bahasa.*.keterangan' => ['nullable', 'string', 'max:300'],
            'bahasa.*.file_path' => ['nullable', 'string', 'max:500'],
            'bahasa.*.file_name' => ['nullable', 'string', 'max:255'],
            'bahasa.*.remove_file' => ['nullable', 'boolean'],
            'bahasa_files' => ['nullable', 'array'],
            'bahasa_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'sertifikasi' => ['nullable', 'array', 'max:20'],
            'sertifikasi.*.nama' => ['nullable', 'string', 'max:200'],
            'sertifikasi.*.penerbit' => ['nullable', 'string', 'max:150'],
            'sertifikasi.*.tahun' => ['nullable', 'string', 'max:40'],
            'sertifikasi.*.keterangan' => ['nullable', 'string', 'max:300'],
            'sertifikasi.*.file_path' => ['nullable', 'string', 'max:500'],
            'sertifikasi.*.file_name' => ['nullable', 'string', 'max:255'],
            'sertifikasi.*.remove_file' => ['nullable', 'boolean'],
            'sertifikasi_files' => ['nullable', 'array'],
            'sertifikasi_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'pelatihan' => ['nullable', 'array', 'max:20'],
            'pelatihan.*.nama' => ['nullable', 'string', 'max:200'],
            'pelatihan.*.penyelenggara' => ['nullable', 'string', 'max:150'],
            'pelatihan.*.tahun' => ['nullable', 'string', 'max:40'],
            'pelatihan.*.keterangan' => ['nullable', 'string', 'max:300'],
            'pelatihan.*.file_path' => ['nullable', 'string', 'max:500'],
            'pelatihan.*.file_name' => ['nullable', 'string', 'max:255'],
            'pelatihan.*.remove_file' => ['nullable', 'boolean'],
            'pelatihan_files' => ['nullable', 'array'],
            'pelatihan_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'keterangan_pemberkasan' => ['nullable', 'string', 'max:2000'],
            'cv' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'surat_lamaran' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'ktp' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'kk' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'ijazah' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'pas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'skck' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'npwp_bpjs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'unique' => ':attribute sudah digunakan akun lain.',
            'mimes' => 'Format :attribute tidak didukung (:values).',
            'max.file' => 'Ukuran :attribute maksimal 2 MB.',
        ], [
            'name' => 'Nama lengkap',
            'nik' => 'NIK KTP',
            'no_hp' => 'No. HP / WhatsApp',
        ]);

        $kandidat = DB::transaction(function () use ($user, $validated, $request): Kandidat {
            $user->update(['name' => $validated['name']]);

            $domisiliSamaKtp = array_key_exists('domisili_sama_ktp', $validated)
                ? (bool) $validated['domisili_sama_ktp']
                : ($user->kandidat?->domisili_sama_ktp ?? true);
            $alamatKtp = $validated['alamat_ktp'] ?? ($user->kandidat?->alamat_ktp ?? null);
            $alamatDomisili = $domisiliSamaKtp
                ? $alamatKtp
                : ($validated['alamat_domisili'] ?? ($user->kandidat?->alamat_domisili ?? null));

            $computedDomisili = Kandidat::formatAddressSummary(is_array($alamatDomisili) ? $alamatDomisili : null);
            $domisiliValue = filled($validated['domisili'] ?? null)
                ? (string) $validated['domisili']
                : ($computedDomisili !== '' ? $computedDomisili : null);

            $attributes = [
                'nik' => $validated['nik'],
                'no_hp' => $validated['no_hp'],
                'domisili' => $domisiliValue,
                'pendidikan' => $validated['pendidikan'] ?? null,
                'pengalaman' => $validated['pengalaman'] ?? null,
            ];

            $optionalScalarFields = [
                'sumber_rekrutmen',
                'sumber_rekrutmen_lainnya',
                'jenis_kelamin',
                'tempat_lahir',
                'tanggal_lahir',
                'status_pernikahan',
                'kontak_darurat',
                'ketersediaan_mulai_bekerja',
                'kesediaan_kerja_shift',
                'ketersediaan_relokasi',
                'sim',
                'organisasi',
                'prestasi',
                'pengalaman_proyek',
            ];
            foreach ($optionalScalarFields as $field) {
                if ($request->has($field)) {
                    $attributes[$field] = $validated[$field] ?? null;
                }
            }

            if ($request->has('alamat_ktp') || $request->has('domisili_sama_ktp') || $request->has('alamat_domisili')) {
                $attributes['alamat_ktp'] = $alamatKtp;
                $attributes['domisili_sama_ktp'] = $domisiliSamaKtp;
                $attributes['alamat_domisili'] = $alamatDomisili;
            }

            foreach (['riwayat_pendidikan', 'riwayat_pekerjaan'] as $listField) {
                if ($request->has($listField)) {
                    $rows = is_array($validated[$listField] ?? null) ? array_values($validated[$listField]) : [];
                    $attributes[$listField] = $rows;
                }
            }

            foreach (['keahlian', 'bahasa', 'sertifikasi', 'pelatihan'] as $listField) {
                if ($request->has($listField) || $request->hasFile("{$listField}_files")) {
                    $rows = is_array($validated[$listField] ?? null) ? array_values($validated[$listField]) : [];
                    $uploadedList = $request->file("{$listField}_files", []);
                    foreach ($rows as $idx => &$row) {
                        if (! is_array($row)) {
                            continue;
                        }
                        if (is_array($uploadedList) && isset($uploadedList[$idx]) && $uploadedList[$idx] !== null) {
                            $uploadedFile = $uploadedList[$idx];
                            $row['file_path'] = $uploadedFile->store("kandidat-lampiran/{$listField}", 'public');
                            $row['file_name'] = $uploadedFile->getClientOriginalName();
                        } elseif (! empty($row['remove_file'])) {
                            $row['file_path'] = null;
                            $row['file_name'] = null;
                        }
                        unset($row['remove_file'], $row['file_url'], $row['_file']);
                    }
                    unset($row);
                    $attributes[$listField] = $rows;
                }
            }

            if ($request->has('keterangan_pemberkasan')) {
                $attributes['keterangan_berkas'] = $validated['keterangan_pemberkasan'] ?? null;
            }

            $uploadedAny = false;
            foreach (Kandidat::DOCUMENT_MAP as $inputKey => $column) {
                if ($request->hasFile($inputKey)) {
                    $attributes[$column] = $request->file($inputKey)->store('kandidat-berkas', 'public');
                    $uploadedAny = true;
                }
            }

            if ($uploadedAny) {
                $attributes['berkas_updated_at'] = now();
            }

            return Kandidat::updateOrCreate(
                ['user_id' => $user->id],
                $attributes
            );
        });

        // Sinkronkan ke pemberkasan_mcus HANYA jika kandidat sudah masuk tahap Pemberkasan/MCU atau Diterima
        $kandidat->loadMissing('user');
        $eligibleLamaran = Lamaran::query()
            ->whereIn('status', ['mcu', 'accepted'])
            ->where(function ($q) use ($kandidat): void {
                if (filled($kandidat->nik)) {
                    $q->where('nik', $kandidat->nik);
                }
                if (filled($kandidat->user?->email)) {
                    $q->orWhereRaw('LOWER(email) = ?', [strtolower((string) $kandidat->user->email)]);
                }
            })
            ->latest('created_at')
            ->first();

        if ($eligibleLamaran) {
            $kandidat->syncToPemberkasan($eligibleLamaran);
        }

        return response()->json([
            'message' => 'Biodata & berkas kandidat berhasil diperbarui.',
            'data' => $this->formatCandidateUser($user->fresh('kandidat') ?? $user),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCandidateProfileFields(?Kandidat $profile): array
    {
        $emptyAddress = [
            'jalan' => '',
            'kelurahan' => '',
            'kecamatan' => '',
            'kota' => '',
            'provinsi' => '',
            'kode_pos' => '',
        ];

        $alamatKtp = is_array($profile?->alamat_ktp)
            ? array_merge($emptyAddress, $profile->alamat_ktp)
            : $emptyAddress;
        $domisiliSamaKtp = $profile?->domisili_sama_ktp ?? true;
        $alamatDomisili = $domisiliSamaKtp
            ? $alamatKtp
            : (is_array($profile?->alamat_domisili)
                ? array_merge($emptyAddress, $profile->alamat_domisili)
                : $emptyAddress);

        return [
            'nik' => $profile?->nik ?? '',
            'no_hp' => $profile?->no_hp ?? '',
            'sumber_rekrutmen' => $profile?->sumber_rekrutmen ?? '',
            'sumber_rekrutmen_lainnya' => $profile?->sumber_rekrutmen_lainnya ?? '',
            'jenis_kelamin' => $profile?->jenis_kelamin ?? '',
            'tempat_lahir' => $profile?->tempat_lahir ?? '',
            'tanggal_lahir' => $profile?->tanggal_lahir?->format('Y-m-d') ?? '',
            'status_pernikahan' => $profile?->status_pernikahan ?? '',
            'kontak_darurat' => $profile?->kontak_darurat ?? '',
            'ketersediaan_mulai_bekerja' => $profile?->ketersediaan_mulai_bekerja ?? '',
            'kesediaan_kerja_shift' => $profile?->kesediaan_kerja_shift ?? '',
            'ketersediaan_relokasi' => $profile?->ketersediaan_relokasi ?? '',
            'sim' => $profile?->sim ?? '',
            'organisasi' => $profile?->organisasi ?? '',
            'prestasi' => $profile?->prestasi ?? '',
            'pengalaman_proyek' => $profile?->pengalaman_proyek ?? '',
            'domisili' => $profile?->domisili ?? '',
            'alamat_ktp' => $alamatKtp,
            'domisili_sama_ktp' => (bool) $domisiliSamaKtp,
            'alamat_domisili' => $alamatDomisili,
            'pendidikan' => $profile?->pendidikan ?? 'SMA/SMK',
            'riwayat_pendidikan' => is_array($profile?->riwayat_pendidikan) ? array_values($profile->riwayat_pendidikan) : [],
            'pengalaman' => $profile?->pengalaman ?? '',
            'riwayat_pekerjaan' => is_array($profile?->riwayat_pekerjaan) ? array_values($profile->riwayat_pekerjaan) : [],
            'keahlian' => $this->enrichSectionFileUrls($profile?->keahlian),
            'bahasa' => $this->enrichSectionFileUrls($profile?->bahasa),
            'sertifikasi' => $this->enrichSectionFileUrls($profile?->sertifikasi),
            'pelatihan' => $this->enrichSectionFileUrls($profile?->pelatihan),
        ];
    }

    /**
     * @param  mixed  $items
     * @return list<array<string, mixed>>
     */
    private function enrichSectionFileUrls(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_map(function ($row): array {
            if (! is_array($row)) {
                return [];
            }
            $path = isset($row['file_path']) && is_string($row['file_path']) && trim($row['file_path']) !== ''
                ? $row['file_path']
                : null;
            $row['file_path'] = $path;
            $row['file_name'] = isset($row['file_name']) && is_string($row['file_name']) ? $row['file_name'] : null;
            $row['file_url'] = $path !== null ? Storage::disk('public')->url($path) : null;

            return $row;
        }, $items));
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCandidateUser(User $user): array
    {
        $user->loadMissing('kandidat');

        return array_merge([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->getRoleNames()->first() ?? 'Kandidat',
        ], $this->formatCandidateProfileFields($user->kandidat));
    }
}
