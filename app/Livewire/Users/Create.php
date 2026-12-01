<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Repository\UserRepository;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Create extends Component
{
    use LivewireAlert;

    public ?string $userId = null;

    public string $username = '';
    public string $name = '';
    public string $email = '';
    public string $as = '';
    public string $password = '';
    public string $role = '';

    public array $roles = [];

    public function mount(): void
    {
        $this->loadRoles();
    }

    private function loadRoles(): void
    {
        $this->roles = Role::orderBy('name')
            ->get()
            ->map(fn($item) => ['title' => $item->name, 'value' => $item->name])
            ->toArray();
    }

    /**
     * Menyiapkan form untuk mode tambah (tanpa $id) atau ubah (dengan $id) pengguna.
     */
    #[On('setUserForm')]
    public function setUserForm(?string $id = null): void
    {
        $this->loadRoles();
        $this->resetValidation();
        $this->reset(['userId', 'username', 'name', 'email', 'as', 'password', 'role']);

        if ($id) {
            $user = User::with('roles')->find($id);

            if ($user) {
                $this->userId = (string) $user->id;
                $this->username = (string) $user->username;
                $this->name = (string) $user->name;
                $this->email = (string) ($user->email ?? '');
                $this->as = (string) ($user->as ?? '');
                $this->role = (string) ($user->roles->first()?->name ?? ($this->roles[0]['value'] ?? ''));
            }
        } else {
            // Pilih peran pertama secara default agar select selalu tersinkron
            $this->role = (string) ($this->roles[0]['value'] ?? '');
        }
    }

    public function render()
    {
        return view('pages.users.create');
    }

    private function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:30', Rule::unique('users', 'username')->ignore($this->userId)],
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($this->userId)],
            'as' => ['required', 'string', 'max:60'],
            'password' => $this->userId
                ? ['nullable', Password::min(8)->mixedCase()->numbers()]
                : ['required', Password::min(8)->mixedCase()->numbers()],
            'role' => ['required', 'string', 'exists:roles,name'],
        ];
    }

    private function attributes(): array
    {
        return [
            'username' => 'Nama Pengguna',
            'name' => 'Nama Lengkap',
            'email' => 'Email',
            'as' => 'Jabatan',
            'password' => 'Kata Sandi',
            'role' => 'Peran',
        ];
    }

    public function updated($attribute): void
    {
        if (array_key_exists($attribute, $this->rules())) {
            $this->validateOnly($attribute, $this->rules(), [], $this->attributes());
        }
    }

    public function save(): void
    {
        $this->validate($this->rules(), [], $this->attributes());

        try {
            if ($this->userId) {
                UserRepository::update($this->userId, [
                    'username' => $this->username,
                    'name' => $this->name,
                    'email' => $this->email,
                    'as' => $this->as,
                    'role' => $this->role,
                ]);

                if ($this->password !== '') {
                    UserRepository::resetPassword($this->userId, $this->password);
                }

                $this->alert('success', 'Berhasil memperbaharui data pengguna.');
            } else {
                UserRepository::create([
                    'username' => $this->username,
                    'name' => $this->name,
                    'email' => $this->email,
                    'as' => $this->as,
                    'password' => $this->password,
                    'role' => $this->role,
                ]);

                $this->alert('success', 'Berhasil menambahkan pengguna baru.');
            }

            $this->dispatch('refreshUsers');
            $this->dispatch('toggle-create-user-modal');
        } catch (\Throwable $e) {
            $this->alert('error', $e->getMessage());
        }
    }
}
