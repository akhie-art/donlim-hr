<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class PsikotesSessionService
{
    public function __construct(
        private readonly HrApiService $hrApi,
    ) {}

    /**
     * Validasi status aktif, kuota penggunaan, dan masa berlaku token ujian/psikotes.
     *
     * @param  array<string, mixed>  $token
     */
    public function validateExamToken(array $token): ?string
    {
        if (! (bool) ($token['is_active'] ?? false)) {
            return 'Token psikotes sudah tidak aktif.';
        }

        $kuota = $token['kuota_penggunaan'] ?? null;
        $digunakan = (int) ($token['jumlah_digunakan'] ?? 0);
        if ($kuota !== null && $digunakan >= (int) $kuota) {
            return 'Kuota penggunaan token psikotes sudah habis.';
        }

        $now = now();
        if (! empty($token['masa_berlaku_mulai'])) {
            $mulai = Carbon::parse($token['masa_berlaku_mulai']);
            if ($now->lt($mulai)) {
                return 'Token psikotes belum memasuki masa berlaku.';
            }
        }

        if (! empty($token['masa_berlaku_selesai'])) {
            $selesai = Carbon::parse($token['masa_berlaku_selesai']);
            if ($now->gt($selesai)) {
                return 'Masa berlaku token psikotes sudah berakhir.';
            }
        }

        return null;
    }

    /**
     * Resolve paket ujian atau psikotes aktif berdasarkan token di session.
     *
     * @return array{token: string, ujian: ?array<string, mixed>, error: ?string}
     */
    public function resolveSessionExam(Request $request, bool $psikotesOnly = false): array
    {
        $token = strtoupper(trim((string) $request->session()->get('psikotes_token', '')));
        if ($token === '') {
            return ['token' => '', 'ujian' => null, 'error' => null];
        }

        $tokenRes = $this->hrApi->getList('ujian-tokens', [
            'search' => $token,
            'is_active' => 1,
            'per_page' => 10,
        ]);

        if (! $tokenRes['ok']) {
            return [
                'token' => '',
                'ujian' => null,
                'error' => $tokenRes['error'] ?? 'Gagal menghubungi Backend HR.',
            ];
        }

        $tokenList = is_array($tokenRes['data']) ? $tokenRes['data'] : [];
        $matchedToken = collect($tokenList)->first(
            fn ($t) => is_array($t) && strtoupper((string) ($t['token'] ?? '')) === $token
        );

        if (! $matchedToken) {
            $request->session()->forget(['psikotes_token', 'psikotes_started_at']);

            return [
                'token' => '',
                'ujian' => null,
                'error' => 'Token psikotes tidak ditemukan atau sudah tidak aktif.',
            ];
        }

        if (($tokenValidationError = $this->validateExamToken($matchedToken)) !== null) {
            $request->session()->forget(['psikotes_token', 'psikotes_started_at']);

            return [
                'token' => '',
                'ujian' => null,
                'error' => $tokenValidationError,
            ];
        }

        // Prioritas 1: Token terhubung ke tabel Psikotes (psikotes_id)
        $rawPsikotes = is_array($matchedToken['psikotes'] ?? null) ? $matchedToken['psikotes'] : null;
        if ($rawPsikotes !== null) {
            $rawSoals = is_array($rawPsikotes['butir_soal'] ?? null) ? $rawPsikotes['butir_soal'] : [];
            $soals = collect($rawSoals)
                ->filter(fn ($s) => is_array($s))
                ->values()
                ->map(fn (array $s, int $idx) => [
                    'id' => (int) ($s['soal_id'] ?? $s['id'] ?? ($idx + 1)),
                    'tipe' => (string) ($s['tipe'] ?? 'pg'),
                    'kategori' => $s['kategori'] ?? null,
                    'pertanyaan' => (string) ($s['pertanyaan'] ?? ''),
                    'opsi' => is_array($s['opsi'] ?? null) ? array_values($s['opsi']) : [],
                ])
                ->all();

            return [
                'token' => $token,
                'ujian' => [
                    'id' => (int) $rawPsikotes['id'],
                    'ujian_id' => null,
                    'psikotes_id' => (int) $rawPsikotes['id'],
                    'source_type' => 'psikotes',
                    'nama_ujian' => $rawPsikotes['nama_ujian'] ?? 'Psikotes Online',
                    'tipe_ujian' => $rawPsikotes['tipe_ujian'] ?? 'standar',
                    'modules' => is_array($rawPsikotes['modules'] ?? null)
                        ? array_values($rawPsikotes['modules'])
                        : [($rawPsikotes['tipe_ujian'] ?? 'standar') === 'paket' ? 'standar' : ($rawPsikotes['tipe_ujian'] ?? 'standar')],
                    'paket_config' => is_array($rawPsikotes['paket_config'] ?? null)
                        ? $rawPsikotes['paket_config']
                        : null,
                    'kraepelin_config' => is_array($rawPsikotes['kraepelin_config'] ?? null)
                        ? $rawPsikotes['kraepelin_config']
                        : null,
                    'jenis' => $rawPsikotes['jenis'] ?? null,
                    'durasi_menit' => (int) ($rawPsikotes['durasi_menit'] ?? 30),
                    'departemen' => $rawPsikotes['departemen']['nama'] ?? null,
                    'soal' => $soals,
                ],
                'error' => null,
            ];
        }

        // Prioritas 2: Token terhubung ke tabel Daftar Ujian (ujian_id)
        $ujianId = $matchedToken['ujian_id'] ?? $matchedToken['ujian']['id'] ?? null;
        if ($ujianId) {
            if ($psikotesOnly) {
                $request->session()->forget(['psikotes_token', 'psikotes_started_at']);

                return [
                    'token' => '',
                    'ujian' => null,
                    'error' => 'Token ini adalah token Daftar Ujian, bukan token Psikotes. Silakan gunakan token Psikotes (awalan PSI-) dari tim HR.',
                ];
            }

            $ujianRes = $this->hrApi->getDetail('ujians', $ujianId);
            if ($ujianRes['ok'] && is_array($ujianRes['data'])) {
                $raw = $ujianRes['data'];
                $rawSoals = is_array($raw['soal'] ?? null) ? $raw['soal'] : [];
                $soals = collect($rawSoals)->map(fn ($s) => [
                    'id' => $s['id'],
                    'tipe' => $s['tipe'] ?? 'pg',
                    'kategori' => $s['kategori'] ?? null,
                    'pertanyaan' => $s['pertanyaan'] ?? '',
                    'opsi' => $s['opsi'] ?? [],
                ])->values()->all();

                return [
                    'token' => $token,
                    'ujian' => [
                        'id' => (int) $raw['id'],
                        'ujian_id' => (int) $raw['id'],
                        'psikotes_id' => null,
                        'source_type' => 'ujian',
                        'nama_ujian' => $raw['nama_ujian'] ?? 'Psikotes Online',
                        'tipe_ujian' => $raw['tipe_ujian'] ?? 'standar',
                        'kraepelin_config' => is_array($raw['kraepelin_config'] ?? null)
                            ? $raw['kraepelin_config']
                            : null,
                        'jenis' => $raw['jenis'] ?? null,
                        'durasi_menit' => (int) ($raw['durasi_menit'] ?? 30),
                        'departemen' => $raw['departemen']['nama'] ?? null,
                        'soal' => $soals,
                    ],
                    'error' => null,
                ];
            }

            return [
                'token' => '',
                'ujian' => null,
                'error' => $ujianRes['error'] ?? 'Gagal memuat detail ujian.',
            ];
        }

        $request->session()->forget(['psikotes_token', 'psikotes_started_at']);

        return [
            'token' => '',
            'ujian' => null,
            'error' => 'Token tidak terhubung ke paket ujian atau psikotes mana pun.',
        ];
    }
}
