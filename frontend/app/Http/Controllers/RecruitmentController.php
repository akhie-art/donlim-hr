<?php

namespace App\Http\Controllers;

use App\Services\HrApiService;
use App\Services\PsikotesSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class RecruitmentController extends Controller
{
    public function __construct(
        private readonly HrApiService $hrApi,
        private readonly PsikotesSessionService $psikotesSession,
    ) {}

    public function karier(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $departemenId = $request->query('departemen_id');

        $params = [
            'status' => 'open',
            'per_page' => 24,
            'sort_by' => 'created_at',
            'sort_dir' => 'desc',
        ];
        if ($search !== '') {
            $params['search'] = $search;
        }
        if ($departemenId) {
            $params['departemen_id'] = (int) $departemenId;
        }

        $lowongans = $this->hrApi->getList('lowongans', $params);
        $departemens = $this->hrApi->getList('departemens', ['all' => 1]);

        return Inertia::render('recruitment/karier', [
            'lowongans' => $lowongans['ok'] ? $lowongans['data'] : [],
            'departemens' => $departemens['ok'] ? $departemens['data'] : [],
            'search' => $search,
            'selectedDepartemenId' => $departemenId ? (int) $departemenId : null,
            'apiError' => $lowongans['error'] ?? $departemens['error'],
        ]);
    }

    public function magang(): Response
    {
        $lowongans = $this->hrApi->getList('lowongans', [
            'status' => 'open',
            'tipe' => 'magang',
            'per_page' => 24,
            'sort_by' => 'created_at',
            'sort_dir' => 'desc',
        ]);

        return Inertia::render('recruitment/magang', [
            'lowongans' => $lowongans['ok'] ? $lowongans['data'] : [],
            'apiError' => $lowongans['error'],
        ]);
    }

    public function berita(): Response
    {
        $posts = $this->hrApi->getList('news-posts', [
            'is_published' => 1,
            'per_page' => 24,
            'sort_by' => 'published_at',
            'sort_dir' => 'desc',
        ]);

        return Inertia::render('recruitment/berita', [
            'newsPosts' => $posts['ok'] ? $posts['data'] : [],
            'documents' => [],
            'apiError' => $posts['error'],
        ]);
    }

    public function beritaDetail(string $slug): Response
    {
        $posts = $this->hrApi->getList('news-posts', [
            'is_published' => 1,
            'search' => $slug,
            'per_page' => 20,
        ]);

        $newsPost = null;
        if ($posts['ok'] && is_array($posts['data'])) {
            $newsPost = collect($posts['data'])->first(
                fn ($p) => is_array($p) && ($p['slug'] ?? '') === $slug
            );
        }

        return Inertia::render('recruitment/berita-detail', [
            'slug' => $slug,
            'newsPost' => $newsPost,
        ]);
    }

    public function statusLamaran(Request $request): Response
    {
        $query = trim((string) $request->query('nik', ''));
        $statusResult = null;
        $apiError = null;

        if ($query !== '') {
            $statusRes = $this->hrApi->lookupLamaranStatus($query);
            if (! $statusRes['ok']) {
                $apiError = $statusRes['error'];
            } else {
                $statusResult = is_array($statusRes['data']) ? $statusRes['data'] : ['found' => false];
            }
        }

        return Inertia::render('recruitment/status-lamaran', [
            'nik' => $query,
            'statusResult' => $statusResult,
            'apiError' => $apiError,
        ]);
    }

    public function psikotes(Request $request): Response|RedirectResponse
    {
        if ($request->session()->has(CandidatePortalController::SESSION_KEY)) {
            return redirect('/kandidat/psikotes');
        }

        if ($request->query->has('token')) {
            return redirect('/psikotes');
        }

        $resolved = $this->psikotesSession->resolveSessionExam($request);

        return Inertia::render('recruitment/psikotes', [
            'token' => $resolved['token'],
            'nik' => trim((string) ($request->query('nik') ?: $request->session()->get('psikotes_nik', ''))),
            'ujian' => $resolved['ujian'],
            'apiError' => $resolved['error'],
        ]);
    }

    public function startPsikotes(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'string', 'max:32'],
        ], [
            'token.required' => 'Token psikotes wajib diisi.',
        ]);

        $token = strtoupper(trim($validated['token']));
        $nik = trim((string) ($validated['nik'] ?? ''));

        $tokenRes = $this->hrApi->getList('ujian-tokens', [
            'search' => $token,
            'is_active' => 1,
            'per_page' => 10,
        ]);

        if (! $tokenRes['ok']) {
            return back()->withErrors([
                'token' => $tokenRes['error'] ?? 'Gagal menghubungi Backend HR.',
            ]);
        }

        $tokenList = is_array($tokenRes['data']) ? $tokenRes['data'] : [];
        $matchedToken = collect($tokenList)->first(
            fn ($t) => is_array($t) && strtoupper((string) ($t['token'] ?? '')) === $token
        );

        if (! $matchedToken) {
            return back()->withErrors([
                'token' => 'Token psikotes tidak ditemukan atau sudah tidak aktif.',
            ]);
        }

        if (($tokenValidationError = $this->psikotesSession->validateExamToken($matchedToken)) !== null) {
            return back()->withErrors([
                'token' => $tokenValidationError,
            ]);
        }

        $portalCandidate = $request->session()->get(CandidatePortalController::SESSION_KEY);
        $isPortalLoggedIn = is_array($portalCandidate) && ! empty($portalCandidate['id']);

        if ($isPortalLoggedIn && empty($matchedToken['psikotes_id']) && ! empty($matchedToken['ujian_id'])) {
            return back()->withErrors([
                'token' => 'Token ini adalah token Daftar Ujian, bukan token Psikotes. Silakan gunakan token Psikotes (awalan PSI-) dari tim HR.',
            ]);
        }
        $nikToCheck = $nik !== ''
            ? $nik
            : ($isPortalLoggedIn ? trim((string) ($portalCandidate['nik'] ?? '')) : '');
        $emailToCheck = $isPortalLoggedIn
            ? trim((string) ($portalCandidate['email'] ?? ''))
            : '';

        if ($nikToCheck !== '' || $emailToCheck !== '') {
            $overview = $this->hrApi->getCandidateOverview(
                $nikToCheck !== '' ? $nikToCheck : null,
                $emailToCheck !== '' ? $emailToCheck : null,
            );
            $riwayat = is_array($overview['data']['riwayat_psikotes'] ?? null)
                ? $overview['data']['riwayat_psikotes']
                : [];
            $alreadyDone = collect($riwayat)->contains(
                fn ($r): bool => is_array($r)
                    && strtoupper(trim((string) ($r['token_ujian'] ?? ''))) === $token
            );

            if ($alreadyDone) {
                return back()->withErrors([
                    'token' => 'Anda sudah menyelesaikan psikotes untuk token ini dan tidak dapat mengikuti tes ulang.',
                ]);
            }
        }

        $request->session()->put('psikotes_token', $token);
        $request->session()->put('psikotes_started_at', now()->format('Y-m-d H:i:s'));
        if ($nikToCheck !== '') {
            $request->session()->put('psikotes_nik', $nikToCheck);
        } else {
            $request->session()->forget('psikotes_nik');
        }

        return redirect($isPortalLoggedIn ? '/kandidat/psikotes' : '/psikotes');
    }

    public function cancelPsikotes(Request $request): RedirectResponse
    {
        $request->session()->forget(['psikotes_token', 'psikotes_started_at', 'psikotes_nik']);

        $redirectTo = $request->session()->has(CandidatePortalController::SESSION_KEY)
            ? '/kandidat/psikotes'
            : '/psikotes';

        return redirect($redirectTo);
    }

    public function submitPsikotes(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ujian_id' => ['nullable', 'integer'],
            'psikotes_id' => ['nullable', 'integer'],
            'source_type' => ['nullable', 'string', 'in:ujian,psikotes'],
            'token' => ['nullable', 'string', 'max:100'],
            'nama_ujian' => ['required', 'string', 'max:200'],
            'total_soal' => ['required', 'integer', 'min:0'],
            'jawaban' => ['nullable', 'array'],
            'kraepelin_result' => ['nullable', 'array'],
            'disc_result' => ['nullable', 'array'],
            'grafis_result' => ['nullable', 'array'],
        ]);

        $portalCandidate = $request->session()->get(CandidatePortalController::SESSION_KEY);
        $isPortalLoggedIn = is_array($portalCandidate) && ! empty($portalCandidate['id']);

        $token = strtoupper(trim((string) ($request->session()->get('psikotes_token') ?: ($validated['token'] ?? ''))));
        $nik = trim((string) ($request->session()->get('psikotes_nik') ?: ($isPortalLoggedIn ? ($portalCandidate['nik'] ?? '') : '')));
        $namaPeserta = $isPortalLoggedIn ? trim((string) ($portalCandidate['name'] ?? '')) : '';
        $jawaban = is_array($validated['jawaban'] ?? null) ? $validated['jawaban'] : [];
        $kraepelinResult = is_array($validated['kraepelin_result'] ?? null) ? $validated['kraepelin_result'] : null;
        $terjawab = $kraepelinResult !== null
            ? (int) ($kraepelinResult['total_dijawab'] ?? 0)
            : collect($jawaban)->filter(fn ($v) => $v !== null && $v !== '')->count();
        $waktuMulai = (string) ($request->session()->get('psikotes_started_at') ?: now()->format('Y-m-d H:i:s'));

        $submitPayload = [
            'source_type' => $validated['source_type'] ?? null,
            'token' => $token !== '' ? $token : null,
            'nama_ujian' => $validated['nama_ujian'],
            'nama_peserta' => $namaPeserta !== '' ? $namaPeserta : null,
            'nik' => $nik !== '' ? $nik : null,
            'waktu_mulai' => $waktuMulai,
            'jawaban' => $jawaban,
            'kraepelin_result' => $kraepelinResult,
            'disc_result' => is_array($validated['disc_result'] ?? null) ? $validated['disc_result'] : null,
            'grafis_result' => is_array($validated['grafis_result'] ?? null) ? $validated['grafis_result'] : null,
        ];

        if (($validated['source_type'] ?? null) === 'psikotes' || ! empty($validated['psikotes_id'])) {
            $submitPayload['psikotes_id'] = (int) ($validated['psikotes_id'] ?: $validated['ujian_id']);
        } else {
            $submitPayload['ujian_id'] = (int) $validated['ujian_id'];
        }

        $submitRes = $this->hrApi->submitPsikotesBatch($submitPayload);

        $synced = (bool) $submitRes['ok'];
        $syncNote = $synced ? null : ($submitRes['error'] ?? 'Gagal menyimpan hasil psikotes ke Backend HR.');

        $request->session()->forget(['psikotes_token', 'psikotes_started_at', 'psikotes_nik']);

        $redirectTo = $isPortalLoggedIn ? '/kandidat/psikotes' : '/psikotes';

        return redirect($redirectTo)->with('psikotes_success', [
            'nama_ujian' => $validated['nama_ujian'],
            'token' => $token,
            'total_soal' => (int) $validated['total_soal'],
            'terjawab' => $terjawab,
            'waktu_selesai' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'synced' => $synced,
            'sync_note' => $syncNote,
        ]);
    }

    public function lamar(Request $request): Response|RedirectResponse
    {
        $sessionCandidate = $request->session()->get(CandidatePortalController::SESSION_KEY);
        if (! is_array($sessionCandidate) || empty($sessionCandidate['id'])) {
            return redirect('/kandidat/masuk')->with(
                'kandidat_notice',
                'Silakan masuk atau daftar akun kandidat terlebih dahulu untuk melamar lowongan melalui Portal Kandidat.',
            );
        }

        $posisi = trim((string) $request->query('posisi', ''));
        $lowonganId = $request->query('lowongan_id');
        $lowongans = $this->hrApi->getList('lowongans', ['status' => 'open', 'all' => 1]);

        $lowonganList = $lowongans['ok'] && is_array($lowongans['data']) ? $lowongans['data'] : [];

        $candidateProfile = [
            'nama_lengkap' => (string) ($sessionCandidate['name'] ?? ''),
            'nik' => (string) ($sessionCandidate['nik'] ?? ''),
            'no_hp' => (string) ($sessionCandidate['no_hp'] ?? ''),
            'email' => (string) ($sessionCandidate['email'] ?? ''),
            'domisili' => (string) ($sessionCandidate['domisili'] ?? ''),
            'pendidikan' => (string) ($sessionCandidate['pendidikan'] ?? 'SMA/SMK'),
            'pengalaman' => (string) ($sessionCandidate['pengalaman'] ?? ''),
        ];

        return Inertia::render('recruitment/lamar', [
            'posisi' => $posisi,
            'lowonganId' => $lowonganId ? (int) $lowonganId : null,
            'posisis' => collect($lowonganList)
                ->map(fn ($l) => ['id' => $l['id'], 'nama' => $l['judul'] ?? ($l['posisi']['nama'] ?? '')])
                ->filter(fn ($l) => $l['nama'] !== '')
                ->values()
                ->all(),
            'candidateProfile' => $candidateProfile,
        ]);
    }

    public function submitLamaran(Request $request): RedirectResponse
    {
        $sessionCandidate = $request->session()->get(CandidatePortalController::SESSION_KEY);
        if (! is_array($sessionCandidate) || empty($sessionCandidate['id'])) {
            return redirect('/kandidat/masuk')->with(
                'kandidat_notice',
                'Silakan masuk atau daftar akun kandidat terlebih dahulu untuk mengirim lamaran melalui Portal Kandidat.',
            );
        }

        $validated = $request->validate([
            'lowongan_id' => ['nullable', 'integer'],
            'posisi' => ['required', 'string', 'max:150'],
            'nama_lengkap' => ['required', 'string', 'max:150'],
            'nik' => ['required', 'digits:16'],
            'no_hp' => ['required', 'string', 'min:9', 'max:20'],
            'email' => ['required', 'email', 'max:150'],
            'domisili' => ['required', 'string', 'max:120'],
            'pendidikan' => ['required', 'string', 'max:80'],
            'pengalaman' => ['nullable', 'string', 'max:1000'],
            'cv' => ['required', 'file', 'mimes:pdf', 'max:2048'],
            'persetujuan' => ['accepted'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'cv.required' => 'File CV (PDF) wajib diunggah.',
            'cv.mimes' => 'File CV harus berformat PDF.',
            'cv.max' => 'Ukuran file CV tidak boleh lebih dari 2 MB.',
            'persetujuan.accepted' => 'Anda harus menyetujui pernyataan keaslian data.',
        ], [
            'posisi' => 'Posisi yang dilamar',
            'nama_lengkap' => 'Nama lengkap',
            'nik' => 'NIK',
            'no_hp' => 'No. WhatsApp',
            'email' => 'Email',
            'domisili' => 'Domisili',
            'pendidikan' => 'Pendidikan terakhir',
            'pengalaman' => 'Pengalaman kerja',
            'cv' => 'File CV',
        ]);

        $payload = [
            'posisi' => $validated['posisi'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'nik' => $validated['nik'],
            'no_hp' => $validated['no_hp'],
            'email' => $validated['email'],
            'domisili' => $validated['domisili'],
            'pendidikan' => $validated['pendidikan'],
            'pengalaman' => $validated['pengalaman'] ?? '',
        ];

        if (! empty($validated['lowongan_id'])) {
            $payload['lowongan_id'] = (string) $validated['lowongan_id'];
        }

        $result = $this->hrApi->createWithFile('lamarans', $payload, $request->file('cv'), 'cv');

        if (! $result['ok']) {
            if (! empty($result['errors'])) {
                return back()->withErrors($result['errors'])->withInput();
            }

            return back()->withErrors([
                'api' => $result['error'] ?? 'Gagal mengirim lamaran ke Backend HR.',
            ])->withInput();
        }

        $saved = is_array($result['data']) ? $result['data'] : [];

        return back()->with('lamaran_success', [
            'kode_registrasi' => $saved['kode_registrasi'] ?? ('DLM-'.now()->format('Ymd').'-'.strtoupper(substr(md5($validated['nik'].now()->timestamp), 0, 5))),
            'nama_lengkap' => $saved['nama_lengkap'] ?? $validated['nama_lengkap'],
            'posisi' => $saved['posisi'] ?? $validated['posisi'],
            'nik' => $saved['nik'] ?? $validated['nik'],
        ]);
    }

    public function pemberkasanMcu(Request $request): Response
    {
        $nik = preg_replace('/\D/', '', (string) $request->query('nik', '')) ?? '';
        $nama = trim((string) $request->query('nama', ''));
        $noHp = trim((string) $request->query('no_hp', ''));

        if (strlen($nik) === 16 && ($noHp === '' || $nama === '')) {
            $lamaranRes = $this->hrApi->getList('lamarans', [
                'nik' => $nik,
                'per_page' => 1,
                'sort_by' => 'created_at',
                'sort_dir' => 'desc',
            ]);

            if ($lamaranRes['ok'] && is_array($lamaranRes['data']) && isset($lamaranRes['data'][0]) && is_array($lamaranRes['data'][0])) {
                $latest = $lamaranRes['data'][0];
                if ($nama === '' && ! empty($latest['nama_lengkap'])) {
                    $nama = (string) $latest['nama_lengkap'];
                }
                if ($noHp === '' && ! empty($latest['no_hp'])) {
                    $noHp = (string) $latest['no_hp'];
                }
            }
        }

        return Inertia::render('recruitment/pemberkasan-mcu', [
            'initialNik' => $nik,
            'initialNama' => $nama,
            'initialNoHp' => $noHp,
        ]);
    }

    public function submitPemberkasanMcu(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nik' => ['required', 'digits:16'],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'no_hp' => ['required', 'string', 'min:9', 'max:50'],
            'ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'kk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'ijazah' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'pas_foto' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'skck' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'npwp_bpjs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'mcu_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'keterangan_pemberkasan' => ['nullable', 'string', 'max:2000'],
            'persetujuan' => ['accepted'],
        ], [
            'required' => ':attribute wajib diunggah atau diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'min.string' => ':attribute minimal :min karakter.',
            'mimes' => 'Format :attribute tidak didukung (:values).',
            'max.file' => 'Ukuran :attribute maksimal 2 MB.',
            'persetujuan.accepted' => 'Anda harus menyetujui pernyataan kebenaran data.',
        ], [
            'nik' => 'NIK KTP',
            'nama_lengkap' => 'Nama lengkap',
            'no_hp' => 'No. HP',
            'ktp' => 'File KTP',
            'kk' => 'File Kartu Keluarga (KK)',
            'ijazah' => 'File Ijazah Terakhir',
            'pas_foto' => 'Pas Foto Latar Merah',
            'skck' => 'File SKCK',
            'npwp_bpjs' => 'File NPWP / BPJS',
            'mcu_file' => 'File Bukti MCU',
        ]);

        $fileKeys = ['ktp', 'kk', 'ijazah', 'pas_foto', 'skck', 'npwp_bpjs', 'mcu_file'];
        $files = [];
        $uploadedLabels = [];
        $labelMap = [
            'ktp' => 'KTP',
            'kk' => 'Kartu Keluarga (KK)',
            'ijazah' => 'Ijazah Terakhir',
            'pas_foto' => 'Pas Foto Latar Merah',
            'skck' => 'SKCK Aktif',
            'npwp_bpjs' => 'NPWP / BPJS',
            'mcu_file' => 'Bukti / Surat MCU',
        ];

        foreach ($fileKeys as $key) {
            $uploaded = $request->file($key);
            if ($uploaded instanceof UploadedFile) {
                $files[$key] = $uploaded;
                $uploadedLabels[] = $labelMap[$key];
            }
        }

        $payload = [
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'no_hp' => $validated['no_hp'],
            'jenis_kegiatan' => isset($files['mcu_file']) ? 'PEMBERKASAN_MCU' : 'PEMBERKASAN',
            'keterangan_pemberkasan' => $validated['keterangan_pemberkasan'] ?? '',
        ];

        $result = $this->hrApi->createWithFiles('pemberkasan-mcus', $payload, $files);

        if (! $result['ok']) {
            if (! empty($result['errors'])) {
                return back()->withErrors($result['errors'])->withInput();
            }

            return back()->withErrors([
                'api' => $result['error'] ?? 'Gagal mengirim berkas pemberkasan ke Backend HR.',
            ])->withInput();
        }

        return back()->with('pemberkasan_mcu_success', [
            'nik' => $validated['nik'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'no_hp' => $validated['no_hp'],
            'uploaded_files' => $uploadedLabels,
            'submitted_at' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
        ]);
    }

    public function submitKontak(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'perusahaan' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'topik' => ['required', 'string', 'max:100'],
            'pesan' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'min.string' => ':attribute minimal :min karakter.',
        ], [
            'nama' => 'Nama lengkap',
            'perusahaan' => 'Perusahaan',
            'email' => 'Email',
            'telepon' => 'No. telepon',
            'topik' => 'Topik',
            'pesan' => 'Pesan',
        ]);

        $res = $this->hrApi->create('pesan-kontaks', [
            'nama' => trim($validated['nama']),
            'perusahaan' => trim((string) ($validated['perusahaan'] ?? '')) ?: null,
            'email' => strtolower(trim($validated['email'])),
            'telepon' => trim((string) ($validated['telepon'] ?? '')) ?: null,
            'topik' => trim($validated['topik']),
            'pesan' => trim($validated['pesan']),
        ]);

        if (! $res['ok']) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors'])->withInput();
            }

            return back()->withErrors([
                'api' => $res['error'] ?? 'Gagal mengirim pesan kontak ke server.',
            ])->withInput();
        }

        $saved = is_array($res['data']) ? $res['data'] : [];

        return back()->with('kontak_success', [
            'kode_inquiry' => (string) ($saved['kode_inquiry'] ?? '-'),
            'nama' => $validated['nama'],
            'perusahaan' => trim((string) ($validated['perusahaan'] ?? '')) ?: null,
            'topik' => $validated['topik'],
            'submitted_at' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
        ]);
    }

    public function cekStatusKontak(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if ($query === '') {
            return response()->json([
                'query' => '',
                'mode' => 'kode',
                'items' => [],
                'error' => 'Masukkan Kode Inquiry atau Email yang digunakan saat mengirim pesan.',
            ], 422);
        }

        $isEmail = filter_var($query, FILTER_VALIDATE_EMAIL) !== false;
        $params = $isEmail
            ? ['email' => strtolower($query), 'all' => 1]
            : ['kode_inquiry' => strtoupper($query), 'all' => 1];

        $res = $this->hrApi->getList('pesan-kontaks', $params);
        $rawItems = $res['ok'] && is_array($res['data']) ? $res['data'] : [];

        $items = collect($rawItems)
            ->filter(fn (mixed $item): bool => is_array($item))
            ->map(function (array $item): array {
                $createdAt = null;
                $rawDate = $item['created_at'] ?? null;
                if (is_string($rawDate) && trim($rawDate) !== '') {
                    try {
                        $createdAt = Carbon::parse($rawDate)
                            ->timezone('Asia/Jakarta')
                            ->format('d M Y, H:i').' WIB';
                    } catch (\Throwable) {
                        $createdAt = $rawDate;
                    }
                }

                return [
                    'kode_inquiry' => (string) ($item['kode_inquiry'] ?? '-'),
                    'perusahaan' => is_string($item['perusahaan'] ?? null) && trim($item['perusahaan']) !== ''
                        ? trim($item['perusahaan'])
                        : null,
                    'topik' => (string) ($item['topik'] ?? 'general'),
                    'status' => (string) ($item['status'] ?? 'baru'),
                    'catatan_admin' => is_string($item['catatan_admin'] ?? null) && trim($item['catatan_admin']) !== ''
                        ? trim($item['catatan_admin'])
                        : null,
                    'created_at' => $createdAt,
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'query' => $query,
            'mode' => $isEmail ? 'email' : 'kode',
            'items' => $items,
            'error' => $res['ok'] ? null : ($res['error'] ?? 'Gagal memeriksa status inquiry ke server.'),
        ]);
    }

    public function kemitraanKampus(Request $request): Response
    {
        $query = trim((string) $request->query('q', ''));
        $statusLookup = null;

        if ($query !== '') {
            $isEmail = filter_var($query, FILTER_VALIDATE_EMAIL) !== false;
            $params = $isEmail
                ? ['email' => strtolower($query), 'all' => 1]
                : ['kode_proposal' => strtoupper($query), 'all' => 1];

            $res = $this->hrApi->getList('proposal-kemitraans', $params);
            $rawItems = $res['ok'] && is_array($res['data']) ? $res['data'] : [];

            $items = collect($rawItems)
                ->filter(fn (mixed $item): bool => is_array($item))
                ->map(function (array $item): array {
                    $formatDate = static function (mixed $value): ?string {
                        if (! is_string($value) || trim($value) === '') {
                            return null;
                        }

                        try {
                            return Carbon::parse($value)
                                ->timezone('Asia/Jakarta')
                                ->format('d M Y, H:i').' WIB';
                        } catch (\Throwable) {
                            return $value;
                        }
                    };

                    return [
                        'kode_proposal' => (string) ($item['kode_proposal'] ?? '-'),
                        'nama_kampus' => (string) ($item['nama_kampus'] ?? '-'),
                        'jenis_program' => (string) ($item['jenis_program'] ?? 'lainnya'),
                        'status' => (string) ($item['status'] ?? 'menunggu'),
                        'catatan_hr' => is_string($item['catatan_hr'] ?? null) && trim($item['catatan_hr']) !== ''
                            ? trim($item['catatan_hr'])
                            : null,
                        'has_proposal_file' => ! empty($item['proposal_path']),
                        'created_at' => $formatDate($item['created_at'] ?? null),
                        'updated_at' => $formatDate($item['updated_at'] ?? null),
                    ];
                })
                ->values()
                ->all();

            $statusLookup = [
                'query' => $query,
                'mode' => $isEmail ? 'email' : 'kode',
                'items' => $items,
                'error' => $res['ok'] ? null : ($res['error'] ?? 'Gagal memeriksa status proposal ke Backend HR.'),
            ];
        }

        return Inertia::render('recruitment/kemitraan-kampus', [
            'statusLookup' => $statusLookup,
        ]);
    }

    public function submitProposalKemitraan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_kampus' => ['required', 'string', 'max:200'],
            'nama_pic' => ['required', 'string', 'max:150'],
            'posisi_pic' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'no_hp' => ['required', 'string', 'min:8', 'max:50'],
            'jenis_program' => ['required', 'string', 'max:100'],
            'deskripsi_program' => ['required', 'string', 'min:15', 'max:5000'],
            'proposal_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format :attribute tidak valid.',
            'min.string' => ':attribute minimal :min karakter.',
            'proposal_file.mimes' => 'File proposal harus berformat PDF, DOC, atau DOCX.',
            'proposal_file.max' => 'Ukuran file proposal maksimal 5 MB.',
        ], [
            'nama_kampus' => 'Nama kampus / institusi',
            'nama_pic' => 'Nama PIC',
            'posisi_pic' => 'Posisi PIC',
            'email' => 'Email resmi',
            'no_hp' => 'No. HP / WhatsApp',
            'jenis_program' => 'Jenis program',
            'deskripsi_program' => 'Deskripsi rencana kerja sama',
            'proposal_file' => 'Dokumen proposal',
        ]);

        $payload = [
            'nama_kampus' => trim($validated['nama_kampus']),
            'nama_pic' => trim($validated['nama_pic']),
            'posisi_pic' => trim((string) ($validated['posisi_pic'] ?? '')),
            'email' => strtolower(trim($validated['email'])),
            'no_hp' => trim($validated['no_hp']),
            'jenis_program' => trim($validated['jenis_program']),
            'deskripsi_program' => trim($validated['deskripsi_program']),
        ];

        $file = $request->file('proposal_file');
        $res = $file instanceof UploadedFile
            ? $this->hrApi->createWithFile('proposal-kemitraans', $payload, $file, 'proposal_file')
            : $this->hrApi->create('proposal-kemitraans', $payload);

        if (! $res['ok']) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors'])->withInput();
            }

            return back()->withErrors([
                'api' => $res['error'] ?? 'Gagal mengirim proposal kemitraan ke Backend HR.',
            ])->withInput();
        }

        $saved = is_array($res['data']) ? $res['data'] : [];

        return back()->with('proposal_kemitraan_success', [
            'kode_proposal' => (string) ($saved['kode_proposal'] ?? '-'),
            'nama_kampus' => $payload['nama_kampus'],
            'jenis_program' => $payload['jenis_program'],
            'submitted_at' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
        ]);
    }
}
