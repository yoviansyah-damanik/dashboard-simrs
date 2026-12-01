<?php

namespace Tests\Feature;

use App\Livewire\RoleAndPermissions\Delete as RoleDelete;
use App\Livewire\RoleAndPermissions\Form as RoleForm;
use App\Livewire\RoleAndPermissions\Index as RoleIndex;
use App\Livewire\Users\ActivationMenu;
use App\Livewire\Users\Create as UserCreate;
use App\Livewire\Users\Delete as UserDelete;
use App\Livewire\Users\Index as UserIndex;
use App\Models\User;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAndRoleManagementTest extends TestCase
{
    /**
     * Mengambil user yang memiliki akses manajemen pengguna & hak akses.
     */
    protected function getAdminUser(): User
    {
        $user = User::whereHas('roles.permissions', function ($q) {
            $q->where('name', 'users');
        })->first();

        if (!$user) {
            $user = User::first();
        }

        $this->assertNotNull($user, 'Harus ada minimal 1 user di database.');

        return $user;
    }

    /**
     * Memastikan halaman /manajemen-pengguna berhasil dirender dengan UI baru dan KPI.
     */
    public function test_user_management_page_renders_with_redesign(): void
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        $response = $this->get('/manajemen-pengguna');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Pengguna', false);
        $response->assertSee('Total Pengguna', false);
        $response->assertSee('Akun Aktif', false);
        $response->assertSee('Tambah Pengguna', false);
        $response->assertSee('!mt-0', false);
    }

    /**
     * Memastikan pencarian multi-kolom dan filter status pada daftar pengguna berjalan baik.
     */
    public function test_user_index_search_and_filters(): void
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        Livewire::test(UserIndex::class)
            ->set('search', $admin->username)
            ->assertSee($admin->name)
            ->set('status', 'aktif')
            ->assertSet('status', 'aktif')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('status', 'semua')
            ->assertSet('role', 'semua');
    }

    /**
     * Memastikan pembuatan user baru (termasuk email lokal) dan edit user TANPA mengubah password
     * tidak lagi crash (fix bug konkatenasi objek Password).
     */
    public function test_user_can_be_created_and_edited_without_password_change(): void
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        $role = Role::orderBy('name')->first();
        $this->assertNotNull($role, 'Harus ada minimal 1 role di database.');

        $unique = 'testuser_' . time();
        $email = $unique . '@simrs.local';

        try {
            // 1. Tambah pengguna baru dengan email internal .local
            Livewire::test(UserCreate::class)
                ->call('setUserForm', null)
                ->set('username', $unique)
                ->set('name', 'Pengguna Uji Otomatis')
                ->set('email', $email)
                ->set('as', 'Staf Uji SIMRS')
                ->set('password', 'Rahasia123')
                ->set('role', $role->name)
                ->call('save')
                ->assertHasNoErrors()
                ->assertDispatched('refreshUsers')
                ->assertDispatched('toggle-create-user-modal');

            $created = User::where('username', $unique)->first();
            $this->assertNotNull($created);
            $this->assertTrue((bool) $created->is_active);
            $this->assertTrue($created->hasRole($role->name));

            // 2. Ubah pengguna TANPA mengisi password (memastikan bug objek Password sudah diperbaiki)
            Livewire::test(UserCreate::class)
                ->call('setUserForm', (string) $created->id)
                ->set('name', 'Pengguna Uji Terupdate')
                ->set('password', '')
                ->call('save')
                ->assertHasNoErrors()
                ->assertDispatched('refreshUsers');

            $created->refresh();
            $this->assertEquals('Pengguna Uji Terupdate', $created->name);
        } finally {
            User::where('username', $unique)->delete();
        }
    }

    /**
     * Memastikan proteksi anti-hapus dan anti-nonaktifkan akun sendiri bekerja.
     */
    public function test_user_cannot_delete_or_deactivate_self(): void
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        // Coba hapus akun sendiri
        Livewire::test(UserDelete::class)
            ->call('setUserToDelete', (string) $admin->id)
            ->call('delete')
            ->assertNotDispatched('refreshUsers');

        $this->assertNotNull(User::find($admin->id));

        // Coba nonaktifkan akun sendiri
        if ($admin->is_active) {
            Livewire::test(ActivationMenu::class)
                ->call('setUserToActivate', (string) $admin->id)
                ->call('toggle')
                ->assertNotDispatched('refreshUsers');

            $admin->refresh();
            $this->assertTrue((bool) $admin->is_active);
        }
    }

    /**
     * Memastikan halaman /hak-akses berhasil dirender dengan UI baru dan KPI.
     */
    public function test_role_and_permissions_page_renders_with_redesign(): void
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        $response = $this->get('/hak-akses');
        $response->assertStatus(200);
        $response->assertSee('Manajemen Peran & Hak Akses (RBAC)');
        $response->assertSee('Total Peran', false);
        $response->assertSee('Total Hak Akses', false);
        $response->assertSee('Tambah Peran', false);
        $response->assertSee('!mt-0', false);
    }

    /**
     * Memastikan CRUD peran, pencarian permission, selectAll/clearAll, dan proteksi hapus peran sendiri bekerja.
     */
    public function test_role_crud_permission_controls_and_self_lockout_guard(): void
    {
        $admin = $this->getAdminUser();
        $this->actingAs($admin);

        $samplePermission = Permission::first();
        $this->assertNotNull($samplePermission, 'Harus ada minimal 1 permission di database.');

        $roleName = 'Peran Uji ' . time();
        $updatedName = $roleName . ' Edit';

        try {
            // 1. Uji selectAll, clearAll, dan tambah peran baru
            Livewire::test(RoleForm::class)
                ->call('setRoleForm', null)
                ->call('selectAllPermissions')
                ->assertNotSet('permissions', [])
                ->call('clearAllPermissions')
                ->assertSet('permissions', [])
                ->set('permissionSearch', $samplePermission->name)
                ->set('name', $roleName)
                ->set('permissions', [$samplePermission->name])
                ->call('save')
                ->assertHasNoErrors()
                ->assertDispatched('refreshRoles')
                ->assertDispatched('toggle-role-form-modal');

            $createdRole = Role::where('name', $roleName)->first();
            $this->assertNotNull($createdRole);
            $this->assertTrue($createdRole->hasPermissionTo($samplePermission->name));

            // 2. Uji pencarian di halaman index peran
            Livewire::test(RoleIndex::class)
                ->set('search', $roleName)
                ->assertSee($roleName)
                ->call('resetFilters')
                ->assertSet('search', '');

            // 3. Uji ubah nama peran
            Livewire::test(RoleForm::class)
                ->call('setRoleForm', $createdRole->id)
                ->set('name', $updatedName)
                ->call('save')
                ->assertHasNoErrors()
                ->assertDispatched('refreshRoles');

            $createdRole->refresh();
            $this->assertEquals($updatedName, $createdRole->name);

            // 4. Uji hapus peran uji
            Livewire::test(RoleDelete::class)
                ->call('setRoleToDelete', $createdRole->id)
                ->call('delete')
                ->assertDispatched('refreshRoles')
                ->assertDispatched('toggle-delete-role-modal');

            $this->assertNull(Role::find($createdRole->id));

            // 5. Uji proteksi tidak bisa menghapus peran milik akun yang sedang login
            $ownRole = $admin->roles()->first();
            if ($ownRole) {
                Livewire::test(RoleDelete::class)
                    ->call('setRoleToDelete', $ownRole->id)
                    ->call('delete')
                    ->assertNotDispatched('refreshRoles');

                $this->assertNotNull(Role::find($ownRole->id));
            }
        } finally {
            Role::whereIn('name', [$roleName, $updatedName])->delete();
        }
    }
}
