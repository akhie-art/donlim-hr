<?php

namespace App\Services;

use App\Models\Soal;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use PhpOffice\PhpWord\IOFactory as WordIOFactory;

class SoalImportService
{
    public static function parseForBuilder(string $filePath): array
    {
        $rows = self::bacaExcel($filePath);
        $items = [];
        $skipped = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            $baris = $i + 2;
            $tipeRaw = Str::lower(trim($row['tipe_soal'] ?? ''));
            $pertanyaan = trim($row['pertanyaan'] ?? '');

            if ($pertanyaan === '' || $tipeRaw === '') {
                $skipped++;
                continue;
            }

            $tipe = match (true) {
                str_contains($tipeRaw, 'pilihan ganda') || $tipeRaw === 'pg' => 'pg',
                str_contains($tipeRaw, 'benar') || $tipeRaw === 'bs' => 'bs',
                str_contains($tipeRaw, 'uraian') || $tipeRaw === 'ur' => 'ur',
                default => null,
            };

            if (! $tipe) {
                $errors[] = "Baris {$baris}: tipe soal \"{$row['tipe_soal']}\" tidak dikenali.";
                $skipped++;
                continue;
            }

            $item = [
                'soal_id' => null,
                'tipe' => $tipe,
                'bobot' => 10,
                'pertanyaan' => $pertanyaan,
                'kategori' => trim($row['kategori'] ?? '') ?: '',
                'opsi' => ['', '', '', ''],
                'jawaban_index' => 0,
                'kunci_ganda' => [0],
                'jawaban_singkat' => 'benar',
                'kunci' => '',
            ];

            if ($tipe === 'pg') {
                $opsi = array_values(array_filter([
                    trim($row['pilihan_a'] ?? ''),
                    trim($row['pilihan_b'] ?? ''),
                    trim($row['pilihan_c'] ?? ''),
                    trim($row['pilihan_d'] ?? ''),
                    trim($row['pilihan_e'] ?? ''),
                ], fn ($v) => $v !== ''));

                $hurufBenar = Str::upper(trim($row['jawaban_benar'] ?? ''));
                $index = $hurufBenar !== '' ? (ord($hurufBenar) - 65) : -1;

                if (count($opsi) < 2 || $index < 0 || $index >= count($opsi)) {
                    $errors[] = "Baris {$baris}: opsi pilihan ganda / jawaban benar tidak valid.";
                    $skipped++;
                    continue;
                }

                $item['opsi'] = $opsi;
                $item['jawaban_index'] = $index;
            } elseif ($tipe === 'bs') {
                $nilai = Str::lower(trim($row['jawaban_benar'] ?? ''));
                if (! in_array($nilai, ['benar', 'salah'])) {
                    $errors[] = "Baris {$baris}: Jawaban Benar harus \"Benar\" atau \"Salah\".";
                    $skipped++;
                    continue;
                }
                $item['jawaban_singkat'] = $nilai;
            } else {
                $item['kunci'] = trim($row['jawaban_benar'] ?? '') ?: '';
            }

            $items[] = $item;
        }

        return [
            'items' => $items,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    public static function import(string $filePath, string $format): array
    {
        $rows = $format === 'excel'
            ? self::bacaExcel($filePath)
            : self::bacaWord($filePath);

        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $i => $row) {
            $baris = $i + 2;

            $tipeRaw = Str::lower(trim($row['tipe_soal'] ?? ''));
            $pertanyaan = trim($row['pertanyaan'] ?? '');

            if ($pertanyaan === '' || $tipeRaw === '') {
                $skipped++;
                continue;
            }

            $tipe = match (true) {
                str_contains($tipeRaw, 'pilihan ganda') || $tipeRaw === 'pg' => 'pg',
                str_contains($tipeRaw, 'benar') || $tipeRaw === 'bs' => 'bs',
                str_contains($tipeRaw, 'uraian') || $tipeRaw === 'ur' => 'ur',
                default => null,
            };

            if (! $tipe) {
                $errors[] = "Baris {$baris}: tipe soal \"{$row['tipe_soal']}\" tidak dikenali.";
                $skipped++;
                continue;
            }

            $data = [
                'tipe' => $tipe,
                'pertanyaan' => $pertanyaan,
                'kategori' => trim($row['kategori'] ?? '') ?: null,
            ];

            if ($tipe === 'pg') {
                $opsi = array_values(array_filter([
                    trim($row['pilihan_a'] ?? ''),
                    trim($row['pilihan_b'] ?? ''),
                    trim($row['pilihan_c'] ?? ''),
                    trim($row['pilihan_d'] ?? ''),
                    trim($row['pilihan_e'] ?? ''),
                ], fn ($v) => $v !== ''));

                $hurufBenar = Str::upper(trim($row['jawaban_benar'] ?? ''));
                $index = $hurufBenar !== '' ? (ord($hurufBenar) - 65) : -1;

                if (count($opsi) < 2 || $index < 0 || $index >= count($opsi)) {
                    $errors[] = "Baris {$baris}: opsi pilihan ganda / jawaban benar tidak valid.";
                    $skipped++;
                    continue;
                }

                $data['opsi'] = $opsi;
                $data['jawaban_index'] = $index;
            } elseif ($tipe === 'bs') {
                $nilai = Str::lower(trim($row['jawaban_benar'] ?? ''));
                if (! in_array($nilai, ['benar', 'salah'])) {
                    $errors[] = "Baris {$baris}: Jawaban Benar harus \"Benar\" atau \"Salah\".";
                    $skipped++;
                    continue;
                }
                $data['jawaban_singkat'] = $nilai;
            } else {
                $data['kunci'] = trim($row['jawaban_benar'] ?? '') ?: null;
            }

            Soal::create($data);
            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    protected static function bacaExcel(string $path): array
    {
        $spreadsheet = SpreadsheetIOFactory::load($path);
        $sheet = $spreadsheet->getSheetByName('Template Soal') ?? $spreadsheet->getActiveSheet();
        $data = $sheet->toArray(null, true, true, false);

        return self::petakanBaris($data);
    }

    protected static function bacaWord(string $path): array
    {
        $phpWord = WordIOFactory::load($path, 'Word2007');
        $data = [];

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (! $element instanceof \PhpOffice\PhpWord\Element\Table) {
                    continue;
                }
                foreach ($element->getRows() as $row) {
                    $baris = [];
                    foreach ($row->getCells() as $cell) {
                        $teks = '';
                        foreach ($cell->getElements() as $cellElement) {
                            if (method_exists($cellElement, 'getText')) {
                                $teks .= $cellElement->getText();
                            } elseif (method_exists($cellElement, 'getElements')) {
                                foreach ($cellElement->getElements() as $sub) {
                                    if (method_exists($sub, 'getText')) {
                                        $teks .= $sub->getText();
                                    }
                                }
                            }
                        }
                        $baris[] = trim($teks);
                    }
                    $data[] = $baris;
                }
                break 2;
            }
        }

        return self::petakanBaris($data);
    }

    public static function downloadTemplate(string $format = 'excel'): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        abort_unless($format === 'excel', 404);

        $headers = [
            'No',
            'Tipe Soal',
            'Pertanyaan',
            'Pilihan A',
            'Pilihan B',
            'Pilihan C',
            'Pilihan D',
            'Pilihan E',
            'Jawaban Benar',
            'Kategori',
        ];

        $samples = [
            [
                1,
                'Pilihan Ganda',
                'Ibu kota negara Indonesia saat ini adalah...',
                'Surabaya',
                'Bandung',
                'Jakarta',
                'Medan',
                'Semarang',
                'C',
                'Pengetahuan Umum',
            ],
            [
                2,
                'Benar / Salah',
                'Matahari terbit dari arah timur.',
                '',
                '',
                '',
                '',
                '',
                'Benar',
                'Sains',
            ],
            [
                3,
                'Uraian',
                'Jelaskan fungsi penting Alat Pelindung Diri (APD) di area kerja!',
                '',
                '',
                '',
                '',
                '',
                'Melindungi pekerja dari risiko dan bahaya kecelakaan kerja',
                'K3',
            ],
        ];

        return response()->streamDownload(function () use ($headers, $samples) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template Soal');

            // Header
            $sheet->fromArray([$headers], null, 'A1');
            $sheet->getStyle('A1:J1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1:J1')->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setRGB('1E293B');

            // Data contoh
            $sheet->fromArray($samples, null, 'A2');

            // Auto size kolom
            foreach (range('A', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-import-soal.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    protected static function petakanBaris(array $data): array
    {
        if (count($data) < 2) {
            return [];
        }

        array_shift($data);

        $keys = ['no', 'tipe_soal', 'pertanyaan', 'pilihan_a', 'pilihan_b', 'pilihan_c',
                 'pilihan_d', 'pilihan_e', 'jawaban_benar', 'kategori', 'poin'];

        return array_map(function ($row) use ($keys) {
            $row = array_pad($row, count($keys), '');
            return array_combine($keys, array_slice($row, 0, count($keys)));
        }, $data);
    }
}
