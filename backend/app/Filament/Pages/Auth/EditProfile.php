<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;

class EditProfile extends BaseEditProfile
{
    protected string $view = 'filament.pages.auth.edit-profile';

    public static function isSimple(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProfileProps(): array
    {
        /** @var User $user */
        $user = $this->getUser();
        $karyawan = $user->karyawan()->with('departemen')->first();

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
                'created_at' => $user->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
                'updated_at' => $user->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB',
            ],
            'karyawan' => $karyawan ? [
                'nik' => $karyawan->nik ?: '-',
                'departemen' => $karyawan->departemen?->nama ?: '-',
                'posisi' => $karyawan->posisi ?: '-',
                'no_hp' => $karyawan->no_telp ?: $karyawan->no_hp ?: '-',
                'tanggal_masuk' => $karyawan->tanggal_masuk?->format('d M Y') ?: '-',
                'status' => ucfirst((string) ($karyawan->status ?: 'Aktif')),
            ] : null,
            'endpoints' => [
                'updateInfoUrl' => route('admin.profile.update-info'),
                'updatePasswordUrl' => route('admin.profile.update-password'),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
