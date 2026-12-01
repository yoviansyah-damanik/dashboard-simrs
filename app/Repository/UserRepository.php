<?php

namespace App\Repository;

use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Spatie\Permission\Models\Role;

interface UserInterface {}

class UserRepository implements UserInterface
{
    private function mapping(User $user): array
    {
        return [
            'id' => $user->id,
            'username' => $user->username,
            'name' => $user->name,
            'email' => $user->email,
            'as' => $user->as,
            'role' => $user->roles->first()?->name ?? ($user->roleName ?: '-'),
            'sso_roles' => $user->relationLoaded('ssoRoles')
                ? $user->ssoRoles->map(fn($r) => [
                    'level' => $r->level,
                    'code' => $r->code,
                    'name' => $r->name,
                ])->values()->all()
                : [],
            'is_active' => (bool) $user->is_active,
            'created_at' => $user->created_at,
            'last_login_at' => $user->last_login_at,
        ];
    }

    public static function getUser(string $id): ?array
    {
        $user = User::with(['roles', 'ssoRoles'])->find($id);

        return $user ? (new self)->mapping($user) : null;
    }

    public static function create(array $data): User
    {
        $user = User::create([
            'username' => trim($data['username']),
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'as' => trim($data['as']),
            'password' => bcrypt($data['password']),
            'is_active' => true,
        ]);

        if (!empty($data['role'])) {
            $user->assignRole($data['role']);
        }

        return $user;
    }

    public static function update(string $id, array $data): User
    {
        $user = User::findOrFail($id);

        $user->update([
            'username' => trim($data['username']),
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'as' => trim($data['as']),
        ]);

        if (!empty($data['role'])) {
            $user->syncRoles([$data['role']]);
        }

        return $user;
    }

    public static function delete(string $id): void
    {
        User::findOrFail($id)->delete();
    }

    public static function resetPassword(string $id, string $password): void
    {
        User::findOrFail($id)->update([
            'password' => bcrypt($password),
        ]);
    }

    public static function toggleActive(string $id): User
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);

        return $user;
    }

    public static function getSummaryStats(): array
    {
        $total = User::count();
        $aktif = User::where('is_active', true)->count();
        $nonaktif = max(0, $total - $aktif);
        $totalRoles = Role::count();

        return [
            'total' => $total,
            'aktif' => $aktif,
            'nonaktif' => $nonaktif,
            'total_roles' => $totalRoles,
        ];
    }

    public static function getAll(
        ?string $search = null,
        string | array $role = 'semua',
        int $limit = 10,
        string $status = 'semua'
    ): array | LengthAwarePaginator {
        $trimmed = trim((string) $search);

        $query = User::with(['roles', 'ssoRoles'])
            ->when(
                $role && $role !== 'semua',
                fn($q) => $q->role($role)
            )
            ->when(
                $status === 'aktif',
                fn($q) => $q->where('is_active', true)
            )
            ->when(
                $status === 'nonaktif',
                fn($q) => $q->where('is_active', false)
            )
            ->when($trimmed !== '', function ($q) use ($trimmed) {
                $q->where(function ($w) use ($trimmed) {
                    $w->where('username', 'like', "%{$trimmed}%")
                        ->orWhere('name', 'like', "%{$trimmed}%")
                        ->orWhere('email', 'like', "%{$trimmed}%")
                        ->orWhere('as', 'like', "%{$trimmed}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('name', 'asc');

        return tap($query->paginate($limit), function ($paginatedInstance) {
            return $paginatedInstance->getCollection()->transform(function ($value) {
                return (new self)->mapping($value);
            });
        });
    }
}
