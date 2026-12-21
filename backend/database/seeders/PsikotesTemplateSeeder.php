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

        foreach ($items as $item) {
            $deptId = null;
            if (! empty($item['departemen'])) {
                $dept = Departemen::firstOrCreate(['nama' => (string) $item['departemen']]);
                $deptId = $dept->id;
            }

            Psikotes::updateOrCreate(
                ['nama_ujian' => (string) $item['nama_ujian']],
                [
                    'tipe_ujian' => (string) ($item['tipe_ujian'] ?? 'standar'),
                    'durasi_menit' => (int) ($item['durasi_menit'] ?? 20),
                    'jenis' => (string) ($item['jenis'] ?? 'eksternal'),
                    'departemen_id' => $deptId,
                    'butir_soal' => $item['butir_soal'] ?? [],
                ]
            );
        }
    }
}
