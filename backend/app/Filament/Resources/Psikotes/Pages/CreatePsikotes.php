<?php

namespace App\Filament\Resources\Psikotes\Pages;

use App\Filament\Resources\Psikotes\PsikotesResource;
use App\Filament\Resources\Ujians\Pages\CreateUjian;
use App\Models\Posisi;

class CreatePsikotes extends CreateUjian
{
    protected static string $resource = PsikotesResource::class;

    public function getBuilderProps(): array
    {
        $props = parent::getBuilderProps();
        $props['builderKind'] = 'psikotes';
        $props['canCreateKraepelin'] = auth()->user()?->can('create_kraepelin_psikotes') ?? false;
        $props['posisis'] = Posisi::orderBy('nama')
            ->get(['id', 'nama'])
            ->map(fn (Posisi $p): array => ['id' => $p->id, 'nama' => $p->nama])
            ->all();
        $props['endpoints']['indexUrl'] = PsikotesResource::getUrl('index');
        $props['endpoints']['storeUrl'] = route('admin.psikotes-builder.store');
        $props['endpoints']['templatesUrl'] = route('admin.psikotes-builder.templates');
        $props['endpoints']['importExcelUrl'] = route('admin.psikotes-builder.import-excel');
        $props['endpoints']['templateExcelUrl'] = route('admin.soals.template', ['format' => 'excel']);

        return $props;
    }
}
