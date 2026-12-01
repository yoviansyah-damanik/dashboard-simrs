<x-content>
    <x-breadcrumb title="Data Master Pasien" :items="[['title' => 'Data Pasien']]" />

    <x-export-loading wire:target="exportCsv, exportPdf" />

    @php
        $masker = \App\Livewire\Patient\Index::class;
        $filteredTotal = $patients->total();
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Hero Header & Quick Actions --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                        <span class="icon-[solar--users-group-two-rounded-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                                Data Master Pasien SIMRS
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">
                                {{ number_format($filteredTotal, 0, ',', '.') }} hasil
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Direktori terpusat rekam medis pasien, demografi, penjamin, dan status kedinasan TNI/POLRI
                        </p>
                    </div>
                </div>

                {{-- Action Buttons: Mode Privasi, CSV, Cetak PDF Data --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="togglePrivacy"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold border transition-all cursor-pointer {{ $maskPrivacy ? 'bg-amber-500/10 text-amber-700 dark:text-amber-400 border-amber-500/30 ring-1 ring-amber-500/20' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span class="{{ $maskPrivacy ? 'icon-[solar--eye-closed-bold-duotone]' : 'icon-[solar--eye-bold-duotone]' }} text-base"></span>
                        <span>{{ $maskPrivacy ? 'Privasi Aktif' : 'Sensor Privasi' }}</span>
                    </button>

                    <button type="button" wire:click="exportCsv" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-all cursor-pointer disabled:opacity-60">
                        <span class="icon-[solar--file-text-bold-duotone] text-base"></span>
                        <span wire:loading.remove wire:target="exportCsv">Ekspor CSV</span>
                        <span wire:loading wire:target="exportCsv">Menyiapkan...</span>
                    </button>

                    <button type="button" wire:click="exportPdf" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition-all cursor-pointer disabled:opacity-60">
                        <span class="icon-[solar--printer-minimalistic-bold-duotone] text-base"></span>
                        <span wire:loading.remove wire:target="exportPdf">Cetak PDF Data</span>
                        <span wire:loading wire:target="exportPdf">Menyiapkan PDF...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 2. Executive KPI Summary Cards (4 Cards Grid) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            {{-- Card 1: Total Master Pasien --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Master Pasien</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1 tabular-nums tracking-tight">
                            {{ number_format($summaryStats['total'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--user-id-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                    <span>Terfilter saat ini:</span>
                    <strong class="text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($filteredTotal, 0, ',', '.') }} pasien</strong>
                </div>
            </div>

            {{-- Card 2: Registrasi Baru Bulan Ini --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pasien Baru Bulan Ini</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums tracking-tight">
                            {{ number_format($summaryStats['baru_bulan_ini'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--user-plus-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Periode <strong class="text-slate-700 dark:text-slate-200">{{ now()->translatedFormat('F Y') }}</strong>
                </div>
            </div>

            {{-- Card 3: Komposisi Gender --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between mb-1.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Komposisi Gender</p>
                    <span class="icon-[solar--men-bold-duotone] text-sky-500 text-lg"></span>
                </div>
                <div class="flex items-baseline justify-between text-xs font-bold mb-2">
                    <span class="text-sky-600 dark:text-sky-400 tabular-nums">L: {{ number_format($summaryStats['laki_laki'], 0, ',', '.') }} ({{ $summaryStats['pct_laki'] }}%)</span>
                    <span class="text-rose-500 dark:text-rose-400 tabular-nums">P: {{ number_format($summaryStats['perempuan'], 0, ',', '.') }} ({{ $summaryStats['pct_perempuan'] }}%)</span>
                </div>
                <div class="w-full h-2.5 bg-rose-500/80 rounded-full overflow-hidden flex">
                    <div class="bg-sky-500 h-full transition-all duration-500" style="width: {{ $summaryStats['pct_laki'] }}%"></div>
                </div>
                <p class="mt-2 text-[10px] text-slate-400">Proporsi Laki-laki vs Perempuan seluruh master</p>
            </div>

            {{-- Card 4: Kedinasan & Kepesertaan BPJS --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kedinasan & BPJS</p>
                        <div class="mt-1 flex items-center gap-2 text-xs font-black">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">TNI: {{ number_format($summaryStats['total_tni'], 0, ',', '.') }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-700 dark:text-amber-400 tabular-nums">POLRI: {{ number_format($summaryStats['total_polri'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--shield-user-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
                    <span>Terdata No. BPJS:</span>
                    <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($summaryStats['dengan_bpjs'], 0, ',', '.') }} ({{ $summaryStats['pct_bpjs'] }}%)</strong>
                </div>
            </div>
        </div>

        {{-- 3. Smart Search Bar & Collapsible Filter Panel --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3.5">
            <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3">
                {{-- Wide Search Input --}}
                <div class="relative flex-1">
                    <input type="text" wire:model.live.debounce.500ms="search"
                        placeholder="Cari No. Rekam Medis, Nama Pasien, NIK, atau No. Peserta BPJS..."
                        class="w-full pl-10 pr-9 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all">
                    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <span class="icon-[solar--magnifer-bold-duotone] text-lg"></span>
                    </div>
                    @if ($search !== '')
                        <button type="button" wire:click="clearFilter('search')" title="Hapus pencarian"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-rose-500 transition cursor-pointer">
                            <span class="icon-[solar--close-circle-bold] text-lg"></span>
                        </button>
                    @endif
                </div>

                {{-- Filter Toggle, Per-Page, & Reset --}}
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <button type="button" wire:click="$toggle('showFilters')"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold border transition-all cursor-pointer {{ $showFilters || $activeFilterCount > 0 ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/30' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span class="icon-[solar--filter-bold-duotone] text-base"></span>
                        <span>Filter Lanjutan</span>
                        @if ($activeFilterCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white">
                                {{ $activeFilterCount }}
                            </span>
                        @endif
                    </button>

                    {{-- Per Page Selector --}}
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl">
                        <span class="text-[11px] font-semibold text-slate-400">Baris:</span>
                        <select wire:model.live="limit"
                            class="bg-transparent border-none text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-0 py-1 pr-6 pl-1 cursor-pointer outline-none">
                            @foreach ($limits as $lim)
                                <option value="{{ $lim }}" class="dark:bg-slate-900">{{ $lim }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($activeFilterCount > 0 || $search !== '')
                        <button type="button" wire:click="resetFilters"
                            class="inline-flex items-center gap-1 px-3 py-2.5 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 transition cursor-pointer">
                            <span class="icon-[solar--restart-bold-duotone] text-sm"></span>
                            <span>Reset</span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Active Filter Chips --}}
            @if ($activeFilterCount > 0)
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Filter Aktif:</span>
                    @foreach ($activeFilters as $chip)
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20">
                            <span>{{ $chip['label'] }}</span>
                            <button type="button" wire:click="clearFilter('{{ $chip['field'] }}')" class="hover:text-rose-500 transition cursor-pointer">
                                <span class="icon-[solar--close-circle-bold] text-xs"></span>
                            </button>
                        </span>
                    @endforeach
                </div>
            @endif

            {{-- Collapsible Advanced Filter Grid --}}
            @if ($showFilters)
                <div class="pt-3.5 border-t border-slate-100 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <x-form.select label="Jenis Kelamin" block :items="$genders" wire:model.live="gender" />
                    <x-form.select label="Kategori Umur" block :items="$ageCategories" wire:model.live="ageCategory" />
                    <x-form.select label="Jenis Pasien" block :items="$types" wire:model.live="type" />
                    <x-form.select label="Penjamin / Cara Bayar" block :items="$payTypes" wire:model.live="payType" />

                    @if ($type === 'tni')
                        <x-form.select label="Golongan TNI" block :items="$tniGroups" wire:model.live="tniGroup" />
                        <x-form.select label="Satuan TNI" block :items="$tniUnits" wire:model.live="tniUnit" />
                    @endif
                </div>
            @endif
        </div>

        {{-- 4. Modern Sortable Patient Table --}}
        <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden relative">
            {{-- Subtle Loading Bar --}}
            <div wire:loading.flex wire:target="search, gender, ageCategory, type, payType, tniGroup, tniUnit, limit, sortBy, sortDir, resetFilters, clearFilter, gotoPage, nextPage, previousPage"
                class="absolute inset-x-0 top-0 h-1 bg-emerald-500/20 z-20 overflow-hidden">
                <div class="w-1/3 h-full bg-emerald-500 animate-pulse"></div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[960px]">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3.5 text-center w-12">#</th>
                            <th class="px-4 py-3.5 w-32">
                                <button type="button" wire:click="setSort('no_rkm_medis')" class="inline-flex items-center gap-1 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer">
                                    <span>No. RM</span>
                                    @if ($sortBy === 'no_rkm_medis')
                                        <span class="text-emerald-600">{{ $sortDir === 'asc' ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            </th>
                            <th class="px-4 py-3.5">
                                <button type="button" wire:click="setSort('nm_pasien')" class="inline-flex items-center gap-1 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer">
                                    <span>Identitas Pasien</span>
                                    @if ($sortBy === 'nm_pasien')
                                        <span class="text-emerald-600">{{ $sortDir === 'asc' ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            </th>
                            <th class="px-4 py-3.5">
                                <button type="button" wire:click="setSort('tgl_lahir')" class="inline-flex items-center gap-1 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer">
                                    <span>Gender &amp; Usia</span>
                                    @if ($sortBy === 'tgl_lahir')
                                        <span class="text-emerald-600">{{ $sortDir === 'asc' ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            </th>
                            <th class="px-4 py-3.5">Penjamin &amp; Kedinasan</th>
                            <th class="px-4 py-3.5 text-center w-32">
                                <button type="button" wire:click="setSort('tgl_daftar')" class="inline-flex items-center gap-1 hover:text-emerald-600 dark:hover:text-emerald-400 cursor-pointer">
                                    <span>Tgl Daftar</span>
                                    @if ($sortBy === 'tgl_daftar')
                                        <span class="text-emerald-600">{{ $sortDir === 'asc' ? '▲' : '▼' }}</span>
                                    @endif
                                </button>
                            </th>
                            <th class="px-4 py-3.5 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                        @forelse ($patients as $patient)
                            @php
                                $d = $patient['data'];
                                $isMale = $d['jenis_kelamin'] === 'Laki-laki';
                                $isTni = str_contains(strtoupper($d['jenis_pasien']), 'TNI');
                                $isPolri = str_contains(strtoupper($d['jenis_pasien']), 'POLRI');

                                $displayRm = $maskPrivacy ? $masker::maskText($d['no_rekam_medis'], 'rm') : $d['no_rekam_medis'];
                                $displayName = $maskPrivacy ? $masker::maskText($d['nama'], 'name') : $d['nama'];
                                $displayNik = $maskPrivacy ? $masker::maskText($d['nik'], 'nik') : ($d['nik'] ?: '-');

                                $initials = collect(explode(' ', trim($d['nama'])))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))
                                    ->implode('');
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors group">
                                <td class="px-4 py-3.5 text-center text-slate-400 font-semibold tabular-nums">
                                    {{ $patients->perPage() * ($patients->currentPage() - 1) + $loop->iteration }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono text-xs font-black bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-200 tracking-wide">
                                        {{ $displayRm }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $isMale ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                                            {{ $initials ?: '?' }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-slate-800 dark:text-white text-xs sm:text-sm group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors truncate max-w-[260px]">
                                                {{ $displayName }}
                                            </div>
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[10px] text-slate-400 mt-0.5">
                                                <span class="font-mono">NIK: {{ $displayNik }}</span>
                                                @if (!empty($d['no_telp']) && $d['no_telp'] !== '-')
                                                    <span>&bull; {{ $d['no_telp'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black uppercase {{ $isMale ? 'bg-sky-500/10 text-sky-700 dark:text-sky-400' : 'bg-rose-500/10 text-rose-700 dark:text-rose-400' }}">
                                            {{ $isMale ? 'L' : 'P' }}
                                        </span>
                                        <span class="font-bold text-slate-700 dark:text-slate-200">{{ $d['umur'] }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5 truncate max-w-[200px]">
                                        {{ $d['tempat_lahir'] ?: '-' }}, {{ $d['tanggal_lahir'] }}
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-500/10 text-indigo-700 dark:text-indigo-300">
                                            {{ $d['jenis_bayar'] ?: '-' }}
                                        </span>
                                        @if ($isTni)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 uppercase">
                                                {{ $d['jenis_pasien'] }}
                                            </span>
                                        @elseif ($isPolri)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-500/15 text-amber-700 dark:text-amber-300 uppercase">
                                                {{ $d['jenis_pasien'] }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400">
                                                {{ $d['jenis_pasien'] }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center font-semibold text-slate-600 dark:text-slate-300 tabular-nums whitespace-nowrap">
                                    {{ $patient['tgl_daftar'] }}
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <button type="button"
                                        x-on:click="$dispatch('toggle-show-patient-modal')"
                                        wire:click="$dispatch('setPatient', { patient: '{{ $d['no_rekam_medis'] }}' })"
                                        wire:loading.attr="disabled"
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-[11px] font-bold bg-emerald-500/10 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white transition-all cursor-pointer">
                                        <span class="icon-[solar--eye-bold-duotone] text-sm"></span>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-14 text-center">
                                    <div class="flex flex-col items-center justify-center text-slate-400">
                                        <span class="icon-[solar--user-cross-bold-duotone] text-5xl mb-2 text-slate-300 dark:text-slate-600"></span>
                                        <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Data pasien tidak ditemukan</p>
                                        <p class="text-xs text-slate-400 mt-1">Coba ubah kata kunci pencarian atau reset filter lanjutan.</p>
                                        @if ($activeFilterCount > 0 || $search !== '')
                                            <button type="button" wire:click="resetFilters"
                                                class="mt-3 px-4 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition cursor-pointer">
                                                Reset Semua Filter
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination Footer --}}
            @if ($patients->hasPages() || $filteredTotal > 0)
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan
                        <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($patients->firstItem() ?? 0, 0, ',', '.') }}</strong>
                        &ndash;
                        <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($patients->lastItem() ?? 0, 0, ',', '.') }}</strong>
                        dari
                        <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($filteredTotal, 0, ',', '.') }}</strong>
                        pasien
                    </div>
                    <div>
                        {{ $patients->links(data: ['scrollTo' => false]) }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Detail Pasien (wajib modifier !mt-0) --}}
    <div wire:ignore class="!mt-0">
        <x-modal name="show-patient-modal" size="4xl" modalTitle="Profil & Data Klinis Pasien" class="!mt-0">
            <livewire:patient.show-data />
        </x-modal>
    </div>
</x-content>
