<?php

namespace App\Filament\Resources\UjianTokens\Pages;

use App\Filament\Resources\UjianTokens\UjianTokenResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUjianToken extends EditRecord
{
    protected static string $resource = UjianTokenResource::class;

    protected static ?string $title = 'Ubah Token';

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['target_type'] = $this->record->isPsikotesToken() ? 'psikotes' : 'ujian';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $user = auth()->user();
        $isPsikotes = ! empty($data['psikotes_id']);

        if ($isPsikotes) {
            abort_unless($user?->can('edit_psikotes_tokens') ?? false, 403, 'Anda tidak memiliki hak akses untuk mengubah Token Psikotes.');
            $data['ujian_id'] = null;
        } else {
            abort_unless($user?->can('edit_ujian_tokens') ?? false, 403, 'Anda tidak memiliki hak akses untuk mengubah Token Daftar Ujian.');
            $data['psikotes_id'] = null;
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
