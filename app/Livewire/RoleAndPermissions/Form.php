<?php

namespace App\Livewire\RoleAndPermissions;

use App\Repository\RoleAndPermissionRepository;
use Illuminate\Validation\Rule;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Form extends Component
{
    use LivewireAlert;

    public ?int $roleId = null;

    public string $name = '';
    public string $permissionSearch = '';
    public array $permissions = [];
    public array $groupedPermissions = [];

    public function mount(): void
    {
        $this->groupedPermissions = RoleAndPermissionRepository::getGroupedPermissions();
    }

    /**
     * Menyiapkan form untuk mode tambah (tanpa $id) atau ubah (dengan $id) peran.
     */
    #[On('setRoleForm')]
    public function setRoleForm(?int $id = null): void
    {
        $this->groupedPermissions = RoleAndPermissionRepository::getGroupedPermissions();
        $this->resetValidation();
        $this->reset(['roleId', 'name', 'permissions', 'permissionSearch']);

        if ($id) {
            $role = Role::with('permissions')->find($id);

            if ($role) {
                $this->roleId = $role->id;
                $this->name = $role->name;
                $this->permissions = $role->permissions->pluck('name')->toArray();
            }
        }
    }

    public function togglePermissionGroup(string $group, bool $checked): void
    {
        $groupPermissions = $this->groupedPermissions[$group] ?? [];

        if ($checked) {
            $this->permissions = array_values(array_unique([...$this->permissions, ...$groupPermissions]));
        } else {
            $this->permissions = array_values(array_diff($this->permissions, $groupPermissions));
        }
    }

    public function selectAllPermissions(): void
    {
        $all = [];
        foreach ($this->groupedPermissions as $items) {
            foreach ($items as $perm) {
                $all[] = $perm;
            }
        }
        $this->permissions = array_values(array_unique($all));
    }

    public function clearAllPermissions(): void
    {
        $this->permissions = [];
    }

    public function getFilteredGroupedPermissionsProperty(): array
    {
        $keyword = strtolower(trim($this->permissionSearch));
        if ($keyword === '') {
            return $this->groupedPermissions;
        }

        $filtered = [];
        foreach ($this->groupedPermissions as $group => $items) {
            $matched = array_values(array_filter($items, function ($p) use ($keyword, $group) {
                return str_contains(strtolower($p), $keyword) || str_contains(strtolower($group), $keyword);
            }));
            if (!empty($matched)) {
                $filtered[$group] = $matched;
            }
        }

        return $filtered;
    }

    public function getTotalPermissionsCountProperty(): int
    {
        $count = 0;
        foreach ($this->groupedPermissions as $items) {
            $count += count($items);
        }
        return $count;
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:45', Rule::unique('roles', 'name')->ignore($this->roleId)],
            'permissions' => 'array',
        ];
    }

    private function attributes(): array
    {
        return [
            'name' => 'Nama Peran',
            'permissions' => 'Hak Akses',
        ];
    }

    public function updated($attribute): void
    {
        if ($attribute === 'name') {
            $this->validateOnly($attribute, $this->rules(), [], $this->attributes());
        }
    }

    public function save(): void
    {
        $this->validate($this->rules(), [], $this->attributes());

        try {
            if ($this->roleId) {
                RoleAndPermissionRepository::update($this->roleId, $this->name, $this->permissions);
                $this->alert('success', 'Berhasil memperbaharui peran dan hak akses.');
            } else {
                RoleAndPermissionRepository::create($this->name, $this->permissions);
                $this->alert('success', 'Berhasil menambahkan peran baru.');
            }

            $this->dispatch('refreshRoles');
            $this->dispatch('toggle-role-form-modal');
        } catch (\Throwable $e) {
            $this->alert('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('pages.role-and-permissions.form', [
            'filteredGroups' => $this->filteredGroupedPermissions,
            'totalPermissionsCount' => $this->totalPermissionsCount,
        ]);
    }
}
