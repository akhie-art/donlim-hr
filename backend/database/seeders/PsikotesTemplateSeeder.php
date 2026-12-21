<?php

namespace Database\Seeders;

use App\Models\Departemen;
use App\Models\Psikotes;
use Illuminate\Database\Seeder;

class PsikotesTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/psikotes_templates.json');
        if (! is_file($path)) {
            return;
        }

        $items = json_decode((string) file_get_contents($path), true);
        if (! is_array($items)) {
            return;
        }

        $posisiMap = [
            'Posisi Admin' => 'Admin',
            'Dept. Exim (Ekspor-Impor)' => 'Exim',
            'Dept. Finance' => 'Finance',
            'Dept. HR' => 'HR',
            'Dept. HSE' => 'HSE',
            'Level Managerial' => 'Managerial',
            'Mandarin Speaker / Translator' => 'Mandarin Translator',
            'Operator Produksi' => 'Operator Produksi',
            'Dept. QC (IQC/PQC/OQC)' => 'QC',
            'Staff Umum' => 'Staff',
            'Operator Gudang (Warehouse)' => 'Warehouse Staff',
        ];

        // Bersihkan nama lama berawalan "Template Psikotes — " jika ada
        Psikotes::where('nama_ujian', 'like', 'Template Psikotes — %')->delete();

        foreach ($items as $item) {
            $deptId = null;
            if (! empty($item['departemen'])) {
                $dept = Departemen::firstOrCreate(['nama' => (string) $item['departemen']]);
                $deptId = $dept->id;
            }

            $rawName = (string) ($item['nama_ujian'] ?? '');
            $suffix = trim((string) preg_replace('/^Template\s+Psikotes\s+[—-]\s*/u', '', $rawName));
            $cleanName = 'Psikotes ' . $suffix;

            Psikotes::updateOrCreate(
                ['nama_ujian' => $cleanName],
                [
                    'tipe_ujian' => 'standar',
                    'modules' => ['standar'],
                    'durasi_menit' => (int) ($item['durasi_menit'] ?? 20),
                    'jenis' => 'rekrutmen',
                    'departemen_id' => $deptId,
                    'posisi' => $posisiMap[$suffix] ?? $suffix,
                    'butir_soal' => $item['butir_soal'] ?? [],
                ]
            );
        }
    }
}
