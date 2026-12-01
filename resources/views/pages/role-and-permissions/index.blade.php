<x-content>
    <x-breadcrumb title="Hak Akses & Peran" :items="[['title' => 'Pengaturan'], ['title' => 'Hak Akses']]" />

    @php
        $totalResults = $roles->total();
        $totalPerms = max(1, (int) ($summaryStats['total_permissions'] ?? 1));
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white flex items-center justify-center shadow-lg shadow-indigo-500/20 shrink-0">
                        <span class="icon-[solar--shield-keyhole-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                                Manajemen Peran &amp; Hak Akses (RBAC)
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 tabular-nums">
                                {{ number_format($totalResults) }} peran
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Atur peran pengguna dan matriks izin akses setiap modul Dashboard SIMRS
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('users')
                        <a href="{{ route('users') }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                            <span class="icon-[solar--users-group-rounded-bold-duotone] text-base text-emerald-500"></span>
                            <span>Manajemen Pengguna</span>
                        </a>
                    @endcan

                    <button type="button" wire:click="syncSsoRoles" wire:loading.attr="disabled" wire:target="syncSsoRoles"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm transition-all cursor-pointer disabled:opacity-60">
                        <span wire:loading.remove wire:target="syncSsoRoles" class="icon-[solar--refresh-circle-bold-duotone] text-base"></span>
                        <span wire:loading wire:target="syncSsoRoles" class="icon-[solar--refresh-bold-duotone] text-base animate-spin"></span>
                        <span>Sync Master Role SSO</span>
                    </button>

                    <button type="button"
                        x-on:click="$dispatch('toggle-role-form-modal')"
                        wire:click="$dispatch('setRoleForm', { id: null })"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-all cursor-pointer">
                        <span class="icon-[solar--shield-plus-bold-duotone] text-base"></span>
                        <span>Tambah Peran</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 2. 4 Executive KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Peran</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">{{ number_format($summaryStats['total_roles']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <span class="icon-[solar--shield-user-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Hak Akses</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($summaryStats['total_permissions']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <span class="icon-[solar--key-minimalistic-square-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Grup Modul</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-sky-600 dark:text-sky-400 mt-1 tabular-nums">{{ number_format($summaryStats['total_groups']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                        <span class="icon-[solar--layers-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengguna Ber-Peran</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-amber-600 dark:text-amber-400 mt-1 tabular-nums">{{ number_format($summaryStats['assigned_users']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <span class="icon-[solar--users-group-two-rounded-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2b. Tab Switcher: Peran Lokal (Spatie) vs Katalog Role 3 Level (SSO) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex p-1 bg-white dark:bg-slate-900/80 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-sm">
                <button type="button" wire:click="setTab('spatie')"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $tab === 'spatie' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span class="icon-[solar--shield-user-bold-duotone] text-base"></span>
                    <span>Peran &amp; Izin Lokal</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $tab === 'spatie' ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-500' }}">
                        {{ number_format($summaryStats['total_roles']) }}
                    </span>
                </button>
                <button type="button" wire:click="setTab('sso')"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition cursor-pointer {{ $tab === 'sso' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                    <span class="icon-[solar--layers-minimalistic-bold-duotone] text-base"></span>
                    <span>Katalog Role 3 Level (SSO)</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black {{ $tab === 'sso' ? 'bg-white/20 text-white' : 'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' }}">
                        {{ number_format($ssoStats['total']) }}
                    </span>
                </button>
            </div>

            @if ($tab === 'sso')
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                    <span class="px-2.5 py-1 rounded-lg bg-indigo-500/10 text-indigo-700 dark:text-indigo-300">Lv1 Sistem: {{ $ssoStats['level_1'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-sky-500/10 text-sky-700 dark:text-sky-300">Lv2 Profesi: {{ $ssoStats['level_2'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">Lv3 Jabatan: {{ $ssoStats['level_3'] }}</span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-300">Terpetakan: {{ $ssoStats['mapped'] }}</span>
                </div>
            @endif
        </div>

        @if ($tab === 'spatie')
        {{-- 3. Search & Per-Page Bar --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                <div class="relative flex-1">
                    <input type="text" wire:model.live.debounce.400ms="search"
                        placeholder="Cari berdasarkan Nama Peran (Role)..."
                        class="w-full pl-10 pr-9 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all">
                    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <span class="icon-[solar--magnifer-bold-duotone] text-lg"></span>
                    </div>
                    @if ($search !== '')
                        <button type="button" wire:click="resetFilters"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition cursor-pointer">
                            <span class="icon-[solar--close-circle-bold] text-lg"></span>
                        </button>
                    @endif
                </div>

                <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl shrink-0">
                    <span class="text-[11px] font-semibold text-slate-400">Baris:</span>
                    <select wire:model.live="limit"
                        class="bg-transparent border-none text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-0 py-1 pr-6 pl-1 cursor-pointer outline-none">
                        @foreach ($limits as $lim)
                            <option value="{{ $lim }}" class="dark:bg-slate-900">{{ $lim }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- 4. Modern Role & Permission Table --}}
        <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[800px]">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3.5 text-center w-12">#</th>
                            <th class="px-4 py-3.5">Nama Peran</th>
                            <th class="px-4 py-3.5">Cakupan Hak Akses</th>
                            <th class="px-4 py-3.5 text-center w-36">Pengguna</th>
                            <th class="px-4 py-3.5 text-center w-32">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                        @forelse ($roles as $role)
                            @php
                                $covPct = min(100, round(($role['permissions_count'] / $totalPerms) * 100, 1));
                                $previewPerms = array_slice($role['permissions'] ?? [], 0, 4);
                                $extraCount = max(0, $role['permissions_count'] - count($previewPerms));
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3.5 text-center text-slate-400 tabular-nums">
                                    {{ $roles->perPage() * ($roles->currentPage() - 1) + $loop->iteration }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                            <span class="icon-[solar--shield-user-bold-duotone] text-lg"></span>
                                        </div>
                                        <div>
                                            <div class="font-black text-slate-800 dark:text-white text-xs sm:text-sm">{{ $role['name'] }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $role['permissions_count'] }} dari {{ $totalPerms }} izin ({{ $covPct }}%)</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="w-40 h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden mb-2">
                                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $covPct }}%"></div>
                                    </div>
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($previewPerms as $perm)
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-mono text-slate-600 dark:text-slate-300">{{ $perm }}</span>
                                        @empty
                                            <span class="text-[10px] italic text-slate-400">Belum ada hak akses</span>
                                        @endforelse
                                        @if ($extraCount > 0)
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-500/10 text-[10px] font-bold text-emerald-700 dark:text-emerald-400">+{{ $extraCount }} lainnya</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-black bg-sky-500/10 text-sky-700 dark:text-sky-400 tabular-nums">
                                        {{ number_format($role['users_count']) }} akun
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" title="Ubah Hak Akses"
                                            x-on:click="$dispatch('toggle-role-form-modal')"
                                            wire:click="$dispatch('setRoleForm', { id: {{ $role['id'] }} })"
                                            class="p-2 rounded-lg bg-sky-500/10 hover:bg-sky-600 text-sky-600 dark:text-sky-400 hover:text-white transition cursor-pointer">
                                            <span class="icon-[solar--pen-new-square-bold-duotone] text-base"></span>
                                        </button>

                                        <button type="button" title="Hapus Peran"
                                            x-on:click="$dispatch('toggle-delete-role-modal')"
                                            wire:click="$dispatch('setRoleToDelete', { id: {{ $role['id'] }} })"
                                            class="p-2 rounded-lg bg-rose-500/10 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white transition cursor-pointer">
                                            <span class="icon-[solar--trash-bin-trash-bold-duotone] text-base"></span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                    <span class="icon-[solar--shield-cross-bold-duotone] text-5xl text-slate-300 dark:text-slate-600 mb-2"></span>
                                    <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Tidak ada peran ditemukan</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($roles->hasPages() || $totalResults > 0)
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($roles->firstItem() ?? 0) }}</strong>
                        &ndash; <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($roles->lastItem() ?? 0) }}</strong>
                        dari <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($totalResults) }}</strong> peran
                    </div>
                    <div>
                        {{ $roles->links(data: ['scrollTo' => false]) }}
                    </div>
                </div>
            @endif
        </div>
        @else
        {{-- TAB 2: Katalog Role 3 Level (SSO OAuth-RS) --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
            <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-1.5">
                    @foreach (['all' => 'Semua Level', '1' => 'Level 1 · Sistem', '2' => 'Level 2 · Profesi', '3' => 'Level 3 · Jabatan'] as $lvlKey => $lvlLabel)
                        <button type="button" wire:click="setSsoLevel('{{ $lvlKey }}')"
                            class="px-3 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer {{ $ssoLevel === $lvlKey ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700' }}">
                            {{ $lvlLabel }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1 lg:max-w-md">
                    <div class="relative flex-1">
                        <input type="text" wire:model.live.debounce.400ms="ssoSearch"
                            placeholder="Cari kode / nama role SSO..."
                            class="w-full pl-9 pr-8 py-2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-indigo-500/20 outline-none transition-all">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <span class="icon-[solar--magnifer-bold-duotone] text-base"></span>
                        </div>
                        @if ($ssoSearch !== '')
                            <button type="button" wire:click="resetFilters"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition cursor-pointer">
                                <span class="icon-[solar--close-circle-bold] text-base"></span>
                            </button>
                        @endif
                    </div>

                    <div class="flex items-center gap-1.5 px-3 py-1 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl shrink-0">
                        <span class="text-[11px] font-semibold text-slate-400">Baris:</span>
                        <select wire:model.live="limit"
                            class="bg-transparent border-none text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-0 py-1 pr-6 pl-1 cursor-pointer outline-none">
                            @foreach ($limits as $lim)
                                <option value="{{ $lim }}" class="dark:bg-slate-900">{{ $lim }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Saat pengguna masuk via SSO, Dashboard SIMRS mencocokkan klaim <code class="font-mono text-indigo-600 dark:text-indigo-400">roles[]</code> (prioritas <strong>Level 3 → Level 2 → Level 1</strong>) terhadap pemetaan peran lokal di bawah ini.
            </p>
        </div>

        <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[880px]">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3.5 text-center w-12">#</th>
                            <th class="px-4 py-3.5 w-36">Level</th>
                            <th class="px-4 py-3.5">Nama &amp; Kode Role SSO</th>
                            <th class="px-4 py-3.5">Hierarki Induk</th>
                            <th class="px-4 py-3.5 text-center w-28">Status</th>
                            <th class="px-4 py-3.5 w-64">Pemetaan Peran Dashboard</th>
                            <th class="px-4 py-3.5 text-center w-24">Akun</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                        @forelse ($ssoRoles as $ssoRole)
                            @php
                                $lvlStyle = match ((int) $ssoRole->level) {
                                    1 => 'bg-indigo-500/10 text-indigo-700 dark:text-indigo-300',
                                    2 => 'bg-sky-500/10 text-sky-700 dark:text-sky-300',
                                    default => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors {{ !$ssoRole->is_active ? 'opacity-60' : '' }}">
                                <td class="px-4 py-3.5 text-center text-slate-400 tabular-nums">
                                    {{ $ssoRoles->perPage() * ($ssoRoles->currentPage() - 1) + $loop->iteration }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-[10px] font-black uppercase {{ $lvlStyle }}">
                                        {{ $ssoRole->levelLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-800 dark:text-white">{{ $ssoRole->name }}</span>
                                        @if ($ssoRole->is_override)
                                            <span class="px-1.5 py-0.5 rounded bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[9px] font-black uppercase">Override</span>
                                        @endif
                                    </div>
                                    <div class="text-[10px] font-mono text-slate-400 mt-0.5">{{ $ssoRole->code }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                    @if ($ssoRole->parent_level_1_code || $ssoRole->parent_level_2_code)
                                        <div class="flex flex-wrap items-center gap-1">
                                            @if ($ssoRole->parent_level_1_code)
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800">L1: {{ $ssoRole->parent_level_1_code }}</span>
                                            @endif
                                            @if ($ssoRole->parent_level_2_code)
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800">L2: {{ $ssoRole->parent_level_2_code }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-slate-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($ssoRole->is_active)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-slate-200 dark:bg-slate-800 text-slate-500">
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <select wire:change="mapSsoRoleToSpatie({{ $ssoRole->id }}, $event.target.value)"
                                        class="w-full px-2.5 py-1.5 rounded-xl text-xs font-semibold bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none cursor-pointer">
                                        <option value="" @selected(empty($ssoRole->spatie_role_id))>-- Default / Otomatis --</option>
                                        @foreach ($spatieRoleOptions as $opt)
                                            <option value="{{ $opt->id }}" @selected((int) $ssoRole->spatie_role_id === (int) $opt->id)>
                                                {{ $opt->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-sky-500/10 text-sky-700 dark:text-sky-400 tabular-nums">
                                        {{ number_format($ssoRole->users_count) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                                    <span class="icon-[solar--layers-minimalistic-bold-duotone] text-5xl text-slate-300 dark:text-slate-600 mb-2"></span>
                                    <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Belum ada katalog role 3 level dari SSO</p>
                                    <p class="text-xs text-slate-400 mt-1">Klik tombol <strong>Sync Master Role SSO</strong> di kanan atas untuk menarik katalog dari portal OAuth-RS.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($ssoRoles->hasPages() || $ssoRoles->total() > 0)
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($ssoRoles->firstItem() ?? 0) }}</strong>
                        &ndash; <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($ssoRoles->lastItem() ?? 0) }}</strong>
                        dari <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($ssoRoles->total()) }}</strong> role SSO
                    </div>
                    <div>
                        {{ $ssoRoles->links(data: ['scrollTo' => false]) }}
                    </div>
                </div>
            @endif
        </div>
        @endif
    </div>

    {{-- Modals (wajib modifier !mt-0) --}}
    <div wire:ignore class="!mt-0">
        <x-modal name="role-form-modal" size="3xl" modalTitle="Formulir Peran & Hak Akses" class="!mt-0">
            <livewire:role-and-permissions.form />
        </x-modal>

        <x-modal name="delete-role-modal" size="lg" modalTitle="Hapus Peran" class="!mt-0">
            <livewire:role-and-permissions.delete />
        </x-modal>
    </div>
</x-content>
