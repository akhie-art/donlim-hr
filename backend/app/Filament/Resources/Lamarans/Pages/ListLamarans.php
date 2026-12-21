<?php

namespace App\Filament\Resources\Lamarans\Pages;

use App\Filament\Concerns\HasInlineTableUpdates;
use App\Filament\Resources\Lamarans\LamaranResource;
use App\Models\Lamaran;
use App\Models\User;
use App\Services\CandidateImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ListLamarans extends ListRecords
{
    use HasInlineTableUpdates;

    protected static string $resource = LamaranResource::class;

    protected function allowedInlineFields(): array
    {
        return ['status', 'catatan_hr'];
    }

    public function getTabs(): array
    {
        $counts = Lamaran::query()
            ->selectRaw('LOWER(status) as st, COUNT(*) as total')
            ->groupBy('st')
            ->pluck('total', 'st');

        $countOf = fn (string $status): ?int => ($c = (int) ($counts[$status] ?? 0)) > 0 ? $c : null;

        return [
            'all' => Tab::make(__('Semua')),
            'submitted' => Tab::make('Submitted')
                ->badge($countOf('submitted'))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['submitted'])),
            'screening' => Tab::make('Screening')
                ->badge($countOf('screening'))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['screening'])),
            'psikotes' => Tab::make('Psikotes')
                ->badge($countOf('psikotes'))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['psikotes'])),
            'interview' => Tab::make('Interview')
                ->badge($countOf('interview'))
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['interview'])),
            'mcu' => Tab::make('MCU')
                ->badge($countOf('mcu'))
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['mcu'])),
            'offering' => Tab::make('Offering')
                ->badge($countOf('offering'))
                ->badgeColor('primary')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['offering'])),
            'onboarding' => Tab::make('Onboarding')
                ->badge($countOf('onboarding'))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['onboarding'])),
            'accepted' => Tab::make(__('Diterima'))
                ->badge($countOf('accepted'))
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['accepted'])),
            'rejected' => Tab::make(__('Ditolak'))
                ->badge($countOf('rejected'))
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereRaw('LOWER(status) = ?', ['rejected'])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label(__('Template Kandidat'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function (CandidateImportService $service) {
                    $spreadsheet = $service->buildTemplate();
                    $writer = new Xlsx($spreadsheet);
                    $fileName = 'template-import-kandidat.xlsx';

                    return response()->streamDownload(function () use ($writer): void {
                        $writer->save('php://output');
                    }, $fileName, [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]);
                }),
            Action::make('importKandidat')
                ->label(__('Import Kandidat (Excel)'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->visible(fn (): bool => auth()->user()?->can('create_lamarans') ?? false)
                ->modalHeading(__('Import Data Kandidat / Pelamar (Excel)'))
                ->modalDescription(__('Unggah file Excel (.xlsx / .xls / .csv) berisi daftar pelamar. Gunakan tombol Template Kandidat untuk format standar.'))
                ->form([
                    FileUpload::make('file')
                        ->label(__('File Excel'))
                        ->disk('local')
                        ->directory('imports/kandidat')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->required(),
                    Select::make('pic_user_id')
                        ->label(__('PIC Rekrutmen Default (Opsional)'))
                        ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                        ->default(fn () => auth()->id())
                        ->searchable()
                        ->preload()
                        ->native(false),
                ])
                ->action(function (array $data, CandidateImportService $service): void {
                    $relativePath = is_array($data['file']) ? reset($data['file']) : $data['file'];
                    $fullPath = Storage::disk('local')->path((string) $relativePath);

                    $result = $service->import($fullPath, isset($data['pic_user_id']) ? (int) $data['pic_user_id'] : null);

                    Storage::disk('local')->delete((string) $relativePath);

                    $body = __("Berhasil import: :inserted baru, :duplicates duplikat dilewati.", [
                        'inserted' => $result['inserted'],
                        'duplicates' => $result['duplicates'],
                    ]);

                    if ($result['errors'] !== []) {
                        $body .= ' ' . implode(' | ', array_slice($result['errors'], 0, 3));
                    }

                    Notification::make()
                        ->title($result['errors'] === [] ? __('Import kandidat berhasil') : __('Import selesai dengan catatan'))
                        ->body($body)
                        ->color($result['errors'] === [] ? 'success' : 'warning')
                        ->send();
                }),
            CreateAction::make(),
        ];
    }

    public function getFooter(): ?View
    {
        return view('filament.kandidats.scripts');
    }
}
