<?php

namespace App\Filament\Resources\Roles\Tables;

use App\Models\Role;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('Nama Peran'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Super Admin' => 'danger',
                        'HR Admin' => 'warning',
                        'Trainer / Penguji' => 'success',
                        default => 'info',
                    })
                    ->searchable()
                    ->sortable(),

                TextColumn::make('users_count')
                    ->label(fn () => __('Pengguna Aktif'))
                    ->counts('users')
                    ->badge()
                    ->color('gray')
                    ->suffix(fn () => ' ' . __('Pengguna')),

                TextColumn::make('permissions_count')
                    ->label(fn () => __('Hak Akses'))
                    ->counts('permissions')
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'success' : 'warning')
                    ->suffix(fn () => ' ' . __('Izin')),

                TextColumn::make('created_at')
                    ->label(fn () => __('Tanggal Dibuat'))
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'asc')
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                EditAction::make(),
                DeleteAction::make()
                    ->hidden(fn (Role $record): bool => in_array($record->name, ['Super Admin', 'super_admin'], true))
                    ->before(function (Role $record, DeleteAction $action) {
                        $activeUsers = $record->users()->get(['users.id', 'users.name', 'users.email']);
                        if ($activeUsers->count() > 0) {
                            $names = $activeUsers->take(3)->map(fn ($u) => $u->name ?: $u->email)->implode(', ');
                            Notification::make()
                                ->danger()
                                ->title(__('Peran Tidak Dapat Dihapus'))
                                ->body(__('Peran ini masih ditugaskan kepada :count akun pengguna (:names).', [
                                    'count' => $activeUsers->count(),
                                    'names' => $names,
                                ]))
                                ->send();

                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function ($records) {
                            foreach ($records as $record) {
                                if ($record->name === 'Super Admin' || $record->users()->count() > 0) {
                                    continue;
                                }
                                $record->delete();
                            }
                        }),
                ]),
            ]);
    }
}
