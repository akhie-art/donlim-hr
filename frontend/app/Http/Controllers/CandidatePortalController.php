<?php

namespace App\Http\Controllers;

use App\Services\HrApiService;
use App\Services\PsikotesSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CandidatePortalController extends Controller
{
    public const SESSION_KEY = 'kandidat_user';

    public function __construct(
        private readonly HrApiService $hrApi,
        private readonly PsikotesSessionService $psikotesSession,
    ) {}

    public function showLogin(Request $request): Response|RedirectResponse
    {
        if ($this->currentCandidate($request) !== null) {
            return redirect('/kandidat');
        }

        return Inertia::render('kandidat/login', [
            'googleEnabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email atau NIK KTP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $res = $this->hrApi->loginCandidate(trim($validated['identifier']), $validated['password']);

        if (! $res['ok'] || ! is_array($res['data'])) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors'])->onlyInput('identifier');
            }

            return back()->withErrors([
                'identifier' => $res['error'] ?? 'Email/NIK atau kata sandi tidak sesuai.',
            ])->onlyInput('identifier');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $res['data']);

        return redirect('/kandidat');
    }

    public function showRegister(Request $request): Response|RedirectResponse
    {
        if ($this->currentCandidate($request) !== null) {
            return redirect('/kandidat');
        }

        $pendingOtp = $request->session()->get('kandidat_pending_otp');

        return Inertia::render('kandidat/register', [
            'otpPendingEmail' => is_array($pendingOtp) ? ($pendingOtp['email'] ?? null) : null,
            'googlePending' => $request->session()->get('kandidat_google_pending'),
            'googleEnabled' => filled(config('services.google.client_id')) && filled(config('services.google.client_secret')),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $rawPhone = preg_replace('/\D/', '', (string) $request->input('no_hp', '')) ?? '';
        if (str_starts_with($rawPhone, '62')) {
            $rawPhone = '0' . substr($rawPhone, 2);
        }
        $request->merge(['no_hp' => $rawPhone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'email' => ['required', 'email', 'max:255'],
            'no_hp' => ['required', 'digits_between:10,13'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'digits_between' => ':attribute harus terdiri dari :min sampai :max digit angka.',
            'email' => 'Format :attribute tidak valid.',
            'min.string' => ':attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ], [
            'name' => 'Nama lengkap',
            'nik' => 'NIK KTP',
            'email' => 'Email',
            'no_hp' => 'No. HP / WhatsApp',
            'password' => 'Kata sandi',
        ]);

        $payload = [
            'name' => $validated['name'],
            'nik' => $validated['nik'],
            'email' => strtolower(trim($validated['email'])),
            'no_hp' => $validated['no_hp'],
            'password' => $validated['password'],
        ];

        $res = $this->hrApi->requestCandidateOtp($payload);

        if (! $res['ok']) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors'])->withInput();
            }

            return back()->withErrors([
                'email' => $res['error'] ?? 'Gagal mengirim kode verifikasi ke email Anda.',
            ])->withInput();
        }

        $request->session()->put('kandidat_pending_otp', $payload);

        return redirect('/kandidat/daftar')
            ->with('kandidat_notice', $res['data']['message'] ?? "Kode verifikasi 6 digit telah dikirim ke {$payload['email']}.");
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi 6 digit wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 digit angka.',
        ]);

        $pending = $request->session()->get('kandidat_pending_otp');
        $email = is_array($pending) ? ($pending['email'] ?? null) : null;

        if (! $email) {
            return redirect('/kandidat/daftar')->withErrors([
                'email' => 'Sesi pendaftaran berakhir. Silakan isi form pendaftaran kembali.',
            ]);
        }

        $res = $this->hrApi->verifyCandidateOtp($email, $validated['code']);

        if (! $res['ok'] || ! is_array($res['data'])) {
            return back()->withErrors(
                ! empty($res['errors']) ? $res['errors'] : ['code' => $res['error'] ?? 'Kode verifikasi tidak valid.']
            );
        }

        $request->session()->forget('kandidat_pending_otp');
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $res['data']);

        return redirect('/kandidat');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('kandidat_pending_otp');
        if (! is_array($pending) || empty($pending['email'])) {
            return redirect('/kandidat/daftar')->withErrors([
                'email' => 'Sesi pendaftaran berakhir. Silakan daftar ulang.',
            ]);
        }

        $res = $this->hrApi->requestCandidateOtp($pending);

        if (! $res['ok']) {
            return back()->withErrors([
                'code' => $res['error'] ?? 'Gagal mengirim ulang kode verifikasi.',
            ]);
        }

        return back()->with('kandidat_notice', $res['data']['message'] ?? 'Kode verifikasi baru telah dikirim ke email Anda.');
    }

    public function cancelOtp(Request $request): RedirectResponse
    {
        $request->session()->forget(['kandidat_pending_otp', 'kandidat_google_pending']);

        return redirect('/kandidat/daftar');
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $clientId = (string) config('services.google.client_id');
        $clientSecret = (string) config('services.google.client_secret');
        $redirectUri = $this->resolveGoogleRedirectUri($request);

        if ($clientId === '' || $clientSecret === '') {
            return back()->with('kandidat_notice', 'Login Google belum dikonfigurasi. Tambahkan GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di file .env frontend.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?' . $query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $state) || $code === '') {
            $msg = 'Autentikasi Google dibatalkan atau state sesi tidak valid. Silakan coba lagi.';
            Log::warning('Google OAuth state/code mismatch', [
                'has_expected' => $expectedState !== '',
                'has_state' => $state !== '',
                'has_code' => $code !== '',
            ]);

            return redirect('/kandidat/masuk')
                ->with('kandidat_notice', $msg)
                ->withErrors(['identifier' => $msg]);
        }

        $tokenRes = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
            'redirect_uri' => $this->resolveGoogleRedirectUri($request),
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenRes->successful() || empty($tokenRes->json('access_token'))) {
            $msg = 'Gagal menukar token autentikasi dengan Google.';
            Log::warning('Google OAuth token exchange failed', [
                'status' => $tokenRes->status(),
                'body' => $tokenRes->body(),
            ]);

            return redirect('/kandidat/masuk')
                ->with('kandidat_notice', $msg)
                ->withErrors(['identifier' => $msg]);
        }

        $profileRes = Http::withToken($tokenRes->json('access_token'))
            ->timeout(15)
            ->get('https://www.googleapis.com/oauth2/v2/userinfo');

        if (! $profileRes->successful() || empty($profileRes->json('email'))) {
            $msg = 'Gagal mengambil profil email dari akun Google.';
            Log::warning('Google OAuth userinfo failed', [
                'status' => $profileRes->status(),
            ]);

            return redirect('/kandidat/masuk')
                ->with('kandidat_notice', $msg)
                ->withErrors(['identifier' => $msg]);
        }

        $res = $this->hrApi->googleAuthCandidate([
            'google_id' => (string) $profileRes->json('id'),
            'email' => (string) $profileRes->json('email'),
            'name' => (string) ($profileRes->json('name') ?: $profileRes->json('email')),
        ]);

        if (! $res['ok'] || ! is_array($res['data'])) {
            $msg = $res['error'] ?? 'Gagal memproses akun Google.';
            Log::warning('Google OAuth backend googleAuthCandidate failed', [
                'status' => $res['status'] ?? null,
                'error' => $msg,
            ]);

            return redirect('/kandidat/masuk')
                ->with('kandidat_notice', $msg)
                ->withErrors(['identifier' => $msg]);
        }

        if (! empty($res['data']['needs_registration_details'])) {
            $googleProfile = $res['data']['google_profile'] ?? [];
            $googleProfile['otp_verified'] = false;
            $request->session()->put('kandidat_google_pending', $googleProfile);

            return redirect('/kandidat/daftar')
                ->with('kandidat_notice', $res['data']['message'] ?? 'Kode verifikasi 6 digit telah dikirim ke email Google Anda.');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $res['data']);

        return redirect('/kandidat');
    }

    public function verifyGoogleOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('kandidat_google_pending');
        if (! is_array($pending) || empty($pending['email'])) {
            return redirect('/kandidat/daftar')->withErrors([
                'email' => 'Sesi Google berakhir. Silakan ulangi daftar dengan Google.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ], [
            'code.required' => 'Kode verifikasi 6 digit wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 digit angka.',
        ]);

        $res = $this->hrApi->verifyGoogleOtp($pending['email'], $validated['code']);
        if (! $res['ok']) {
            return back()->withErrors(
                ! empty($res['errors']) ? $res['errors'] : ['code' => $res['error'] ?? 'Kode verifikasi tidak valid.']
            );
        }

        $pending['otp_verified'] = true;
        $request->session()->put('kandidat_google_pending', $pending);

        return redirect('/kandidat/daftar')
            ->with('kandidat_notice', $res['data']['message'] ?? 'Email Google terverifikasi! Silakan lengkapi NIK KTP dan No. HP Anda.');
    }

    public function resendGoogleOtp(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('kandidat_google_pending');
        if (! is_array($pending) || empty($pending['email']) || empty($pending['google_id'])) {
            return redirect('/kandidat/daftar')->withErrors([
                'email' => 'Sesi Google berakhir. Silakan ulangi daftar dengan Google.',
            ]);
        }

        $res = $this->hrApi->resendGoogleOtp([
            'google_id' => $pending['google_id'],
            'email' => $pending['email'],
            'name' => $pending['name'] ?? $pending['email'],
        ]);

        if (! $res['ok']) {
            return back()->withErrors([
                'code' => $res['error'] ?? 'Gagal mengirim ulang kode verifikasi.',
            ]);
        }

        return back()->with('kandidat_notice', $res['data']['message'] ?? 'Kode verifikasi baru telah dikirim ke email Google Anda.');
    }

    public function completeGoogleRegister(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('kandidat_google_pending');
        if (! is_array($pending) || empty($pending['email']) || empty($pending['google_id'])) {
            return redirect('/kandidat/daftar')->withErrors([
                'email' => 'Sesi Google berakhir. Silakan ulangi masuk dengan Google.',
            ]);
        }

        if (empty($pending['otp_verified'])) {
            return redirect('/kandidat/daftar')->withErrors([
                'code' => 'Silakan masukkan dan verifikasi kode OTP 6 digit terlebih dahulu.',
            ]);
        }

        $rawPhone = preg_replace('/\D/', '', (string) $request->input('no_hp', '')) ?? '';
        if (str_starts_with($rawPhone, '62')) {
            $rawPhone = '0' . substr($rawPhone, 2);
        }
        $request->merge(['no_hp' => $rawPhone]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'no_hp' => ['required', 'digits_between:10,13'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'required' => ':attribute wajib diisi.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'digits_between' => ':attribute harus terdiri dari :min sampai :max digit angka.',
            'min.string' => ':attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ], [
            'name' => 'Nama lengkap',
            'nik' => 'NIK KTP',
            'no_hp' => 'No. HP / WhatsApp',
            'password' => 'Kata sandi',
        ]);

        $res = $this->hrApi->googleAuthCandidate([
            'google_id' => $pending['google_id'],
            'email' => $pending['email'],
            'name' => $validated['name'],
            'nik' => $validated['nik'],
            'no_hp' => $validated['no_hp'],
            'password' => $validated['password'],
        ]);

        if (! $res['ok'] || ! is_array($res['data'])) {
            return back()->withErrors(
                ! empty($res['errors']) ? $res['errors'] : ['nik' => $res['error'] ?? 'Gagal melengkapi pendaftaran Google.']
            )->withInput();
        }

        $request->session()->forget('kandidat_google_pending');
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, $res['data']);

        return redirect('/kandidat');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        $request->session()->forget(self::SESSION_KEY);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function dashboard(Request $request): Response|RedirectResponse
    {
        return $this->renderPortalPage($request, 'kandidat/dashboard', includeDepartemens: true);
    }

    public function lamaran(Request $request): Response|RedirectResponse
    {
        return $this->renderPortalPage($request, 'kandidat/lamaran');
    }

    public function lowongan(Request $request): Response|RedirectResponse
    {
        return $this->renderPortalPage($request, 'kandidat/lowongan', includeDepartemens: true);
    }

    public function pemberkasan(Request $request): RedirectResponse
    {
        return redirect('/kandidat/profil');
    }

    public function psikotes(Request $request): Response|RedirectResponse
    {
        $resolved = $this->psikotesSession->resolveSessionExam($request, psikotesOnly: true);

        return $this->renderPortalPage(
            $request,
            'kandidat/psikotes',
            extraProps: [
                'activeToken' => $resolved['token'],
                'activeUjian' => $resolved['ujian'],
                'psikotesError' => $resolved['error'],
            ],
        );
    }

    public function profil(Request $request): Response|RedirectResponse
    {
        return $this->renderPortalPage($request, 'kandidat/profil');
    }

    /**
     * @param  array<string, mixed>  $extraProps
     */
    private function renderPortalPage(
        Request $request,
        string $component,
        bool $includeDepartemens = false,
        array $extraProps = [],
    ): Response|RedirectResponse {
        $candidate = $this->currentCandidate($request);
        if ($candidate === null) {
            return redirect('/kandidat/masuk');
        }

        $nik = is_string($candidate['nik'] ?? null) ? $candidate['nik'] : null;
        $email = is_string($candidate['email'] ?? null) ? $candidate['email'] : null;

        $overview = $this->hrApi->getCandidateOverview($nik, $email);
        $data = $overview['ok'] && is_array($overview['data']) ? $overview['data'] : [];

        $lowongansRes = $this->hrApi->getList('lowongans', [
            'status' => 'open',
            'per_page' => 24,
            'sort_by' => 'created_at',
            'sort_dir' => 'desc',
        ]);
        $departemensRes = $includeDepartemens
            ? $this->hrApi->getList('departemens', ['all' => 1])
            : ['ok' => true, 'data' => []];

        $profile = is_array($data['profile'] ?? null) ? $data['profile'] : [];
        $mergedCandidate = array_merge($candidate, $profile);
        $emptyAddress = [
            'jalan' => '',
            'kelurahan' => '',
            'kecamatan' => '',
            'kota' => '',
            'provinsi' => '',
            'kode_pos' => '',
        ];
        $alamatKtp = is_array($mergedCandidate['alamat_ktp'] ?? null)
            ? array_merge($emptyAddress, $mergedCandidate['alamat_ktp'])
            : $emptyAddress;
        $domisiliSamaKtp = array_key_exists('domisili_sama_ktp', $mergedCandidate)
            ? (bool) $mergedCandidate['domisili_sama_ktp']
            : true;
        $alamatDomisili = $domisiliSamaKtp
            ? $alamatKtp
            : (is_array($mergedCandidate['alamat_domisili'] ?? null)
                ? array_merge($emptyAddress, $mergedCandidate['alamat_domisili'])
                : $emptyAddress);

        return Inertia::render($component, array_merge([
            'candidate' => [
                'name' => (string) ($mergedCandidate['name'] ?? ''),
                'email' => (string) ($mergedCandidate['email'] ?? ''),
                'nik' => (string) ($mergedCandidate['nik'] ?? ''),
                'no_hp' => (string) ($mergedCandidate['no_hp'] ?? ''),
                'sumber_rekrutmen' => (string) ($mergedCandidate['sumber_rekrutmen'] ?? ''),
                'sumber_rekrutmen_lainnya' => (string) ($mergedCandidate['sumber_rekrutmen_lainnya'] ?? ''),
                'jenis_kelamin' => (string) ($mergedCandidate['jenis_kelamin'] ?? ''),
                'tempat_lahir' => (string) ($mergedCandidate['tempat_lahir'] ?? ''),
                'tanggal_lahir' => (string) ($mergedCandidate['tanggal_lahir'] ?? ''),
                'status_pernikahan' => (string) ($mergedCandidate['status_pernikahan'] ?? ''),
                'kontak_darurat' => (string) ($mergedCandidate['kontak_darurat'] ?? ''),
                'ketersediaan_mulai_bekerja' => (string) ($mergedCandidate['ketersediaan_mulai_bekerja'] ?? ''),
                'kesediaan_kerja_shift' => (string) ($mergedCandidate['kesediaan_kerja_shift'] ?? ''),
                'ketersediaan_relokasi' => (string) ($mergedCandidate['ketersediaan_relokasi'] ?? ''),
                'sim' => (string) ($mergedCandidate['sim'] ?? ''),
                'organisasi' => (string) ($mergedCandidate['organisasi'] ?? ''),
                'prestasi' => (string) ($mergedCandidate['prestasi'] ?? ''),
                'pengalaman_proyek' => (string) ($mergedCandidate['pengalaman_proyek'] ?? ''),
                'domisili' => (string) ($mergedCandidate['domisili'] ?? ''),
                'alamat_ktp' => $alamatKtp,
                'domisili_sama_ktp' => $domisiliSamaKtp,
                'alamat_domisili' => $alamatDomisili,
                'pendidikan' => (string) ($mergedCandidate['pendidikan'] ?? 'SMA/SMK'),
                'riwayat_pendidikan' => is_array($mergedCandidate['riwayat_pendidikan'] ?? null) ? array_values($mergedCandidate['riwayat_pendidikan']) : [],
                'pengalaman' => (string) ($mergedCandidate['pengalaman'] ?? ''),
                'riwayat_pekerjaan' => is_array($mergedCandidate['riwayat_pekerjaan'] ?? null) ? array_values($mergedCandidate['riwayat_pekerjaan']) : [],
                'keahlian' => is_array($mergedCandidate['keahlian'] ?? null) ? array_values($mergedCandidate['keahlian']) : [],
                'bahasa' => is_array($mergedCandidate['bahasa'] ?? null) ? array_values($mergedCandidate['bahasa']) : [],
                'sertifikasi' => is_array($mergedCandidate['sertifikasi'] ?? null) ? array_values($mergedCandidate['sertifikasi']) : [],
                'pelatihan' => is_array($mergedCandidate['pelatihan'] ?? null) ? array_values($mergedCandidate['pelatihan']) : [],
            ],
            'lamarans' => is_array($data['lamarans'] ?? null) ? $data['lamarans'] : [],
            'pemberkasanMcu' => is_array($data['pemberkasan_mcu'] ?? null) ? $data['pemberkasan_mcu'] : null,
            'riwayatPsikotes' => is_array($data['riwayat_psikotes'] ?? null) ? $data['riwayat_psikotes'] : [],
            'lowongans' => $lowongansRes['ok'] && is_array($lowongansRes['data']) ? $lowongansRes['data'] : [],
            'departemens' => $departemensRes['ok'] && is_array($departemensRes['data']) ? $departemensRes['data'] : [],
            'apiError' => $overview['error'],
        ], $extraProps));
    }

    public function submitLamaran(Request $request): RedirectResponse
    {
        $candidate = $this->currentCandidate($request);
        if ($candidate === null) {
            return redirect('/kandidat/masuk');
        }

        $validated = $request->validate([
            'lowongan_id' => ['nullable', 'integer'],
            'posisi' => ['required', 'string', 'max:150'],
            'domisili' => ['required', 'string', 'max:120'],
            'pendidikan' => ['required', 'string', 'max:80'],
            'pengalaman' => ['nullable', 'string', 'max:1000'],
            'cv' => ['nullable', 'file', 'mimes:pdf', 'max:2048'],
            'persetujuan' => ['accepted'],
        ], [
            'required' => ':attribute wajib dilengkapi di halaman Profil terlebih dahulu.',
            'cv.mimes' => 'File CV harus berformat PDF.',
            'cv.max' => 'Ukuran file CV maksimal 2 MB.',
            'persetujuan.accepted' => 'Anda harus menyetujui pernyataan keaslian data.',
        ]);

        $nik = (string) ($candidate['nik'] ?? '');
        $email = (string) ($candidate['email'] ?? '');
        $cv = $request->file('cv');

        if (! $cv instanceof UploadedFile) {
            $overview = $this->hrApi->getCandidateOverview($nik ?: null, $email ?: null);
            $profileFiles = is_array($overview['data']['pemberkasan_mcu']['files'] ?? null)
                ? $overview['data']['pemberkasan_mcu']['files']
                : [];

            $requiredDocKeys = ['cv', 'surat_lamaran', 'ktp', 'kk', 'ijazah', 'pas_foto', 'skck'];
            $missingDocs = array_filter($requiredDocKeys, fn (string $k): bool => empty($profileFiles[$k]));

            if ($missingDocs !== []) {
                return back()->withErrors([
                    'cv' => 'Dokumen wajib di Profil Anda belum lengkap. Silakan lengkapi berkas di halaman Profil terlebih dahulu.',
                ]);
            }
        }

        $sumberRekrutmen = (string) ($candidate['sumber_rekrutmen'] ?? '');
        if ($sumberRekrutmen === 'Lainnya/Isi Sendiri' && ! empty($candidate['sumber_rekrutmen_lainnya'])) {
            $sumberRekrutmen = (string) $candidate['sumber_rekrutmen_lainnya'];
        }

        $payload = [
            'posisi' => $validated['posisi'],
            'nama_lengkap' => (string) ($candidate['name'] ?? ''),
            'nik' => $nik,
            'no_hp' => (string) ($candidate['no_hp'] ?? ''),
            'email' => $email,
            'domisili' => $validated['domisili'],
            'pendidikan' => $validated['pendidikan'],
            'pengalaman' => $validated['pengalaman'] ?? '',
            'sumber_rekrutmen' => $sumberRekrutmen !== '' ? $sumberRekrutmen : 'Website Karir',
        ];

        if (! empty($validated['lowongan_id'])) {
            $payload['lowongan_id'] = (string) $validated['lowongan_id'];
        }

        $res = $cv instanceof UploadedFile
            ? $this->hrApi->createWithFile('lamarans', $payload, $cv, 'cv')
            : $this->hrApi->create('lamarans', $payload);

        if (! $res['ok']) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors']);
            }

            return back()->withErrors([
                'api' => $res['error'] ?? 'Gagal mengirim lamaran ke Backend HR.',
            ]);
        }

        $saved = is_array($res['data']) ? $res['data'] : [];

        return back()->with('lamaran_success', [
            'kode_registrasi' => $saved['kode_registrasi'] ?? '-',
            'nama_lengkap' => $payload['nama_lengkap'],
            'posisi' => $payload['posisi'],
            'nik' => $payload['nik'],
        ]);
    }

    public function submitPemberkasan(Request $request): RedirectResponse
    {
        $candidate = $this->currentCandidate($request);
        if ($candidate === null) {
            return redirect('/kandidat/masuk');
        }

        $validated = $request->validate([
            'surat_lamaran' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'kk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'ijazah' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'pas_foto' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'skck' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'npwp_bpjs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'keterangan_pemberkasan' => ['nullable', 'string', 'max:2000'],
            'persetujuan' => ['accepted'],
        ], [
            'required' => ':attribute wajib diunggah.',
            'mimes' => 'Format :attribute tidak didukung (:values).',
            'max.file' => 'Ukuran :attribute maksimal 2 MB.',
            'persetujuan.accepted' => 'Anda harus menyetujui pernyataan kebenaran data.',
        ], [
            'surat_lamaran' => 'Surat Lamaran',
            'ktp' => 'KTP',
            'kk' => 'Kartu Keluarga (KK)',
            'ijazah' => 'Ijazah Terakhir',
            'pas_foto' => 'Pas Foto',
            'skck' => 'SKCK Aktif',
            'npwp_bpjs' => 'NPWP / BPJS',
        ]);

        $fileKeys = ['surat_lamaran', 'ktp', 'kk', 'ijazah', 'pas_foto', 'skck', 'npwp_bpjs'];
        $files = [];
        foreach ($fileKeys as $key) {
            $uploaded = $request->file($key);
            if ($uploaded instanceof UploadedFile) {
                $files[$key] = $uploaded;
            }
        }

        $payload = [
            'nik' => (string) ($candidate['nik'] ?? ''),
            'nama_lengkap' => (string) ($candidate['name'] ?? ''),
            'no_hp' => (string) ($candidate['no_hp'] ?? ''),
            'jenis_kegiatan' => 'PEMBERKASAN',
            'keterangan_pemberkasan' => $validated['keterangan_pemberkasan'] ?? '',
        ];

        $res = $this->hrApi->createWithFiles('pemberkasan-mcus', $payload, $files);

        if (! $res['ok']) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors']);
            }

            return back()->withErrors([
                'api' => $res['error'] ?? 'Gagal mengirim berkas pemberkasan ke Backend HR.',
            ]);
        }

        return back()->with('pemberkasan_mcu_success', [
            'submitted_at' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $candidate = $this->currentCandidate($request);
        if ($candidate === null || empty($candidate['id'])) {
            return redirect('/kandidat/masuk');
        }

        $nik = is_string($candidate['nik'] ?? null) ? $candidate['nik'] : null;
        $email = is_string($candidate['email'] ?? null) ? $candidate['email'] : null;

        // Cek berkas apa saja yang sudah tersimpan di Backend HR agar edit biodata / update parsial tidak perlu upload ulang
        $overview = $this->hrApi->getCandidateOverview($nik, $email);
        $existingPemberkasan = $overview['ok'] && is_array($overview['data']['pemberkasan_mcu'] ?? null)
            ? $overview['data']['pemberkasan_mcu']
            : null;
        $existingFiles = is_array($existingPemberkasan['files'] ?? null)
            ? $existingPemberkasan['files']
            : [];

        $requiredFileKeys = ['cv', 'surat_lamaran', 'ktp', 'kk', 'ijazah', 'pas_foto', 'skck'];
        $allFileKeys = [...$requiredFileKeys, 'npwp_bpjs'];

        // Decode JSON-encoded array fields sent via Inertia FormData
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
        if ($request->has('domisili_sama_ktp') && is_string($request->input('domisili_sama_ktp'))) {
            $decodedInputs['domisili_sama_ktp'] = in_array(strtolower((string) $request->input('domisili_sama_ktp')), ['1', 'true', 'yes', 'on'], true);
        }
        if ($decodedInputs !== []) {
            $request->merge($decodedInputs);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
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
            'domisili_sama_ktp' => ['nullable', 'boolean'],
            'alamat_domisili' => ['nullable', 'array'],
            'pendidikan' => ['nullable', 'string', 'max:100'],
            'riwayat_pendidikan' => ['nullable', 'array', 'max:20'],
            'pengalaman' => ['nullable', 'string', 'max:1500'],
            'riwayat_pekerjaan' => ['nullable', 'array', 'max:20'],
            'keahlian' => ['nullable', 'array', 'max:30'],
            'keahlian_files' => ['nullable', 'array'],
            'keahlian_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'bahasa' => ['nullable', 'array', 'max:20'],
            'bahasa_files' => ['nullable', 'array'],
            'bahasa_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'sertifikasi' => ['nullable', 'array', 'max:20'],
            'sertifikasi_files' => ['nullable', 'array'],
            'sertifikasi_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'pelatihan' => ['nullable', 'array', 'max:20'],
            'pelatihan_files' => ['nullable', 'array'],
            'pelatihan_files.*' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'keterangan_pemberkasan' => ['nullable', 'string', 'max:2000'],
            'npwp_bpjs' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];

        $hasAnyUploadedFile = false;
        foreach ($allFileKeys as $key) {
            if ($request->hasFile($key)) {
                $hasAnyUploadedFile = true;
            }
        }

        $needsInitialDocuments = false;
        foreach ($requiredFileKeys as $key) {
            $alreadyUploaded = ! empty($existingFiles[$key]);
            if (! $alreadyUploaded) {
                $needsInitialDocuments = true;
            }
            $mimes = $key === 'pas_foto' ? 'mimes:jpg,jpeg,png' : 'mimes:pdf,jpg,jpeg,png';
            $rules[$key] = [$alreadyUploaded ? 'nullable' : 'required', 'file', $mimes, 'max:2048'];
        }

        if ($needsInitialDocuments || $hasAnyUploadedFile) {
            $rules['persetujuan'] = ['accepted'];
        }

        $validated = $request->validate($rules, [
            'required' => ':attribute wajib diisi / diunggah.',
            'digits' => ':attribute harus terdiri dari :digits digit angka.',
            'mimes' => 'Format :attribute tidak didukung (:values).',
            'max.file' => 'Ukuran :attribute maksimal 2 MB.',
            'persetujuan.accepted' => 'Anda harus menyetujui pernyataan keaslian berkas.',
        ], [
            'name' => 'Nama lengkap',
            'nik' => 'NIK KTP',
            'no_hp' => 'No. HP / WhatsApp',
            'cv' => 'CV / Daftar Riwayat Hidup',
            'surat_lamaran' => 'Surat Lamaran',
            'ktp' => 'KTP',
            'kk' => 'Kartu Keluarga (KK)',
            'ijazah' => 'Ijazah Terakhir',
            'pas_foto' => 'Pas Foto',
            'skck' => 'SKCK Aktif',
            'npwp_bpjs' => 'NPWP / BPJS',
        ]);

        // Kunci identitas terverifikasi (Nama Lengkap & NIK) di sisi server agar tidak bisa dimanipulasi
        $lockedName = trim((string) ($candidate['name'] ?? ''));
        $lockedNik = trim((string) ($candidate['nik'] ?? ''));

        // Simpan biodata + dokumen profil langsung ke tabel kandidats (tidak masuk pemberkasan sebelum lolos tahap MCU)
        $profilePayload = [
            'name' => $lockedName !== '' ? $lockedName : $validated['name'],
            'nik' => preg_match('/^\d{16}$/', $lockedNik) ? $lockedNik : $validated['nik'],
            'no_hp' => $validated['no_hp'],
            'sumber_rekrutmen' => (string) ($validated['sumber_rekrutmen'] ?? ''),
            'sumber_rekrutmen_lainnya' => (string) ($validated['sumber_rekrutmen_lainnya'] ?? ''),
            'jenis_kelamin' => (string) ($validated['jenis_kelamin'] ?? ''),
            'tempat_lahir' => (string) ($validated['tempat_lahir'] ?? ''),
            'tanggal_lahir' => (string) ($validated['tanggal_lahir'] ?? ''),
            'status_pernikahan' => (string) ($validated['status_pernikahan'] ?? ''),
            'kontak_darurat' => (string) ($validated['kontak_darurat'] ?? ''),
            'ketersediaan_mulai_bekerja' => (string) ($validated['ketersediaan_mulai_bekerja'] ?? ''),
            'kesediaan_kerja_shift' => (string) ($validated['kesediaan_kerja_shift'] ?? ''),
            'ketersediaan_relokasi' => (string) ($validated['ketersediaan_relokasi'] ?? ''),
            'sim' => (string) ($validated['sim'] ?? ''),
            'organisasi' => (string) ($validated['organisasi'] ?? ''),
            'prestasi' => (string) ($validated['prestasi'] ?? ''),
            'pengalaman_proyek' => (string) ($validated['pengalaman_proyek'] ?? ''),
            'domisili' => $validated['domisili'] ?? '',
            'alamat_ktp' => is_array($validated['alamat_ktp'] ?? null) ? $validated['alamat_ktp'] : [],
            'domisili_sama_ktp' => (bool) ($validated['domisili_sama_ktp'] ?? true),
            'alamat_domisili' => is_array($validated['alamat_domisili'] ?? null) ? $validated['alamat_domisili'] : [],
            'pendidikan' => $validated['pendidikan'] ?? '',
            'riwayat_pendidikan' => is_array($validated['riwayat_pendidikan'] ?? null) ? array_values($validated['riwayat_pendidikan']) : [],
            'pengalaman' => $validated['pengalaman'] ?? '',
            'riwayat_pekerjaan' => is_array($validated['riwayat_pekerjaan'] ?? null) ? array_values($validated['riwayat_pekerjaan']) : [],
            'keahlian' => is_array($validated['keahlian'] ?? null) ? array_values($validated['keahlian']) : [],
            'bahasa' => is_array($validated['bahasa'] ?? null) ? array_values($validated['bahasa']) : [],
            'sertifikasi' => is_array($validated['sertifikasi'] ?? null) ? array_values($validated['sertifikasi']) : [],
            'pelatihan' => is_array($validated['pelatihan'] ?? null) ? array_values($validated['pelatihan']) : [],
            'keterangan_pemberkasan' => (string) ($validated['keterangan_pemberkasan'] ?? ''),
        ];

        $files = [];
        foreach ($allFileKeys as $key) {
            $uploaded = $request->file($key);
            if ($uploaded instanceof UploadedFile) {
                $files[$key] = $uploaded;
            }
        }
        foreach (['keahlian_files', 'bahasa_files', 'sertifikasi_files', 'pelatihan_files'] as $listFileKey) {
            $listUploads = $request->file($listFileKey, []);
            if (is_array($listUploads)) {
                foreach ($listUploads as $idx => $uploaded) {
                    if ($uploaded instanceof UploadedFile) {
                        $files["{$listFileKey}[{$idx}]"] = $uploaded;
                    }
                }
            }
        }

        $res = $this->hrApi->updateCandidateProfile((int) $candidate['id'], $profilePayload, $files);

        if (! $res['ok'] || ! is_array($res['data'])) {
            if (! empty($res['errors'])) {
                return back()->withErrors($res['errors'])->withInput();
            }

            return back()->withErrors([
                'name' => $res['error'] ?? 'Gagal memperbarui profil & berkas di Backend HR.',
            ])->withInput();
        }

        $request->session()->put(self::SESSION_KEY, $res['data']);

        return back()->with('kandidat_profile_saved', true);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentCandidate(Request $request): ?array
    {
        if ($request->attributes->has('_verified_candidate')) {
            return $request->attributes->get('_verified_candidate');
        }

        $candidate = $request->session()->get(self::SESSION_KEY);
        if (! is_array($candidate) || empty($candidate['id'])) {
            $request->attributes->set('_verified_candidate', null);

            return null;
        }

        $res = $this->hrApi->checkCandidateSession((int) $candidate['id']);
        if ($res['ok'] && is_array($res['data'])) {
            $request->session()->put(self::SESSION_KEY, $res['data']);
            $request->attributes->set('_verified_candidate', $res['data']);

            return $res['data'];
        }

        if ($res['status'] === 404) {
            $request->session()->forget(self::SESSION_KEY);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash(
                'kandidat_notice',
                'Sesi Anda berakhir karena akun kandidat sudah dihapus atau tidak aktif.'
            );
            $request->attributes->set('_verified_candidate', null);

            return null;
        }

        $request->attributes->set('_verified_candidate', $candidate);

        return $candidate;
    }

    private function resolveGoogleRedirectUri(Request $request): string
    {
        $host = $request->getSchemeAndHttpHost();
        if ($host !== '') {
            return rtrim($host, '/') . '/kandidat/auth/google/callback';
        }

        return (string) config('services.google.redirect');
    }
}
