<?php

namespace App\Repository;

use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

interface RoleAndPermissionInterface {}

class RoleAndPermissionRepository implements RoleAndPermissionInterface
{
    private function mapping(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'permissions' => $role->permissions->pluck('name')->toArray(),
            'permissions_count' => $role->permissions->count(),
            'users_count' => $role->users()->count(),
            'created_at' => $role->created_at,
        ];
    }

    public static function getSummaryStats(): array
    {
        $totalRoles = Role::count();
        $totalPermissions = Permission::count();
        $totalGroups = count(self::getGroupedPermissions());
        $assignedUsers = \App\Models\User::whereHas('roles')->count();

        return [
            'total_roles' => $totalRoles,
            'total_permissions' => $totalPermissions,
            'total_groups' => $totalGroups,
            'assigned_users' => $assignedUsers,
        ];
    }

    public static function getAll(?string $search = null, int $limit = 10): array | LengthAwarePaginator
    {
        $trimmed = trim((string) $search);

        $query = Role::with('permissions')
            ->when($trimmed !== '', fn($q) => $q->where('name', 'like', "%{$trimmed}%"))
            ->orderBy('name', 'asc');

        return tap($query->paginate($limit), function ($paginatedInstance) {
            return $paginatedInstance->getCollection()->transform(function ($value) {
                return (new self)->mapping($value);
            });
        });
    }

    public static function getRole(int $id): ?array
    {
        $role = Role::with('permissions')->find($id);

        return $role ? (new self)->mapping($role) : null;
    }

    /**
     * Mengelompokkan seluruh permission berdasarkan kata pertama nama permission
     * (mis. "patient show" & "patient recap" -> grup "patient").
     */
    public static function getGroupedPermissions(): array
    {
        return Permission::orderBy('name')
            ->get()
            ->groupBy(fn($permission) => explode(' ', $permission->name)[0])
            ->map(fn($group) => $group->pluck('name')->toArray())
            ->toArray();
    }

    public static function create(string $name, array $permissions = []): Role
    {
        $role = Role::create([
            'name' => trim($name),
            'guard_name' => 'web',
        ]);
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }

    public static function update(int $id, string $name, array $permissions = []): Role
    {
        $role = Role::findOrFail($id);
        $role->update(['name' => trim($name)]);
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }

    public static function delete(int $id): void
    {
        Role::findOrFail($id)->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
