<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\Role;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'User Account';

    protected static ?string $pluralModelLabel = 'User Accounts';

    protected static ?int $navigationSort = 0;

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    public static function getNavigationLabel(): string
    {
        return __('User Accounts');
    }

    public static function getModelLabel(): string
    {
        return __('User Account');
    }

    public static function getPluralModelLabel(): string
    {
        return __('User Accounts');
    }

    public static function isSuperAdmin(?User $user): bool
    {
        return $user?->hasAnyRole(['Super Admin', 'super_admin']) ?? false;
    }

    /**
     * @return list<int>
     */
    public static function manageableRoleIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        if (self::isSuperAdmin($user)) {
            return Role::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $assignedIds = $user->roles()
            ->whereNotIn('name', ['Super Admin', 'super_admin'])
            ->pluck('roles.id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $createdIds = Role::query()
            ->where('created_by_user_id', $user->id)
            ->whereNotIn('name', ['Super Admin', 'super_admin'])
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        return array_values(array_unique(array_merge($assignedIds, $createdIds)));
    }

    public static function canManageTargetUser(User $actor, User $target): bool
    {
        if (self::isSuperAdmin($actor)) {
            return true;
        }

        if ($target->hasAnyRole(['Super Admin', 'super_admin'])) {
            return false;
        }

        if ($actor->id === $target->id) {
            return true;
        }

        $allowedIds = self::manageableRoleIds($actor);
        if ($allowedIds === []) {
            return false;
        }

        return $target->roles()->whereIn('roles.id', $allowedIds)->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user instanceof User || self::isSuperAdmin($user)) {
            return $query;
        }

        $allowedRoleIds = self::manageableRoleIds($user);

        return $query
            ->whereDoesntHave('roles', fn (Builder $q) => $q->whereIn('name', ['Super Admin', 'super_admin']))
            ->where(function (Builder $q) use ($user, $allowedRoleIds): void {
                $q->where('id', $user->id);
                if ($allowedRoleIds !== []) {
                    $q->orWhereHas('roles', fn (Builder $rq) => $rq->whereIn('roles.id', $allowedRoleIds));
                }
            });
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
