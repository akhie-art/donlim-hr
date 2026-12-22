<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Filament\Resources\Users\UserResource;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Akun'))
                    ->icon('heroicon-o-user-circle')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('Nama Lengkap'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(fn () => __('Email'))
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->required(),
                        Select::make('roles')
                            ->label(fn () => __('Peran Pengguna (Role)'))
                            ->relationship(
                                name: 'roles',
                                titleAttribute: 'name',
                                modifyQueryUsing: function (Builder $query): Builder {
                                    $user = auth()->user();
                                    if (! $user || UserResource::isSuperAdmin($user)) {
                                        return $query;
                                    }

                                    $allowedIds = UserResource::manageableRoleIds($user);

                                    return $allowedIds === []
                                        ? $query->whereRaw('1 = 0')
                                        : $query->whereIn('roles.id', $allowedIds);
                                },
                            )
                            ->default(fn (string $context): ?array => $context === 'create' && ! UserResource::isSuperAdmin(auth()->user())
                                ? UserResource::manageableRoleIds(auth()->user())
                                : null)
                            ->required(fn (): bool => ! UserResource::isSuperAdmin(auth()->user()))
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->columnSpanFull()
                            ->helperText(fn () => UserResource::isSuperAdmin(auth()->user())
                                ? __('Tentukan peran dan hak akses sistem untuk akun pengguna ini.')
                                : __('Anda hanya dapat menetapkan peran yang sesuai dengan peran Anda sendiri.')),
                        TextInput::make('password')
                            ->label(fn () => __('Kata Sandi'))
                            ->placeholder(fn (string $context): string => $context === 'create' ? __('Minimal 8 karakter') : __('Kosongkan jika tidak diubah'))
                            ->password()
                            ->revealable()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
