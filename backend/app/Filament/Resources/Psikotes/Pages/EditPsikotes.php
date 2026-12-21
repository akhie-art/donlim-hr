<?php

namespace App\Filament\Resources\Psikotes\Pages;

use App\Filament\Resources\Psikotes\PsikotesResource;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Posisi;
use App\Models\Psikotes;
use App\Models\Ujian;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPsikotes extends EditRecord
{
    protected static string $resource = PsikotesResource::class;

    protected string $view = 'filament.resources.ujians.builder';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getBuilderProps(): array
    {
        /** @var Psikotes $record */
        $record = $this->record;

        return [
            'mode' => 'edit',
            'builderKind' => 'psikotes',
            'canCreateKraepelin' => auth()->user()?->can('create_kraepelin_psikotes') ?? false,
            'initialUjian' => [
                'id' => $record->id,
                'nama_ujian' => $record->nama_ujian,
                'tipe_ujian' => $record->tipe_ujian ?? Ujian::TIPE_STANDAR,
                'modules' => $record->activeModules(),
                'durasi_menit' => $record->durasi_menit,
                'jenis' => $record->jenis,
                'departemen_id' => $record->departemen_id,
                'posisi' => $record->posisi,
                'karyawan_id' => $record->karyawan_id,
                'kraepelin_config' => $record->kraepelin_config,
                'paket_config' => $record->paket_config,
                'butir_soal' => $record->butir_soal ?? [],
            ],
            'departemens' => Departemen::orderBy('nama')
                ->get(['id', 'nama'])
                ->map(fn (Departemen $d): array => ['id' => $d->id, 'nama' => $d->nama])
                ->all(),
            'posisis' => Posisi::orderBy('nama')
                ->get(['id', 'nama'])
                ->map(fn (Posisi $p): array => ['id' => $p->id, 'nama' => $p->nama])
                ->all(),
            'karyawans' => Karyawan::with('user')
                ->get()
                ->map(fn (Karyawan $k): array => [
                    'id' => $k->id,
                    'label' => ($k->user?->name ?? 'Tanpa Nama') . " ({$k->nik})",
                ])
                ->all(),
            'endpoints' => [
                'indexUrl' => PsikotesResource::getUrl('index'),
                'updateUrl' => route('admin.psikotes-builder.update', $record),
                'bankSoalUrl' => route('admin.ujians-builder.bank-soal'),
                'templatesUrl' => route('admin.psikotes-builder.templates'),
                'importExcelUrl' => route('admin.psikotes-builder.import-excel'),
                'templateExcelUrl' => route('admin.soals.template', ['format' => 'excel']),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
