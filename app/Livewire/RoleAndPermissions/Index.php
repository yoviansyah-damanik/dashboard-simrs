<?php

namespace App\Livewire\RoleAndPermissions;

use App\Helpers\FilterHelper;
use App\Models\SsoRole;
use App\Repository\RoleAndPermissionRepository;
use App\Services\Auth\OAuthRsService;
use App\Services\Auth\SsoRoleCatalogSyncService;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class Index extends Component
{
    use WithPagination, LivewireAlert;

    public array $limits;

    #[Url]
    public string $tab = 'spatie'; // 'spatie' | 'sso'

    #[Url]
    public string $search = '';

    #[Url]
    public string $ssoSearch = '';

    #[Url]
    public string $ssoLevel = 'all'; // 'all' | '1' | '2' | '3'

    #[Url]
    public string $limit = '10';

    #[On('refreshRoles')]
    public function refreshRoles(): void
    {
        // Memicu render ulang tabel peran setelah aksi tambah/ubah/hapus
    }

    public function mount(): void
    {
        $this->limits = FilterHelper::getPerPageList();
        $this->limit = $this->limit ?: (string) $this->limits[0];
        if (!in_array($this->tab, ['spatie', 'sso'], true)) {
            $this->tab = 'spatie';
        }
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'limit', 'tab'], true)) {
            $this->resetPage();
        }
        if (in_array($property, ['ssoSearch', 'ssoLevel', 'limit', 'tab'], true)) {
            $this->resetPage('ssoPage');
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['spatie', 'sso'], true) ? $tab : 'spatie';
        $this->resetPage();
        $this->resetPage('ssoPage');
    }

    public function setSsoLevel(string $level): void
    {
        $this->ssoLevel = in_array($level, ['all', '1', '2', '3'], true) ? $level : 'all';
        $this->resetPage('ssoPage');
    }

    public function resetFilters(): void
    {
        if ($this->tab === 'sso') {
            $this->ssoSearch = '';
            $this->ssoLevel = 'all';
            $this->resetPage('ssoPage');
        } else {
            $this->search = '';
            $this->resetPage();
        }
    }

    /**
     * Sinkronisasi manual katalog master role 3 level dari portal OAuth-RS.
     */
    public function syncSsoRoles(SsoRoleCatalogSyncService $syncService): void
    {
        try {
            $result = $syncService->sync();
            $this->tab = 'sso';
            $this->resetPage('ssoPage');

            $this->alert(
                'success',
                "Sinkronisasi selesai: {$result['synced']} role SSO aktif (Lv1: {$result['levels'][1]}, Lv2: {$result['levels'][2]}, Lv3: {$result['levels'][3]})."
            );
        } catch (\Throwable $e) {
            $this->alert('error', $e->getMessage() ?: 'Gagal menyinkronkan master role dari SSO.');
        }
    }

    /**
     * Memetakan sebuah role 3 level SSO ke peran Spatie lokal di Dashboard SIMRS.
     */
    public function mapSsoRoleToSpatie(int $ssoRoleId, string $spatieRoleId): void
    {
        $ssoRole = SsoRole::find($ssoRoleId);
        if (!$ssoRole) {
            $this->alert('error', 'Role SSO tidak ditemukan.');
            return;
        }

        if ($spatieRoleId === '') {
            $ssoRole->update(['spatie_role_id' => null]);
            $this->alert('success', "Pemetaan peran untuk {$ssoRole->name} dikosongkan.");
            return;
        }

        $spatieRole = Role::find((int) $spatieRoleId);
        if (!$spatieRole) {
            $this->alert('error', 'Peran lokal Dashboard SIMRS tidak ditemukan.');
            return;
        }

        $ssoRole->update(['spatie_role_id' => $spatieRole->id]);
        $this->alert('success', "Role SSO \"{$ssoRole->name}\" dipetakan ke peran \"{$spatieRole->name}\".");
    }

    public function render()
    {
        $roles = RoleAndPermissionRepository::getAll(
            search: $this->search,
            limit: (int) $this->limit
        );

        $ssoKeyword = trim($this->ssoSearch);
        $ssoRoles = SsoRole::with('spatieRole')
            ->withCount('users')
            ->when(in_array($this->ssoLevel, ['1', '2', '3'], true), fn($q) => $q->where('level', (int) $this->ssoLevel))
            ->when($ssoKeyword !== '', function ($q) use ($ssoKeyword) {
                $q->where(function ($w) use ($ssoKeyword) {
                    $w->where('name', 'like', "%{$ssoKeyword}%")
                        ->orWhere('code', 'like', "%{$ssoKeyword}%")
                        ->orWhere('parent_level_1_code', 'like', "%{$ssoKeyword}%")
                        ->orWhere('parent_level_2_code', 'like', "%{$ssoKeyword}%");
                });
            })
            ->orderByDesc('is_active')
            ->orderBy('level')
            ->orderBy('name')
            ->paginate((int) $this->limit, ['*'], 'ssoPage');

        $ssoStats = [
            'total' => SsoRole::where('is_active', true)->count(),
            'level_1' => SsoRole::where('is_active', true)->where('level', 1)->count(),
            'level_2' => SsoRole::where('is_active', true)->where('level', 2)->count(),
            'level_3' => SsoRole::where('is_active', true)->where('level', 3)->count(),
            'mapped' => SsoRole::where('is_active', true)->whereNotNull('spatie_role_id')->count(),
        ];

        return view('pages.role-and-permissions.index', [
            'roles' => $roles,
            'ssoRoles' => $ssoRoles,
            'ssoStats' => $ssoStats,
            'ssoConfigured' => app(OAuthRsService::class)->isConfigured(),
            'spatieRoleOptions' => Role::orderBy('name')->get(['id', 'name']),
            'summaryStats' => RoleAndPermissionRepository::getSummaryStats(),
        ])->title('Hak Akses & Peran');
    }
}
