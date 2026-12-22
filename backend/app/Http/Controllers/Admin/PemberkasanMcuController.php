<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\PemberkasanMcus\PemberkasanMcuResource;
use App\Http\Controllers\Controller;
use App\Models\PemberkasanMcu;
use App\Support\PublicFileHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PemberkasanMcuController extends Controller
{
    public const DOC_FIELDS = [
        'cv_path' => [
            'key' => 'cv',
            'label' => 'CV / Daftar Riwayat Hidup',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'surat_lamaran_path' => [
            'key' => 'surat_lamaran',
            'label' => 'Surat Lamaran',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'ktp_path' => [
            'key' => 'ktp',
            'label' => 'KTP',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'kk_path' => [
            'key' => 'kk',
            'label' => 'Kartu Keluarga (KK)',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'ijazah_path' => [
            'key' => 'ijazah',
            'label' => 'Ijazah Terakhir',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'pas_foto_path' => [
            'key' => 'pas_foto',
            'label' => 'Pas Foto Latar Merah',
            'accept' => 'jpg,jpeg,png,webp',
        ],
        'skck_path' => [
            'key' => 'skck',
            'label' => 'SKCK Aktif',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'npwp_bpjs_path' => [
            'key' => 'npwp_bpjs',
            'label' => 'NPWP / BPJS',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
        'mcu_file_path' => [
            'key' => 'mcu_file',
            'label' => 'Hasil / Berkas MCU',
            'accept' => 'pdf,jpg,jpeg,png,webp',
        ],
    ];

    public function update(Request $request, PemberkasanMcu $pemberkasanMcu): JsonResponse
    {
        Gate::authorize('update', $pemberkasanMcu);

        $canFullEdit = $request->user()?->can('edit_pemberkasan_mcus') ?? false;

        $rules = [
            'status_verifikasi_hr' => ['required', 'in:pending,verified,revisi'],
            'catatan_hr' => ['nullable', 'string'],
        ];

        $allowedDocFields = $canFullEdit ? array_keys(self::DOC_FIELDS) : ['mcu_file_path'];

        if ($canFullEdit) {
            $rules['nik'] = ['required', 'string', 'size:16'];
            $rules['nama_lengkap'] = ['required', 'string', 'max:255'];
            $rules['no_hp'] = ['required', 'string', 'max:50'];
            $rules['jenis_kegiatan'] = ['nullable', 'in:PEMBERKASAN_MCU,PEMBERKASAN,MCU'];
            $rules['lamaran_id'] = ['nullable', 'integer', 'exists:lamarans,id'];
            $rules['keterangan_pemberkasan'] = ['nullable', 'string'];
        }

        foreach ($allowedDocFields as $field) {
            $meta = self::DOC_FIELDS[$field];
            $rules[$field] = ['nullable', 'file', 'max:5120', 'mimes:' . $meta['accept']];
            $rules['remove_' . $field] = ['nullable', 'boolean'];
        }

        $validated = $request->validate($rules);

        $data = [
            'status_verifikasi_hr' => $validated['status_verifikasi_hr'],
            'catatan_hr' => $validated['catatan_hr'] ?? null,
        ];

        if ($canFullEdit) {
            $data['nik'] = $validated['nik'];
            $data['nama_lengkap'] = $validated['nama_lengkap'];
            $data['no_hp'] = $validated['no_hp'];
            $data['lamaran_id'] = ! empty($validated['lamaran_id']) ? $validated['lamaran_id'] : null;
            $data['keterangan_pemberkasan'] = $validated['keterangan_pemberkasan'] ?? null;
        }

        foreach ($allowedDocFields as $field) {
            $currentPath = $pemberkasanMcu->{$field};

            if ($request->hasFile($field)) {
                if (filled($currentPath) && Storage::disk('public')->exists($currentPath)) {
                    Storage::disk('public')->delete($currentPath);
                }
                $data[$field] = $request->file($field)->store('pemberkasan', 'public');
            } elseif ($request->boolean('remove_' . $field)) {
                if (filled($currentPath) && Storage::disk('public')->exists($currentPath)) {
                    Storage::disk('public')->delete($currentPath);
                }
                $data[$field] = null;
            }
        }

        $pemberkasanMcu->update($data);
        $pemberkasanMcu->refresh();

        return response()->json([
            'message' => __('Data Pemberkasan & MCU berhasil disimpan.'),
            'documents' => self::buildDocumentsPayload($pemberkasanMcu),
            'redirect' => PemberkasanMcuResource::getUrl('index'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function buildDocumentsPayload(PemberkasanMcu $record): array
    {
        $documents = [];
        foreach (self::DOC_FIELDS as $field => $meta) {
            $path = $record->{$field};
            $preview = PublicFileHelper::previewPayload(
                $meta['label'],
                is_string($path) ? $path : null,
                $meta['key']
            );

            $documents[] = [
                'field' => $field,
                'key' => $meta['key'],
                'label' => $meta['label'],
                'accept' => $meta['accept'] === 'jpg,jpeg,png,webp'
                    ? '.jpg,.jpeg,.png,.webp'
                    : '.pdf,.jpg,.jpeg,.png,.webp',
                'is_image_only' => $meta['accept'] === 'jpg,jpeg,png,webp',
                'path' => $preview['path'],
                'filename' => $path ? basename((string) $path) : null,
                'url' => $preview['url'],
                'is_image' => $preview['is_image'],
                'exists' => $preview['exists'],
            ];
        }

        return $documents;
    }
}
