<x-content>
    <x-breadcrumb title="Data Rawat Jalan" :items="[['title' => 'Rawat Jalan']]" />

    <x-export-loading wire:target="exportCsv, exportPdf" />

    @php
        $totalResults = $patients->total();
        $activeCount = $this->activeFilterCount;
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header, Quick Presets & Export Actions --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                        <span class="icon-[solar--stethoscope-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                                Data Pasien Rawat Jalan (Poliklinik)
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">
                                {{ number_format($totalResults, 0, ',', '.') }} kunjungan
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Pelayanan poliklinik rawat jalan (non-IGD) periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-1 mr-1">
                        <button type="button" wire:click="setQuickDate('today')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 transition cursor-pointer">Hari Ini</button>
                        <button type="button" wire:click="setQuickDate('7_days')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 transition cursor-pointer">7 Hari</button>
                        <button type="button" wire:click="setQuickDate('this_month')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 transition cursor-pointer">Bulan Ini</button>
                    </div>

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

        {{-- 2. Smart Search, Date Range & Collapsible Filter Panel --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3.5">
            <div class="flex flex-col xl:flex-row items-stretch xl:items-center gap-3">
                <div class="relative flex-1">
                    <input type="text" wire:model.live.debounce.500ms="search"
                        placeholder="Cari No. Rawat, No. Rekam Medis, Nama Pasien, atau NIK..."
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

                    <button type="button" wire:click="$toggle('showFilters')"
                        class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl text-xs font-bold border transition-all cursor-pointer {{ $showFilters || $activeCount > 0 ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border-emerald-500/30' : 'bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        <span class="icon-[solar--filter-bold-duotone] text-base"></span>
                        <span>Filter Lanjutan</span>
                        @if ($activeCount > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white">
                                {{ $activeCount }}
                            </span>
                        @endif
                    </button>

                    <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl">
                        <span class="text-[11px] font-semibold text-slate-400">Baris:</span>
                        <select wire:model.live="limit"
                            class="bg-transparent border-none text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-0 py-1 pr-6 pl-1 cursor-pointer outline-none">
                            @foreach ($limits as $lim)
                                <option value="{{ $lim }}" class="dark:bg-slate-900">{{ $lim }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($activeCount > 0 || $search !== '')
                        <button type="button" wire:click="resetFilters"
                            class="inline-flex items-center gap-1 px-3 py-2.5 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 transition cursor-pointer">
                            <span class="icon-[solar--restart-bold-duotone] text-sm"></span>
                            <span>Reset</span>
                        </button>
                    @endif
                </div>
            </div>

            @if ($showFilters)
                <div class="pt-3.5 border-t border-slate-100 dark:border-slate-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <x-form.select label="Poliklinik" block :items="$polyclinics" wire:model.live="polyclinic" />
                    <x-form.select label="Dokter DPJP" block :items="$doctors" wire:model.live="doctor" />
                    <x-form.select label="Status Pelayanan" block :items="$statusGroup" wire:model.live="status" />
                    <x-form.select label="Penjamin / Jenis Bayar" block :items="$payTypes" wire:model.live="payType" />
                    <x-form.select label="Jenis Kelamin" block :items="$genders" wire:model.live="gender" />
                    <x-form.select label="Kategori Umur" block :items="$ageCategories" wire:model.live="ageCategory" />
                    <x-form.select label="Jenis Pasien" block :items="$types" wire:model.live="type" />
                    <x-form.select label="Pasien Dinas TNI" block :items="$tniGroups" wire:model.live="tniGroup" />
                </div>
            @endif

            {{-- Legend Warna Status Pelayanan --}}
            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex flex-wrap items-center gap-2 text-[11px]">
                <span class="font-bold text-slate-400 uppercase tracking-wider mr-1">Status Periksa:</span>
                @foreach (\App\Helpers\StatusHelper::getBorderLegends() as $legend)
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-slate-50 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 text-slate-600 dark:text-slate-300 font-semibold">
                        <span class="w-1.5 h-3 rounded-full {{ $legend['color'] }}"></span>
                        <span>{{ $legend['label'] }}</span>
                    </span>
                @endforeach
            </div>
        </div>

        {{-- 3. Daftar Kartu Kunjungan Rawat Jalan --}}
        @if ($patients->count() > 0)
            <div class="space-y-3.5">
                @foreach ($patients as $patient)
                    <x-outpatient-item :$patient />
                @endforeach
            </div>
        @else
            <div class="p-12 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 text-center">
                <span class="icon-[solar--stethoscope-bold-duotone] text-5xl text-slate-300 dark:text-slate-600 mb-2"></span>
                <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Tidak ada data kunjungan rawat jalan</p>
                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan rentang tanggal atau filter poliklinik.</p>
            </div>
        @endif

        {{-- 4. Pagination Footer --}}
        @if ($patients->hasPages() || $totalResults > 0)
            <div class="px-5 py-3.5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-500 dark:text-slate-400">
                    Menampilkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($patients->firstItem() ?? 0, 0, ',', '.') }}</strong>
                    &ndash; <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($patients->lastItem() ?? 0, 0, ',', '.') }}</strong>
                    dari <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($totalResults, 0, ',', '.') }}</strong> kunjungan
                </div>
                <div>
                    {{ $patients->links(data: ['scrollTo' => false]) }}
                </div>
            </div>
        @endif
    </div>
</x-content>
