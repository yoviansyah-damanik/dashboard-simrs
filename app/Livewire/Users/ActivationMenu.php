<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Repository\UserRepository;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Component;

class ActivationMenu extends Component
{
    use LivewireAlert;

    public ?string $userId = null;
    public ?string $name = null;
    public bool $isActive = true;

    #[On('setUserToActivate')]
    public function setUserToActivate(string $id): void
    {
        $user = User::find($id);

        if ($user) {
            $this->userId = (string) $user->id;
            $this->name = $user->name;
            $this->isActive = (bool) $user->is_active;
        }
    }

    public function toggle(): void
    {
        if (!$this->userId) {
            return;
        }

        // Cegah menonaktifkan akun sendiri
        if ($this->isActive && (string) auth()->id() === (string) $this->userId) {
            $this->alert('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
            return;
        }

        try {
            $user = UserRepository::toggleActive($this->userId);
            $this->isActive = (bool) $user->is_active;

            $this->alert('success', $this->isActive ? 'Berhasil mengaktifkan pengguna.' : 'Berhasil menonaktifkan pengguna.');
            $this->dispatch('refreshUsers');
            $this->dispatch('toggle-activation-user-modal');
        } catch (\Throwable $e) {
            $this->alert('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('pages.users.activation-menu');
    }
}
