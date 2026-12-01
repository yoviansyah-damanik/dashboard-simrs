<x-content>
    <x-breadcrumb title="Manajemen Pengguna" :items="[['title' => 'Pengaturan'], ['title' => 'Manajemen Pengguna']]" />

    @php
        $totalResults = $users->total();
        $authId = (string) auth()->id();
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header & Action --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                        <span class="icon-[solar--users-group-rounded-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                                Manajemen Pengguna Sistem
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">
                                {{ number_format($totalResults, 0, ',', '.') }} akun
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Kelola akun pengguna, penetapan peran (role), pengaturan ulang kata sandi, dan status aktivasi
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @can('role_and_permissions')
                        <a href="{{ route('role-and-permissions') }}"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                            <span class="icon-[solar--shield-keyhole-bold-duotone] text-base text-indigo-500"></span>
                            <span>Kelola Hak Akses</span>
                        </a>
                    @endcan

                    <button type="button"
                        x-on:click="$dispatch('toggle-create-user-modal')"
                        wire:click="$dispatch('setUserForm', { id: null })"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-all cursor-pointer">
                        <span class="icon-[solar--user-plus-bold-duotone] text-base"></span>
                        <span>Tambah Pengguna</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 2. 4 Executive KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pengguna</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($summaryStats['total']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <span class="icon-[solar--users-group-two-rounded-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun Aktif</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">{{ number_format($summaryStats['aktif']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                        <span class="icon-[solar--user-check-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Akun Nonaktif</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-rose-600 dark:text-rose-400 mt-1 tabular-nums">{{ number_format($summaryStats['nonaktif']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                        <span class="icon-[solar--user-block-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Peran (Role)</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">{{ number_format($summaryStats['total_roles']) }}</h3>
                    </div>
                    <div class="w-10 h-10 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                        <span class="icon-[solar--shield-user-bold-duotone] text-2xl"></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Smart Search & Filter Bar --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col xl:flex-row items-stretch xl:items-center gap-3">
                <div class="relative flex-1">
                    <input type="text" wire:model.live.debounce.400ms="search"
                        placeholder="Cari Username, Nama Lengkap, Email, atau Jabatan..."
                        class="w-full pl-10 pr-9 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all">
                    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <span class="icon-[solar--magnifer-bold-duotone] text-lg"></span>
                    </div>
                    @if ($search !== '')
                        <button type="button" wire:click="$set('search', '')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition cursor-pointer">
                            <span class="icon-[solar--close-circle-bold] text-lg"></span>
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select wire:model.live="role"
                        class="px-3 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 outline-none cursor-pointer">
                        @foreach ($roles as $r)
                            <option value="{{ $r['value'] }}" class="dark:bg-slate-900">Peran: {{ $r['title'] ?? $r['label'] ?? $r['value'] }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="status"
                        class="px-3 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 outline-none cursor-pointer">
                        <option value="semua" class="dark:bg-slate-900">Status: Semua</option>
                        <option value="aktif" class="dark:bg-slate-900">Status: Aktif</option>
                        <option value="nonaktif" class="dark:bg-slate-900">Status: Nonaktif</option>
                    </select>

                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl">
                        <span class="text-[11px] font-semibold text-slate-400">Baris:</span>
                        <select wire:model.live="limit"
                            class="bg-transparent border-none text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-0 py-1 pr-6 pl-1 cursor-pointer outline-none">
                            @foreach ($limits as $lim)
                                <option value="{{ $lim }}" class="dark:bg-slate-900">{{ $lim }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($search !== '' || $role !== 'semua' || $status !== 'semua')
                        <button type="button" wire:click="resetFilters"
                            class="inline-flex items-center gap-1 px-3 py-2.5 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 transition cursor-pointer">
                            <span class="icon-[solar--restart-bold-duotone] text-sm"></span>
                            <span>Reset</span>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        {{-- 4. Modern User Table --}}
        <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[900px]">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3.5 text-center w-12">#</th>
                            <th class="px-4 py-3.5">Pengguna</th>
                            <th class="px-4 py-3.5">Username &amp; Email</th>
                            <th class="px-4 py-3.5">Peran &amp; Jabatan</th>
                            <th class="px-4 py-3.5 text-center">Status</th>
                            <th class="px-4 py-3.5 text-center w-44">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                        @forelse ($users as $user)
                            @php
                                $isSelf = (string) $user['id'] === $authId;
                                $initials = collect(explode(' ', trim($user['name'])))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3.5 text-center text-slate-400 tabular-nums">
                                    {{ $users->perPage() * ($users->currentPage() - 1) + $loop->iteration }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $user['is_active'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300' : 'bg-slate-200 dark:bg-slate-800 text-slate-500' }}">
                                            {{ $initials ?: 'U' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-slate-800 dark:text-white text-xs sm:text-sm truncate">{{ $user['name'] }}</span>
                                                @if ($isSelf)
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-indigo-500/15 text-indigo-600 dark:text-indigo-400">Anda</span>
                                                @endif
                                            </div>
                                            @if (!empty($user['last_login_at']))
                                                <p class="text-[10px] text-slate-400 mt-0.5">Login terakhir: {{ \Carbon\Carbon::parse($user['last_login_at'])->diffForHumans() }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-mono font-bold text-slate-700 dark:text-slate-200">{{ '@' . $user['username'] }}</div>
                                    <div class="text-[11px] text-slate-400 mt-0.5">{{ $user['email'] ?: '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase bg-indigo-500/10 text-indigo-700 dark:text-indigo-300">
                                        <span class="icon-[solar--shield-user-bold-duotone] text-xs"></span>
                                        {{ $user['role'] }}
                                    </span>
                                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $user['as'] ?: '-' }}</div>
                                    @if (!empty($user['sso_roles']))
                                        <div class="flex flex-wrap gap-1 mt-1">
                                            @foreach ($user['sso_roles'] as $sr)
                                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300" title="SSO Level {{ $sr['level'] }} ({{ $sr['code'] }})">
                                                    L{{ $sr['level'] }}: {{ $sr['name'] }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if ($user['is_active'])
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-rose-500/10 text-rose-600 dark:text-rose-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" title="Ubah Pengguna"
                                            x-on:click="$dispatch('toggle-create-user-modal')"
                                            wire:click="$dispatch('setUserForm', { id: '{{ $user['id'] }}' })"
                                            class="p-2 rounded-lg bg-sky-500/10 hover:bg-sky-600 text-sky-600 dark:text-sky-400 hover:text-white transition cursor-pointer">
                                            <span class="icon-[solar--pen-new-square-bold-duotone] text-base"></span>
                                        </button>

                                        <button type="button" title="Atur Ulang Kata Sandi"
                                            x-on:click="$dispatch('toggle-reset-password-user-modal')"
                                            wire:click="$dispatch('setUserToResetPassword', { id: '{{ $user['id'] }}' })"
                                            class="p-2 rounded-lg bg-indigo-500/10 hover:bg-indigo-600 text-indigo-600 dark:text-indigo-400 hover:text-white transition cursor-pointer">
                                            <span class="icon-[solar--key-bold-duotone] text-base"></span>
                                        </button>

                                        <button type="button" title="{{ $user['is_active'] ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                            @if($isSelf) disabled @endif
                                            x-on:click="$dispatch('toggle-activation-user-modal')"
                                            wire:click="$dispatch('setUserToActivate', { id: '{{ $user['id'] }}' })"
                                            class="p-2 rounded-lg transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed {{ $user['is_active'] ? 'bg-amber-500/10 hover:bg-amber-500 text-amber-600 dark:text-amber-400 hover:text-white' : 'bg-emerald-500/10 hover:bg-emerald-600 text-emerald-600 dark:text-emerald-400 hover:text-white' }}">
                                            <span class="{{ $user['is_active'] ? 'icon-[solar--lock-bold-duotone]' : 'icon-[solar--lock-unlocked-bold-duotone]' }} text-base"></span>
                                        </button>

                                        <button type="button" title="Hapus Pengguna"
                                            @if($isSelf) disabled @endif
                                            x-on:click="$dispatch('toggle-delete-user-modal')"
                                            wire:click="$dispatch('setUserToDelete', { id: '{{ $user['id'] }}' })"
                                            class="p-2 rounded-lg bg-rose-500/10 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white transition cursor-pointer disabled:opacity-30 disabled:cursor-not-allowed">
                                            <span class="icon-[solar--trash-bin-trash-bold-duotone] text-base"></span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                    <span class="icon-[solar--user-cross-bold-duotone] text-5xl text-slate-300 dark:text-slate-600 mb-2"></span>
                                    <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Tidak ada pengguna ditemukan</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages() || $totalResults > 0)
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($users->firstItem() ?? 0) }}</strong>
                        &ndash; <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($users->lastItem() ?? 0) }}</strong>
                        dari <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($totalResults) }}</strong> pengguna
                    </div>
                    <div>
                        {{ $users->links(data: ['scrollTo' => false]) }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modals (wajib modifier !mt-0) --}}
    <div wire:ignore class="!mt-0">
        <x-modal name="create-user-modal" size="2xl" modalTitle="Formulir Pengguna" class="!mt-0">
            <livewire:users.create />
        </x-modal>

        <x-modal name="reset-password-user-modal" size="lg" modalTitle="Atur Ulang Kata Sandi" class="!mt-0">
            <livewire:users.forgot-password />
        </x-modal>

        <x-modal name="activation-user-modal" size="lg" modalTitle="Status Aktivasi Pengguna" class="!mt-0">
            <livewire:users.activation-menu />
        </x-modal>

        <x-modal name="delete-user-modal" size="lg" modalTitle="Hapus Pengguna" class="!mt-0">
            <livewire:users.delete />
        </x-modal>
    </div>
</x-content>
