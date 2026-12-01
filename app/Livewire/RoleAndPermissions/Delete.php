<?php

namespace App\Livewire\RoleAndPermissions;

use App\Repository\RoleAndPermissionRepository;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Delete extends Component
{
    use LivewireAlert;

    public ?int $roleId = null;
    public ?string $name = null;
    public int $usersCount = 0;

    #[On('setRoleToDelete')]
    public function setRoleToDelete(int $id): void
    {
        $role = Role::find($id);

        if ($role) {
            $this->roleId = $role->id;
            $this->name = $role->name;
            $this->usersCount = $role->users()->count();
        }
    }

    public function delete(): void
    {
        if (!$this->roleId) {
            return;
        }

        // Cegah menghapus peran yang sedang dipakai oleh pengguna yang login
        $currentUser = auth()->user();
        if ($currentUser && $this->name && $currentUser->hasRole($this->name)) {
            $this->alert('error', 'Anda tidak dapat menghapus peran yang sedang digunakan oleh akun Anda sendiri.');
            return;
        }

        try {
            RoleAndPermissionRepository::delete($this->roleId);

            $this->alert('success', 'Berhasil menghapus peran.');
            $this->dispatch('refreshRoles');
            $this->dispatch('toggle-delete-role-modal');
        } catch (\Throwable $e) {
            $this->alert('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('pages.role-and-permissions.delete');
    }
}
