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

        {{-- 4. TAMPILAN GRAFIK (Redesigned Modern Sectioned Layout) --}}
        <div class="space-y-6" x-show="menuVisible == 'grafik'" x-cloak x-transition>
            {{-- Grup A: Ringkasan Layanan & Demografi (6 Doughnut Cards) --}}
            <div class="space-y-3">
                <div class="flex items-center gap-2 px-1">
                    <span class="icon-[solar--pie-chart-2-bold-duotone] text-emerald-600 dark:text-emerald-400 text-lg"></span>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Ringkasan Layanan &amp; Demografi</h3>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Status Poli</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Baru vs Lama</span>
                        </div>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredPatientStatus" label="Status Poli" :data="$statuses" heightClass="h-56" key="registeredPatientStatus" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Status Lanjut</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Ralan vs Ranap</span>
                        </div>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredPatientAdvanceStatus" label="Status Lanjut" :data="$advanceStatusGroup" heightClass="h-56" key="registeredPatientAdvanceStatus" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Jenis Kelamin</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Demografi</span>
                        </div>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredPatientGenders" label="Jenis Kelamin" :data="$genders" heightClass="h-56" key="registeredPatientGenders" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Kelompok Umur</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Kemenkes</span>
                        </div>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredPatientAgeGroup" label="Kelompok Umur" :data="$ageGroup" heightClass="h-56" key="registeredPatientAgeGroup" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Jenis Pasien</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Umum / Dinas</span>
                        </div>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredPatientTypes" label="Jenis Pasien" :data="$typeGroup" heightClass="h-56" key="registeredPatientTypes" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Status Mobile JKN</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Antrean Online</span>
                        </div>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredMobileJknGroup" label="Status Mobile JKN" :data="$mobileJknGroup" heightClass="h-56" key="registeredMobileJknGroup" />
                    </div>
                </div>
            </div>

            {{-- Grup B: Unit Poliklinik, Dokter DPJP, Status Pelayanan & Penjamin --}}
            <div class="space-y-3">
                <div class="flex items-center gap-2 px-1">
                    <span class="icon-[solar--hospital-bold-duotone] text-sky-600 dark:text-sky-400 text-lg"></span>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Distribusi Unit, Dokter DPJP, &amp; Penjamin</h3>
                </div>
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Top Poliklinik / Unit</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Top 12</span>
                        </div>
                        <livewire:registered-patient.chart chartType="bar" barType="y" chartId="registeredPatientPolyclinics" label="Poliklinik" :data="$polyclinics" heightClass="h-72" key="registeredPatientPolyclinics" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Top Dokter DPJP</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Top 12</span>
                        </div>
                        <livewire:registered-patient.chart chartType="bar" barType="y" chartId="registeredPatientDoctors" label="DPJP" :data="$doctors" heightClass="h-72" key="registeredPatientDoctors" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Status Pelayanan</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Alur Periksa</span>
                        </div>
                        <livewire:registered-patient.chart chartType="bar" barType="x" chartId="registeredPatientServiceStatus" label="Status Pelayanan" :data="$serviceStatuses" heightClass="h-64" key="registeredPatientServiceStatus" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">Jenis Bayar / Penjamin</h4>
                            <span class="text-[10px] font-bold uppercase text-slate-400">Cara Bayar</span>
                        </div>
                        <livewire:registered-patient.chart chartType="bar" barType="y" chartId="registeredPatientPayTypes" label="Jenis Bayar" :data="$payTypes" heightClass="h-64" key="registeredPatientPayTypes" />
                    </div>
                </div>
            </div>

            {{-- Grup C: Kedinasan TNI & POLRI --}}
            <div class="space-y-3">
                <div class="flex items-center gap-2 px-1">
                    <span class="icon-[solar--shield-user-bold-duotone] text-amber-600 dark:text-amber-400 text-lg"></span>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-500 dark:text-slate-400">Analisis Kedinasan TNI &amp; POLRI</h3>
                </div>
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm lg:col-span-4">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Golongan TNI</h4>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredTniGroup" label="Golongan TNI" :data="$tniGroup" heightClass="h-64" key="registeredTniGroup" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm lg:col-span-8">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Top Satuan TNI</h4>
                        <livewire:registered-patient.chart chartType="bar" barType="y" chartId="registeredTniUnit" label="Satuan TNI" :data="$tniUnit" heightClass="h-64" key="registeredTniUnit" />
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm lg:col-span-4">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Golongan POLRI</h4>
                        <livewire:registered-patient.chart chartType="doughnut" chartId="registeredPolriGroup" label="Golongan POLRI" :data="$polriGroup" heightClass="h-64" key="registeredPolriGroup" />
                    </div>
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm lg:col-span-8">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-3">Top Satuan POLRI</h4>
                        <livewire:registered-patient.chart chartType="bar" barType="y" chartId="registeredPolriUnit" label="Satuan POLRI" :data="$polriUnit" heightClass="h-64" key="registeredPolriUnit" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    @script
        <script>
            Alpine.data('registeredPatientChart', (chartId, chartType, barType, initialLabels, initialDatasets) => {
                let instance = null;
                let cleanupListener = null;

                const safeDestroy = () => {
                    if (instance) {
                        try {
                            instance.stop();
                            instance.destroy();
                        } catch (e) {}
                        instance = null;
                    }
                };

                const renderChart = (canvas, labels, datasets) => {
                    if (!canvas || !canvas.isConnected) return;
                    safeDestroy();
                    const existing = Chart.getChart(canvas);
                    if (existing) {
                        try {
                            existing.stop();
                            existing.destroy();
                        } catch (e) {}
                    }

                    const isDark = document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
                    const textColor = isDark ? '#94a3b8' : '#64748b';
                    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';
                    const isDoughnut = chartType === 'doughnut' || chartType === 'pie';

                    try {
                        instance = new Chart(canvas, {
                            type: chartType,
                            data: {
                                labels: [...(labels || [])],
                                datasets: (datasets || []).map(d => ({ ...d }))
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: false,
                                indexAxis: isDoughnut ? 'x' : barType,
                                cutout: isDoughnut ? '60%' : undefined,
                                plugins: {
                                    legend: {
                                        display: isDoughnut,
                                        position: 'right',
                                        labels: {
                                            color: textColor,
                                            usePointStyle: true,
                                            boxWidth: 8,
                                            padding: 10,
                                            font: { size: 10, weight: '600' }
                                        }
                                    }
                                },
                                scales: isDoughnut ? {} : {
                                    x: {
                                        beginAtZero: true,
                                        grid: { display: barType === 'y', color: gridColor },
                                        ticks: { color: textColor, font: { size: 10 }, precision: 0 }
                                    },
                                    y: {
                                        beginAtZero: true,
                                        grid: { display: barType !== 'y', color: gridColor },
                                        ticks: { color: textColor, font: { size: 10 }, precision: 0 }
                                    }
                                }
                            }
                        });
                    } catch (e) {
                        console.error(`RegisteredPatientChart error [${chartId}]:`, e);
                    }
                };

                return {
                    init() {
                        this.$nextTick(() => {
                            renderChart(this.$refs.canvas, initialLabels, initialDatasets);
                        });

                        cleanupListener = Livewire.on(`refreshChartData-${chartId}`, (eventData) => {
                            const payload = Array.isArray(eventData) ? eventData[0] : eventData;
                            if (!payload) return;
                            this.$nextTick(() => {
                                renderChart(this.$refs.canvas, payload.labels || [], payload.datasets || []);
                            });
                        });
                    },
                    destroy() {
                        if (typeof cleanupListener === 'function') {
                            try { cleanupListener(); } catch (e) {}
                            cleanupListener = null;
                        }
                        safeDestroy();
                    }
                };
            });
        </script>
    @endscript
</x-content>
