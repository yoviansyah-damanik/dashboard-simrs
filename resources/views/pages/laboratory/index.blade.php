<x-content>
    <x-breadcrumb title="Layanan Laboratorium" :items="[['title' => 'Layanan Penunjang Medis'], ['title' => 'Laboratorium']]" />

    @php
        $totalRecords = $records->total();
        $pageBiaya = $records->getCollection()->sum(fn($r) => (float) ($r['layanan']['biaya'] ?? 0));
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header & Quick Date Presets --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                        <span class="icon-[solar--test-tube-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                                Data Pemeriksaan Laboratorium
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">
                                {{ number_format($totalRecords, 0, ',', '.') }} pemeriksaan
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Daftar tindakan pemeriksaan laboratorium klinis, PA, &amp; mikrobiologi periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" wire:click="setQuickDate('today')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition cursor-pointer">
                        Hari Ini
                    </button>
                    <button type="button" wire:click="setQuickDate('7_days')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition cursor-pointer">
                        7 Hari
                    </button>
                    <button type="button" wire:click="setQuickDate('30_days')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition cursor-pointer">
                        30 Hari
                    </button>
                    <button type="button" wire:click="setQuickDate('this_month')"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 dark:hover:text-emerald-400 transition cursor-pointer">
                        Bulan Ini
                    </button>
                </div>
            </div>
        </div>

        {{-- 2. Smart Search, Date Range & Inline Filters --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3.5">
            <div class="flex flex-col xl:flex-row items-stretch xl:items-center gap-3">
                <div class="relative flex-1">
                    <input type="text" wire:model.live.debounce.500ms="search"
                        placeholder="Cari No. Rekam Medis, Nama Pasien, No. Rawat, atau Jenis Pemeriksaan..."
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
                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs">
                        <span class="icon-[solar--calendar-bold-duotone] text-emerald-600 dark:text-emerald-400 text-base"></span>
                        <input type="date" wire:model.live="startDate" max="{{ date('Y-m-d') }}"
                            class="bg-transparent border-none text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-0 p-0 cursor-pointer" />
                        <span class="text-slate-400 font-bold px-1">&rarr;</span>
                        <input type="date" wire:model.live="endDate" max="{{ date('Y-m-d') }}"
                            class="bg-transparent border-none text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-0 p-0 cursor-pointer" />
                    </div>

                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center gap-1 px-3 py-2.5 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 transition cursor-pointer">
                        <span class="icon-[solar--restart-bold-duotone] text-sm"></span>
                        <span>Reset</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                <x-form.select label="Status Layanan" block :items="$statuses" wire:model.live="status" />
                <x-form.select label="Kategori Lab" block :items="$kategoriList" wire:model.live="kategori" />
                <x-form.select label="Jenis Kelamin" block :items="$genders" wire:model.live="gender" />
                <x-form.select label="Baris Per Halaman" block :items="$limits" wire:model.live="limit" />
            </div>
        </div>

        {{-- 3. Daftar Kartu Pemeriksaan Laboratorium --}}
        @if ($records->count() > 0)
            <div class="space-y-3.5">
                @foreach ($records as $record)
                    <x-laboratory-item :$record />
                @endforeach
            </div>
        @else
            <div class="p-12 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 text-center">
                <span class="icon-[solar--test-tube-bold-duotone] text-5xl text-slate-300 dark:text-slate-600 mb-2"></span>
                <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Tidak ada data pemeriksaan laboratorium</p>
                <p class="text-xs text-slate-400 mt-1">Coba perluas rentang tanggal atau ubah filter kategori laboratorium.</p>
            </div>
        @endif

        {{-- 4. Pagination Footer --}}
        @if ($records->hasPages() || $totalRecords > 0)
            <div class="px-5 py-3.5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($records->firstItem() ?? 0, 0, ',', '.') }}</strong>
                    &ndash; <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($records->lastItem() ?? 0, 0, ',', '.') }}</strong>
                    dari <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($totalRecords, 0, ',', '.') }}</strong> pemeriksaan
                    &bull; Total halaman ini: <strong class="text-emerald-600 dark:text-emerald-400 tabular-nums">Rp {{ number_format($pageBiaya, 0, ',', '.') }}</strong>
                </div>
                <div>
                    {{ $records->links(data: ['scrollTo' => false]) }}
                </div>
            </div>
        @endif
    </div>
</x-content>
