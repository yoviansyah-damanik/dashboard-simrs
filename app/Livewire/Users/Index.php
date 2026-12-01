<?php

namespace App\Livewire\Users;

use App\Helpers\FilterHelper;
use App\Repository\UserRepository;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public array $limits;
    public array $roles;

    #[Url]
    public string $search = '';

    #[Url]
    public string $limit = '10';

    #[Url]
    public string $role = 'semua';

    #[Url]
    public string $status = 'semua'; // semua | aktif | nonaktif

    #[On('refreshUsers')]
    public function refreshUsers(): void
    {
        // Memicu render ulang daftar pengguna setelah aksi tambah/ubah/hapus/aktivasi
    }

    public function mount(): void
    {
        $this->limits = FilterHelper::getPerPageList();
        $this->limit = $this->limit ?: (string) $this->limits[0];

        $this->roles = FilterHelper::getRoles();
        $this->role = $this->role ?: ($this->roles[0]['value'] ?? 'semua');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->role = $this->roles[0]['value'] ?? 'semua';
        $this->status = 'semua';
        $this->resetPage();
    }

    public function render()
    {
        $users = UserRepository::getAll(
            search: $this->search,
            role: $this->role,
            limit: (int) $this->limit,
            status: $this->status
        );

        return view('pages.users.index', [
            'users' => $users,
            'summaryStats' => UserRepository::getSummaryStats(),
        ])->title('Manajemen Pengguna');
    }
}
