<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\Psikotes\PsikotesResource;
use App\Http\Controllers\Controller;
use App\Models\Psikotes;
use App\Models\Ujian;
use App\Services\SoalImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PsikotesBuilderController extends Controller
{
    public function templates(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('create_psikotes') || $request->user()?->can('edit_psikotes'), 403);

        $path = database_path('data/psikotes_templates.json');
        if (! is_file($path)) {
            return response()->json(['data' => []]);
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (! is_array($items)) {
            return response()->json(['data' => []]);
        }

        $data = [];
        foreach ($items as $idx => $item) {
            $rawName = (string) ($item['nama_ujian'] ?? '');
            $suffix = trim((string) preg_replace('/^Template\s+Psikotes\s+[—-]\s*/u', '', $rawName));
            $butir = is_array($item['butir_soal'] ?? null) ? $item['butir_soal'] : [];

            $data[] = [
                'id' => $idx + 1,
                'nama' => 'Psikotes ' . $suffix,
                'departemen' => $item['departemen'] ?? null,
                'durasi_menit' => (int) ($item['durasi_menit'] ?? 20),
                'soal_count' => count($butir),
                'butir_soal' => $butir,
            ];
        }

        return response()->json(['data' => $data]);
    }

    public function importExcel(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('create_psikotes') || $request->user()?->can('edit_psikotes'), 403);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('file');
        $result = SoalImportService::parseForBuilder($file->getRealPath());

        return response()->json([
            'items' => $result['items'],
            'imported' => count($result['items']),
            'skipped' => $result['skipped'],
            'errors' => $result['errors'],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('create_psikotes') ?? false, 403);

        $validated = $this->validatePayload($request);
        $modules = $this->resolveModules($validated);

        if (in_array(Ujian::TIPE_KRAEPELIN, $modules, true)) {
            abort_unless($request->user()?->can('create_kraepelin_psikotes') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Psikotes Kraepelin.');
        }

        $validated['modules'] = $modules;
        $psikotes = Psikotes::create($validated);

        return response()->json([
            'message' => 'Psikotes berhasil dibuat.',
            'id' => $psikotes->id,
            'redirect_url' => PsikotesResource::getUrl('index'),
            'edit_url' => PsikotesResource::getUrl('edit', ['record' => $psikotes]),
        ], 201);
    }

    public function update(Request $request, Psikotes $psikotes): JsonResponse
    {
        abort_unless($request->user()?->can('edit_psikotes') ?? false, 403);

        $validated = $this->validatePayload($request);
        $modules = $this->resolveModules($validated);

        if (in_array(Ujian::TIPE_KRAEPELIN, $modules, true)) {
            abort_unless($request->user()?->can('create_kraepelin_psikotes') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Psikotes Kraepelin.');
        }

        $validated['modules'] = $modules;
        $psikotes->update($validated);

        return response()->json([
            'message' => 'Psikotes berhasil diperbarui.',
            'id' => $psikotes->id,
            'redirect_url' => PsikotesResource::getUrl('index'),
            'edit_url' => PsikotesResource::getUrl('edit', ['record' => $psikotes]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<string>
     */
    private function resolveModules(array $validated): array
    {
        $modules = is_array($validated['modules'] ?? null) && count($validated['modules']) > 0
            ? array_values(array_unique($validated['modules']))
            : [($validated['tipe_ujian'] === 'paket' ? 'standar' : $validated['tipe_ujian'])];

        return $modules;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_ujian' => ['required', 'string', 'max:255'],
            'tipe_ujian' => ['required', 'in:standar,kraepelin,disc,grafis,paket'],
            'modules' => ['nullable', 'array', 'min:1'],
            'modules.*' => ['string', 'in:standar,disc,grafis,kraepelin'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:360'],
            'jenis' => ['nullable', 'string', 'max:50'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemens,id'],
            'posisi' => ['nullable', 'string', 'max:255'],
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawans,id'],
            'kraepelin_config' => ['nullable', 'array'],
            'paket_config' => ['nullable', 'array'],
            'butir_soal' => ['nullable', 'array'],
        ]);
    }
}
