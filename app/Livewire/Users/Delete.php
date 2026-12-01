<?php

namespace App\Livewire\Users;

use App\Models\User;
use App\Repository\UserRepository;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Component;

class Delete extends Component
{
    use LivewireAlert;

    public ?string $userId = null;
    public ?string $name = null;

    #[On('setUserToDelete')]
    public function setUserToDelete(string $id): void
    {
        $user = User::find($id);

        if ($user) {
            $this->userId = (string) $user->id;
            $this->name = $user->name;
        }
    }

    public function delete(): void
    {
        if (!$this->userId) {
            return;
        }

        // Cegah pengguna menghapus akunnya sendiri yang sedang login
        if ((string) auth()->id() === (string) $this->userId) {
            $this->alert('error', 'Anda tidak dapat menghapus akun yang sedang digunakan untuk login.');
            return;
        }

        try {
            UserRepository::delete($this->userId);

            $this->alert('success', 'Berhasil menghapus pengguna.');
            $this->dispatch('refreshUsers');
            $this->dispatch('toggle-delete-user-modal');
        } catch (\Throwable $e) {
            $this->alert('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('pages.users.delete');
    }
}
