<x-content x-data="{ menuVisible: $wire.entangle('mode').live }">
    <x-breadcrumb title="Rekap Pendaftaran" :items="[['title' => 'Pendaftaran', 'url' => '/pendaftaran'], ['title' => 'Rekap Pendaftaran']]" />

    @php
        $periodCards = [
            ['key' => 'hari_ini', 'title' => 'Pasien Hari Ini', 'value' => $todaysRecap, 'icon' => 'icon-[solar--calendar-mark-bold-duotone]', 'accent' => 'emerald'],
            ['key' => 'bulan_ini', 'title' => 'Pasien Bulan Ini', 'value' => $recapOfTheMonth, 'icon' => 'icon-[solar--calendar-bold-duotone]', 'accent' => 'sky'],
            ['key' => 'tahun_ini', 'title' => 'Pasien Tahun Ini', 'value' => $recapOfTheYear, 'icon' => 'icon-[solar--chart-square-bold-duotone]', 'accent' => 'indigo'],
            ['key' => 'keseluruhan', 'title' => 'Keseluruhan', 'value' => $overallRecap, 'icon' => 'icon-[solar--users-group-two-rounded-bold-duotone]', 'accent' => 'violet'],
        ];

        $figureSections = [
            ['title' => 'Status Poli', 'items' => $statuses],
            ['title' => 'Status Lanjut', 'items' => $advanceStatusGroup],
            ['title' => 'Jenis Kelamin', 'items' => $genders],
            ['title' => 'Status Mobile JKN', 'items' => $mobileJknGroup],
            ['title' => 'Kelompok Umur', 'items' => $ageGroup],
            ['title' => 'Jenis Pasien', 'items' => $typeGroup],
            ['title' => 'Status Pelayanan', 'items' => $serviceStatuses],
            ['title' => 'Jenis Bayar / Penjamin', 'items' => $payTypes],
            ['title' => 'Golongan TNI', 'items' => $tniGroup],
            ['title' => 'Satuan TNI', 'items' => $tniUnit],
            ['title' => 'Golongan POLRI', 'items' => $polriGroup],
            ['title' => 'Satuan POLRI', 'items' => $polriUnit],
            ['title' => 'Rekap Per Poliklinik', 'items' => $polyclinics],
            ['title' => 'Rekap Per Dokter DPJP', 'items' => $doctors],
        ];
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header & Mode Switcher --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                        <span class="icon-[solar--chart-2-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                            Rekapitulasi Kunjungan &amp; Pendaftaran
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Pilih kartu periode di bawah untuk memfilter seluruh metrik kunjungan, poliklinik, DPJP, dan kedinasan
                        </p>
                    </div>
                </div>

                {{-- Pill Switcher (Dalam Angka / Grafik) --}}
                <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-800/80 rounded-xl shrink-0">
                    @foreach ($modeGroup as $item)
                        <button type="button"
                            x-on:click="menuVisible = '{{ $item }}'; $wire.mode = '{{ $item }}';"
                            :class="menuVisible == '{{ $item }}' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm font-black' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white font-semibold'"
                            class="flex items-center gap-1.5 px-4 py-2 rounded-lg text-xs transition-all cursor-pointer whitespace-nowrap">
                            <span class="{{ $item === 'grafik' ? 'icon-[solar--chart-bold-duotone]' : 'icon-[solar--document-text-bold-duotone]' }} text-base"></span>
                            <span>{{ Str::headline($item) }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 2. Interactive Period Selector Grid (5 Cards) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5">
            @foreach ($periodCards as $pc)
                @php $active = $filter === $pc['key']; @endphp
                <button type="button" wire:click="setStatus('{{ $pc['key'] }}')"
                    class="text-left p-4 rounded-2xl border transition-all cursor-pointer {{ $active ? 'bg-emerald-600 text-white border-emerald-500 shadow-lg shadow-emerald-600/20 ring-2 ring-emerald-500/30' : 'bg-white dark:bg-slate-900/80 border-slate-200 dark:border-slate-800 hover:border-emerald-500/40 shadow-sm' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider {{ $active ? 'text-emerald-100' : 'text-slate-400' }}">
                            {{ $pc['title'] }}
                        </span>
                        <span class="{{ $pc['icon'] }} text-xl {{ $active ? 'text-white' : 'text-emerald-600 dark:text-emerald-400' }}"></span>
                    </div>
                    <div class="mt-2 text-2xl font-black tabular-nums {{ $active ? 'text-white' : 'text-slate-800 dark:text-white' }}">
                        {{ GeneralHelper::numberFormat($pc['value']) }}
                    </div>
                    <div class="mt-1 text-[10px] font-semibold {{ $active ? 'text-emerald-100' : 'text-slate-400' }}">
                        {{ $active ? 'Periode Aktif' : 'Klik untuk memilih' }}
                    </div>
                </button>
            @endforeach

            {{-- Card 5: Rentang Kustom --}}
            @php $customActive = $filter === 'custom'; @endphp
            <div class="p-4 rounded-2xl border transition-all sm:col-span-2 lg:col-span-1 {{ $customActive ? 'bg-emerald-500/10 border-emerald-500 ring-2 ring-emerald-500/20' : 'bg-white dark:bg-slate-900/80 border-slate-200 dark:border-slate-800 shadow-sm' }}">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rentang Kustom</span>
                    <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 tabular-nums">{{ GeneralHelper::numberFormat($customRecap) }}</span>
                </div>
                <div class="flex flex-col gap-1.5 mt-2">
                    <div class="flex items-center gap-1">
                        <input type="date" wire:model.defer="startDate" max="{{ now()->format('Y-m-d') }}"
                            class="w-full px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 outline-none focus:border-emerald-500" />
                        <input type="date" wire:model.defer="endDate" max="{{ now()->format('Y-m-d') }}"
                            class="w-full px-2 py-1 rounded-lg bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] font-semibold text-slate-700 dark:text-slate-200 outline-none focus:border-emerald-500" />
                    </div>
                    <button type="button" wire:click="setStatus('custom')" wire:loading.attr="disabled"
                        class="w-full py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition cursor-pointer">
                        Terapkan Tanggal
                    </button>
                </div>
            </div>
        </div>

        {{-- 3. TAMPILAN DALAM ANGKA --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5" x-show="menuVisible == 'dalam_angka'" x-transition>
            @foreach ($figureSections as $sec)
                @php
                    $items = collect($sec['items'] ?? []);
                    $secTotal = $items->sum(fn($i) => (int) ($i['value'] ?? 0));
                @endphp
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100 dark:border-slate-800">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white">{{ $sec['title'] }}</h4>
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-500 dark:text-slate-400 tabular-nums">
                            Total: {{ GeneralHelper::numberFormat($secTotal) }}
                        </span>
                    </div>

                    <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                        @forelse ($items as $row)
                            @php
                                $val = (int) ($row['value'] ?? 0);
                                $pct = $secTotal > 0 ? round(($val / $secTotal) * 100, 1) : 0;
                            @endphp
                            <div>
                                <div class="flex items-center justify-between text-xs mb-1">
                                    <span class="font-semibold text-slate-700 dark:text-slate-200 truncate pr-2">{{ $row['title'] }}</span>
                                    <span class="font-bold text-slate-800 dark:text-white shrink-0 tabular-nums">
                                        {{ GeneralHelper::numberFormat($val) }}
                                        <span class="text-[10px] font-normal text-slate-400">({{ $pct }}%)</span>
                                    </span>
                                </div>
                                <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 italic text-center py-4">Tidak ada data pada periode terpilih.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>

        {{-- 4. TAMPILAN GRAFIK --}}
        <div class="space-y-5" x-show="menuVisible == 'grafik'" x-cloak x-transition>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Status Poli</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredPatientStatus" label="Status Poli" :data="$statuses" key="registeredPatientStatus" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Kelompok Umur</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredPatientAgeGroup" label="Kelompok Umur" :data="$ageGroup" key="registeredPatientAgeGroup" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Jenis Kelamin</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredPatientGenders" label="Jenis Kelamin" :data="$genders" key="registeredPatientGenders" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Status Lanjut</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredPatientAdvanceStatus" label="Status Lanjut" :data="$advanceStatusGroup" key="registeredPatientAdvanceStatus" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Jenis Pasien</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredPatientTypes" label="Jenis Pasien" :data="$typeGroup" key="registeredPatientTypes" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Status Mobile JKN</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredMobileJknGroup" label="Status Mobile JKN" :data="$mobileJknGroup" key="registeredMobileJknGroup" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-4">
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Golongan TNI</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredTniGroup" label="Golongan" :data="$tniGroup" key="registeredTniGroup" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm lg:col-span-3">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Satuan TNI</h4>
                    <livewire:registered-patient.chart chartType="bar" chartId="registeredTniUnit" label="Satuan" :data="$tniUnit" key="registeredTniUnit" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-4">
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Golongan POLRI</h4>
                    <livewire:registered-patient.chart chartType="pie" chartId="registeredPolriGroup" label="Golongan" :data="$polriGroup" key="registeredPolriGroup" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm lg:col-span-3">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Satuan POLRI</h4>
                    <livewire:registered-patient.chart chartType="bar" chartId="registeredPolriUnit" label="Satuan" :data="$polriUnit" key="registeredPolriUnit" />
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Poliklinik</h4>
                    <livewire:registered-patient.chart chartId="registeredPatientPolyclinics" label="Poliklinik" :data="$polyclinics" key="registeredPatientPolyclinics" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Dokter DPJP</h4>
                    <livewire:registered-patient.chart chartId="registeredPatientDoctors" label="DPJP" :data="$doctors" key="registeredPatientDoctors" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Status Pelayanan</h4>
                    <livewire:registered-patient.chart chartId="registeredPatientServiceStatus" label="Status Pelayanan" :data="$serviceStatuses" key="registeredPatientServiceStatus" />
                </div>
                <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Jenis Bayar / Penjamin</h4>
                    <livewire:registered-patient.chart chartType="bar" chartId="registeredPatientPayTypes" label="Jenis Bayar" :data="$payTypes" key="registeredPatientPayTypes" />
                </div>
            </div>
        </div>
    </div>
</x-content>
