<x-content>
    <x-breadcrumb title="Matriks Indikator Tahunan" :items="[['title' => 'Matriks Indikator Tahunan']]" />

    <x-sirs.report-header title="Matriks Indikator Tahunan"
        :subtitle="'BOR, ALOS, BTO, TOI, NDR, GDR per bulan tahun ' . $tahun"
        :profil="$profil"
        bulan=""
        :tahun="$tahun" />

    {{-- Filter Evaluasi Tahunan --}}
    <div class="flex flex-wrap items-center justify-between gap-3 p-3 sm:p-4 mb-6 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm no-print">
        <div class="flex flex-wrap items-center gap-3">
            {{-- Filter Tahun Saja --}}
            <div class="flex items-center gap-2.5">
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider flex items-center gap-1.5 select-none pl-1">
                    <span class="icon-[solar--calendar-bold-duotone] text-emerald-600 dark:text-emerald-400 text-base"></span>
                    <span>Tahun Evaluasi:</span>
                </span>
                <div class="relative">
                    <select wire:model.live="tahun"
                        class="appearance-none pl-9 pr-8 py-2 bg-white dark:bg-boxdark border border-stroke dark:border-strokedark rounded-xl text-xs font-bold text-gray-800 dark:text-white focus:border-emerald-500 outline-none shadow-sm cursor-pointer hover:border-gray-400 dark:hover:border-strokedark transition">
                        @for ($y = now()->year; $y >= now()->year - 5; $y--)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                    <div class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-emerald-600 dark:text-emerald-400">
                        <span class="icon-[solar--history-bold-duotone] text-sm"></span>
                    </div>
                    <div class="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
                        <span class="icon-[solar--alt-arrow-down-bold-duotone] text-xs"></span>
                    </div>
                </div>
            </div>

            <div wire:loading.flex class="flex items-center gap-2 text-xs font-bold text-emerald-600">
                <span class="icon-[solar--refresh-bold-duotone] animate-spin text-base"></span>
                <span>Memuat data...</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <x-button color="default" icon="i-ph-file-pdf" wire:click="exportPdf" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="exportPdf">Cetak PDF Data</span>
                <span wire:loading wire:target="exportPdf" class="flex items-center gap-1.5">
                    <span class="icon-[solar--restart-linear] animate-spin text-sm"></span>
                    <span>Menyiapkan PDF...</span>
                </span>
            </x-button>
        </div>
    </div>

    @php
        $indicators = [
            'bor' => ['label' => 'BOR', 'suffix' => '%', 'decimals' => 1, 'withRange' => true],
            'alos' => ['label' => 'ALOS (Hari)', 'suffix' => '', 'decimals' => 1, 'withRange' => false],
            'bto' => ['label' => 'BTO (Kali)', 'suffix' => '', 'decimals' => 1, 'withRange' => true],
            'toi' => ['label' => 'TOI (Hari)', 'suffix' => '', 'decimals' => 1, 'withRange' => false],
            'ndr' => ['label' => 'NDR (‰)', 'suffix' => '', 'decimals' => 1, 'withRange' => true],
            'gdr' => ['label' => 'GDR (‰)', 'suffix' => '', 'decimals' => 1, 'withRange' => true],
        ];

        $tabThemes = [
            'bor' => [
                'active' => 'bg-emerald-600 text-white shadow-sm ring-2 ring-emerald-500/30',
                'dot' => '#10B981',
            ],
            'alos' => [
                'active' => 'bg-blue-600 text-white shadow-sm ring-2 ring-blue-500/30',
                'dot' => '#3B82F6',
            ],
            'bto' => [
                'active' => 'bg-amber-600 text-white shadow-sm ring-2 ring-amber-500/30',
                'dot' => '#F59E0B',
            ],
            'toi' => [
                'active' => 'bg-purple-600 text-white shadow-sm ring-2 ring-purple-500/30',
                'dot' => '#8B5CF6',
            ],
            'ndr' => [
                'active' => 'bg-pink-600 text-white shadow-sm ring-2 ring-pink-500/30',
                'dot' => '#EC4899',
            ],
            'gdr' => [
                'active' => 'bg-rose-600 text-white shadow-sm ring-2 ring-rose-500/30',
                'dot' => '#EF4444',
            ],
        ];
    @endphp

    {{-- Interactive Chart Section --}}
    <div x-data="indicatorMatrixView(@js($chartData), @js($barberJohnsonData))" wire:key="indicator-matrix-view-{{ $tahun }}-{{ $standard }}"
        class="p-5 mb-6 bg-white border shadow-sm sm:p-6 dark:bg-boxdark rounded-3xl border-stroke dark:border-strokedark">

        {{-- Top View Mode Switcher: Tren Waktu vs Diagram Barber-Johnson --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pb-5 mb-5 border-b border-stroke/70 dark:border-strokedark/70">
            <div class="inline-flex items-center p-1 bg-gray-100 rounded-2xl dark:bg-meta-4/60 border border-stroke/50 dark:border-strokedark/50 shrink-0">
                <button type="button" @click="setViewMode('timeseries')"
                    :class="viewMode === 'timeseries' ? 'bg-white dark:bg-boxdark text-emerald-600 dark:text-emerald-400 shadow-sm font-black ring-1 ring-emerald-500/20' : 'text-gray-500 hover:text-gray-800 dark:hover:text-white font-medium'"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs transition-all duration-200 cursor-pointer">
                    <span class="icon-[solar--graph-new-bold-duotone] text-base"></span>
                    <span>1. Tren Waktu Bulanan</span>
                </button>
                <button type="button" @click="setViewMode('barber_johnson')"
                    :class="viewMode === 'barber_johnson' ? 'bg-white dark:bg-boxdark text-emerald-600 dark:text-emerald-400 shadow-sm font-black ring-1 ring-emerald-500/20' : 'text-gray-500 hover:text-gray-800 dark:hover:text-white font-medium'"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs transition-all duration-200 cursor-pointer">
                    <span class="icon-[solar--pie-chart-2-bold-duotone] text-base"></span>
                    <span>2. Diagram Barber-Johnson</span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">Efisiensi TT</span>
                </button>
            </div>

            <div class="text-xs text-gray-400 font-medium flex items-center gap-1.5">
                <span class="icon-[solar--info-circle-bold-duotone] text-sm text-emerald-600 dark:text-emerald-400"></span>
                <span x-show="viewMode === 'timeseries'">Visualisasi tren bulanan deret waktu indikator rawat inap.</span>
                <span x-show="viewMode === 'barber_johnson'">Pemetaan efisiensi 4 parameter (BOR, ALOS, TOI, BTO) dalam koordinat Cartesius.</span>
            </div>
        </div>

        {{-- MODE 1: Tren Waktu Bulanan --}}
        <div x-show="viewMode === 'timeseries'">
            {{-- Header & Chart Controls --}}
            <div class="flex flex-col gap-4 pb-5 border-b sm:flex-row sm:items-center sm:justify-between border-stroke/70 dark:border-strokedark/70">
                <div>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-11 h-11 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <span class="icon-[solar--chart-square-bold-duotone] text-2xl"></span>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-800 sm:text-lg dark:text-white">
                                Grafik Tren Indikator Pelayanan (Tahun {{ $tahun }})
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Tren bulanan indikator efisiensi rawat inap tahun {{ $tahun }} dan perbandingan terhadap <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $standard === 'barber_johnson' ? 'Standar Barber-Johnson' : 'Standar Depkes RI' }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    {{-- Standard Selector (Depkes RI vs Barber-Johnson) --}}
                    <div class="inline-flex items-center gap-1 p-1 bg-gray-100 rounded-xl dark:bg-meta-4/60 shrink-0 border border-stroke/50 dark:border-strokedark/50">
                        <span class="pl-2 pr-1 text-[11px] font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider flex items-center gap-1.5 shrink-0 select-none">
                            <span class="icon-[solar--scale-bold-duotone] text-sm text-primary-500"></span>
                            <span>Standar:</span>
                        </span>
                        <button type="button"
                            wire:click="setStandard('depkes')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all duration-200 cursor-pointer {{ $standard === 'depkes' ? 'bg-emerald-600 text-white shadow-sm font-bold ring-1 ring-emerald-500/20' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-meta-4 font-medium' }}">
                            <span class="w-2 h-2 rounded-full transition-all duration-200 shrink-0 {{ $standard === 'depkes' ? 'bg-white ring-2 ring-white/40' : 'bg-gray-400' }}"></span>
                            <span>1. Depkes RI</span>
                            @if ($standard === 'depkes')
                                <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded font-semibold text-white ml-0.5">Aktif</span>
                            @endif
                        </button>
                        <button type="button"
                            wire:click="setStandard('barber_johnson')"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all duration-200 cursor-pointer {{ $standard === 'barber_johnson' ? 'bg-blue-600 text-white shadow-sm font-bold ring-1 ring-blue-500/20' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-200/60 dark:hover:bg-meta-4 font-medium' }}">
                            <span class="w-2 h-2 rounded-full transition-all duration-200 shrink-0 {{ $standard === 'barber_johnson' ? 'bg-white ring-2 ring-white/40' : 'bg-gray-400' }}"></span>
                            <span>2. Barber-Johnson</span>
                            @if ($standard === 'barber_johnson')
                                <span class="text-[10px] bg-white/20 px-1.5 py-0.5 rounded font-semibold text-white ml-0.5">Aktif</span>
                            @endif
                        </button>
                    </div>

                    {{-- Chart View Switcher (Line vs Bar) --}}
                    <div class="inline-flex items-center p-1 bg-gray-100 rounded-xl dark:bg-meta-4/60 shrink-0 border border-stroke/50 dark:border-strokedark/50">
                        <button type="button" @click="setChartType('line')"
                            :class="chartType === 'line' ? 'bg-white dark:bg-boxdark text-gray-800 dark:text-white shadow-sm font-bold' : 'text-gray-500 hover:text-gray-800 dark:hover:text-white font-medium'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all duration-200">
                            <span class="icon-[solar--graph-new-bold-duotone] text-sm text-emerald-600 dark:text-emerald-400"></span>
                            <span>Garis</span>
                        </button>
                        <button type="button" @click="setChartType('bar')"
                            :class="chartType === 'bar' ? 'bg-white dark:bg-boxdark text-gray-800 dark:text-white shadow-sm font-bold' : 'text-gray-500 hover:text-gray-800 dark:hover:text-white font-medium'"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs transition-all duration-200">
                            <span class="icon-[solar--chart-2-bold-duotone] text-sm text-emerald-600 dark:text-emerald-400"></span>
                            <span>Batang</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Indicator Tabs Selector --}}
            <div class="pt-4 pb-2">
                <div class="flex items-center gap-2 pb-2 overflow-x-auto scrollbar-none">
                    @foreach ($chartData['indicators'] as $key => $ind)
                        @php
                            $activeClass = $tabThemes[$key]['active'] ?? 'bg-primary-500 text-white shadow-sm';
                            $dotColor = $ind['color'];
                        @endphp
                        <button type="button" @click="setIndicator('{{ $key }}')"
                            :class="activeIndicator === '{{ $key }}'
                                ? '{{ $activeClass }}'
                                : 'bg-gray-100 dark:bg-meta-4/60 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-meta-4 border border-stroke/50 dark:border-strokedark/50'"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all duration-200 shrink-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                :class="activeIndicator === '{{ $key }}' ? 'bg-white' : ''"
                                :style="activeIndicator === '{{ $key }}' ? '' : 'background-color: {{ $dotColor }}'"></span>
                            <span>{{ $ind['shortName'] }}</span>
                            <span class="text-[10px] font-normal"
                                :class="activeIndicator === '{{ $key }}' ? 'text-white/80' : 'text-gray-400 dark:text-gray-400'"
                                x-text="'(' + ((chartData.indicators['{{ $key }}'] && chartData.indicators['{{ $key }}'].standards && chartData.indicators['{{ $key }}'].standards[activeStandard]) ? chartData.indicators['{{ $key }}'].standards[activeStandard].targetLabel : '{{ $ind['targetLabel'] }}') + ')'">
                            </span>
                        </button>
                    @endforeach
                    <button type="button" @click="setIndicator('all')"
                        :class="activeIndicator === 'all'
                            ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 shadow-sm ring-2 ring-gray-500/30'
                            : 'bg-gray-100 dark:bg-meta-4/60 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-meta-4 border border-stroke/50 dark:border-strokedark/50'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition-all duration-200 shrink-0">
                        <span class="icon-[solar--layers-bold-duotone] text-sm"></span>
                        <span>Semua Indikator</span>
                    </button>
                </div>
            </div>

            {{-- Active Indicator Stat Badges --}}
            <template x-if="activeIndicator !== 'all'">
                <div class="grid grid-cols-2 gap-3 my-4 sm:grid-cols-4">
                    {{-- Angka Tahunan --}}
                    <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Capaian Tahunan</p>
                        <p class="mt-1 text-xl font-black text-gray-800 sm:text-2xl dark:text-white"
                            x-text="currentIndicator.yearly + currentIndicator.unit"></p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5" x-text="currentIndicator.description"></p>
                    </div>

                    {{-- Rata-rata Bulanan --}}
                    <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Rata-rata Bulanan</p>
                        <p class="mt-1 text-xl font-black text-emerald-600 dark:text-emerald-400 sm:text-2xl"
                            x-text="currentIndicator.avg + currentIndicator.unit"></p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">12 Bulan Periode {{ $tahun }}</p>
                    </div>

                    {{-- Puncak & Titik Terendah --}}
                    <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Fluktuasi (Max / Min)</p>
                        <div class="mt-1 flex items-center justify-between text-xs font-bold text-gray-800 dark:text-white">
                            <span class="text-emerald-600 dark:text-emerald-400 font-black">▲ <span x-text="currentIndicator.max.value"></span></span>
                            <span class="text-[11px] text-gray-400 uppercase font-medium" x-text="'(' + currentIndicator.max.month + ')'"></span>
                        </div>
                        <div class="mt-0.5 flex items-center justify-between text-xs font-bold text-gray-800 dark:text-white">
                            <span class="text-rose-600 dark:text-rose-400 font-black">▼ <span x-text="currentIndicator.min.value"></span></span>
                            <span class="text-[11px] text-gray-400 uppercase font-medium" x-text="'(' + currentIndicator.min.month + ')'"></span>
                        </div>
                    </div>

                    {{-- Standar Acuan & Kepatuhan --}}
                    <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Standar Acuan</p>
                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-md uppercase"
                                    :class="activeStandard === 'barber_johnson' ? 'bg-primary-500/10 text-primary-600 dark:text-primary-400' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'"
                                    x-text="activeStandard === 'barber_johnson' ? 'Barber-Johnson' : 'Depkes RI'"></span>
                            </div>
                            <p class="mt-1 text-sm font-black text-gray-800 dark:text-white" x-text="currentTargetLabel"></p>
                        </div>
                        <div class="mt-2">
                            <span x-show="currentIsIdeal"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                Sesuai Standar
                            </span>
                            <span x-show="!currentIsIdeal"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[10px] font-black bg-rose-500/10 text-rose-600 dark:text-rose-400 uppercase tracking-wider">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                Perlu Evaluasi
                            </span>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Canvas Chart Container --}}
            <div class="relative w-full min-h-[320px] h-80 sm:h-96 mt-2" x-ref="chartContainer">
                <canvas class="w-full h-full"></canvas>
            </div>

            {{-- Chart Footer Note --}}
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mt-4 pt-3.5 border-t border-stroke/60 dark:border-strokedark/60 text-xs text-gray-400">
                <div class="flex items-center gap-2">
                    <span class="icon-[solar--info-circle-bold-duotone] text-base text-emerald-600 dark:text-emerald-400"></span>
                    <span>Garis putus-putus pada grafik menandai ambang batas ideal menurut <strong class="text-gray-600 dark:text-gray-300" x-text="currentStandardName"></strong>.</span>
                </div>
                <div class="font-medium text-gray-500 dark:text-gray-400 shrink-0">
                    Pilihan Standar: 1. Depkes RI &bull; 2. Barber-Johnson
                </div>
            </div>
        </div>

        {{-- MODE 2: Diagram Barber-Johnson (Cartesius ALOS vs TOI) --}}
        <div x-show="viewMode === 'barber_johnson'" x-cloak>
            {{-- Barber-Johnson Header & Controls --}}
            <div class="flex flex-col gap-4 pb-5 border-b sm:flex-row sm:items-center sm:justify-between border-stroke/70 dark:border-strokedark/70">
                <div>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center justify-center w-11 h-11 rounded-2xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                            <span class="icon-[solar--pie-chart-2-bold-duotone] text-2xl"></span>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-800 sm:text-lg dark:text-white">
                                Diagram Barber-Johnson (Tahun {{ $tahun }})
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Pemetaan 4 parameter efisiensi tempat tidur (Sumbu X: TOI, Sumbu Y: ALOS) terhadap <span class="font-semibold text-emerald-600 dark:text-emerald-400">Daerah Efisiensi Barber-Johnson</span>
                            </p>
                        </div>
                    </div>
                </div>

                {{-- Display Toggles --}}
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="toggleMonthlyPoints()"
                        :class="showMonthlyPoints ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30' : 'bg-gray-100 text-gray-400 dark:bg-meta-4/40 border-stroke/50'"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer">
                        <span class="w-2 h-2 rounded-full" :class="showMonthlyPoints ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                        <span>Titik Bulanan</span>
                    </button>
                    <button type="button" @click="toggleYearlyPoint()"
                        :class="showYearlyPoint ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/30' : 'bg-gray-100 text-gray-400 dark:bg-meta-4/40 border-stroke/50'"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition cursor-pointer">
                        <span class="w-2 h-2 rounded-full" :class="showYearlyPoint ? 'bg-amber-500' : 'bg-gray-400'"></span>
                        <span>Titik Rekap Tahunan</span>
                    </button>
                    <button type="button" @click="toggleAuxBorLines()"
                        :class="showAuxBorLines ? 'bg-gray-200 text-gray-700 dark:bg-meta-4 dark:text-gray-200' : 'bg-gray-100 text-gray-400 dark:bg-meta-4/40'"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border border-stroke/50 dark:border-strokedark/50 transition cursor-pointer">
                        <span class="icon-[solar--tuning-linear] text-sm"></span>
                        <span>Garis Bantu BOR</span>
                    </button>
                </div>
            </div>

            {{-- 4 Barber-Johnson KPI Badges --}}
            <div class="grid grid-cols-2 gap-3 my-5 sm:grid-cols-4">
                {{-- Status Rekap Tahunan --}}
                <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60 flex flex-col justify-between">
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Status Tahunan {{ $tahun }}</p>
                        <div class="mt-1.5">
                            @if ($barberJohnsonData['summary']['yearlyIsIdeal'])
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    Masuk Efisiensi
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-black bg-rose-500/10 text-rose-600 dark:text-rose-400 uppercase tracking-wider">
                                    <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                    Di Luar Efisiensi
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3 text-[11px] text-gray-500 dark:text-gray-400 leading-snug">
                        TOI: <strong>{{ number_format($barberJohnsonData['yearlyPoint']['x'], 1) }} hr</strong> &bull; ALOS: <strong>{{ number_format($barberJohnsonData['yearlyPoint']['y'], 1) }} hr</strong><br>
                        BOR: <strong>{{ number_format($barberJohnsonData['yearlyPoint']['bor'], 1) }}%</strong> &bull; BTO: <strong>{{ number_format($barberJohnsonData['yearlyPoint']['bto'], 1) }}x</strong>
                    </div>
                </div>

                {{-- Kepatuhan Bulan --}}
                <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Capaian Bulan Efisien</p>
                    <p class="mt-1 text-2xl font-black text-emerald-600 dark:text-emerald-400">
                        {{ $barberJohnsonData['summary']['efficientMonths'] }} <span class="text-xs font-normal text-gray-500 dark:text-gray-400">dari {{ $barberJohnsonData['summary']['activeMonths'] ?: 12 }} Bulan</span>
                    </p>
                    <div class="w-full bg-gray-200 dark:bg-meta-4 rounded-full h-1.5 mt-2.5 overflow-hidden">
                        <div class="bg-emerald-500 h-1.5 rounded-full transition-all duration-500" style="width: {{ $barberJohnsonData['summary']['efficientPercentage'] }}%"></div>
                    </div>
                    <p class="text-[10px] text-gray-400 mt-1.5 font-bold">{{ $barberJohnsonData['summary']['efficientPercentage'] }}% Kepatuhan Efisiensi</p>
                </div>

                {{-- Diagnosa Posisi Kuadran --}}
                <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60 flex flex-col justify-between">
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Diagnosa Posisi</p>
                        @php
                            $yt = $barberJohnsonData['yearlyPoint'];
                        @endphp
                        <p class="mt-1 text-sm font-bold text-gray-800 dark:text-white">
                            @if ($yt['isIdeal'])
                                Pemanfaatan TT Seimbang
                            @elseif ($yt['x'] > 3)
                                Under-utilization (TT Kosong Lama)
                            @elseif ($yt['x'] < 1)
                                Overcrowded (Waktu Sanitasi Kurang)
                            @elseif ($yt['bor'] < 75)
                                Keterisian Rendah (BOR &lt; 75%)
                            @elseif ($yt['bor'] > 85)
                                Beban TT Tinggi (BOR &gt; 85%)
                            @else
                                Perlu Penyesuaian ALOS/BTO
                            @endif
                        </p>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                        @if ($yt['isIdeal'])
                            Seluruh 4 indikator memenuhi standar Barber-Johnson.
                        @elseif (!empty($yt['issues']))
                            {{ implode(', ', $yt['issues']) }}
                        @else
                            Perhatikan titik rekap tahunan pada diagram.
                        @endif
                    </p>
                </div>

                {{-- Batas Acuan Daerah Efisiensi --}}
                <div class="p-4 bg-gray-50/80 dark:bg-meta-4/30 rounded-2xl border border-stroke/60 dark:border-strokedark/60">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Batas Daerah Efisiensi</p>
                    <div class="mt-1.5 space-y-1 text-[11px] text-gray-600 dark:text-gray-300 font-medium">
                        <div class="flex items-center justify-between">
                            <span>BOR:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">75% - 85%</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>TOI:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">1 - 3 Hari</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>BTO:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">&ge; 30 Kali/Thn</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span>ALOS:</span>
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">&ge; 3 Hari</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Canvas Barber-Johnson Container --}}
            <div class="relative w-full min-h-[380px] h-96 sm:h-[450px] mt-2" x-ref="bjChartContainer">
                <canvas class="w-full h-full"></canvas>
            </div>

            {{-- Legend & Interpretasi Diagram Barber-Johnson --}}
            <div class="mt-5 p-4 bg-gray-50 dark:bg-meta-4/20 rounded-2xl border border-stroke/60 dark:border-strokedark/60 text-xs">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 text-gray-600 dark:text-gray-300">
                    <div class="flex items-start gap-2">
                        <span class="w-3.5 h-3.5 rounded bg-emerald-500/30 border border-emerald-500 shrink-0 mt-0.5"></span>
                        <div>
                            <strong class="text-gray-800 dark:text-white font-bold">Daerah Efisiensi</strong>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Bidang hijau yang dibatasi BOR 75-85%, TOI 1-3 hari, dan BTO &ge; 30 kali/thn.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="w-3.5 h-1 border-t-2 border-dashed border-emerald-500 shrink-0 mt-1.5"></span>
                        <div>
                            <strong class="text-gray-800 dark:text-white font-bold">Garis BOR (75% & 85%)</strong>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Garis linier dari (0,0) yang merepresentasikan batas pemanfaatan tempat tidur.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 border border-white shrink-0 mt-0.5"></span>
                        <div>
                            <strong class="text-gray-800 dark:text-white font-bold">Titik Bulanan</strong>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Lingkaran hijau (efisien) atau amber (di luar daerah). Hover untuk rincian indikator.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <span class="w-3.5 h-3.5 rotate-45 bg-rose-600 border-2 border-amber-400 shrink-0 mt-0.5"></span>
                        <div>
                            <strong class="text-gray-800 dark:text-white font-bold">Titik Rekap Tahunan</strong>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">Berlian berbingkai emas menandai posisi capaian total rawat inap tahun {{ $tahun }}.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel Rincian & Diagnosa Barber-Johnson Tiap Bulan --}}
            <div class="mt-6 overflow-hidden rounded-2xl border border-stroke dark:border-strokedark">
                <div class="px-5 py-3.5 bg-gray-50 dark:bg-meta-4/40 border-b border-stroke dark:border-strokedark flex items-center justify-between">
                    <div>
                        <h4 class="text-xs font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                            Rincian Koordinat & Evaluasi Efisiensi Barber-Johnson per Bulan
                        </h4>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            Evaluasi kepatuhan 4 parameter efisiensi tempat tidur (Bulan 1 s.d. 12 dan Rekap Tahunan)
                        </p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs divide-y divide-stroke dark:divide-strokedark">
                        <thead>
                            <tr class="bg-gray-100/60 dark:bg-meta-4/20 font-black tracking-wider uppercase text-gray-500 text-[10px]">
                                <th class="px-4 py-2.5 text-left">Periode</th>
                                <th class="px-3 py-2.5 text-center">TOI (Target: 1-3 hr)</th>
                                <th class="px-3 py-2.5 text-center">ALOS (Target: &ge;3 hr)</th>
                                <th class="px-3 py-2.5 text-center">BOR (Target: 75-85%)</th>
                                <th class="px-3 py-2.5 text-center">BTO (Target: &ge;2.5x)</th>
                                <th class="px-3 py-2.5 text-center">Status</th>
                                <th class="px-4 py-2.5 text-left">Diagnosa / Evaluasi Operasional</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stroke dark:divide-strokedark">
                            @foreach ($barberJohnsonData['points'] as $p)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-meta-4/20 transition-colors">
                                    <td class="px-4 py-2.5 font-bold text-gray-800 dark:text-white whitespace-nowrap">
                                        {{ $p['name'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold {{ $p['hasActivity'] && ($p['x'] < 1 || $p['x'] > 3) ? 'text-rose-500' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ number_format($p['x'], 1) }} hr
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold {{ $p['hasActivity'] && $p['y'] < 3 ? 'text-rose-500' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ number_format($p['y'], 1) }} hr
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold {{ $p['hasActivity'] && ($p['bor'] < 75 || $p['bor'] > 85) ? 'text-rose-500' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ number_format($p['bor'], 1) }}%
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-bold {{ $p['hasActivity'] && $p['bto'] < 2.5 ? 'text-rose-500' : 'text-gray-700 dark:text-gray-300' }}">
                                        {{ number_format($p['bto'], 1) }} x
                                    </td>
                                    <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                        @if (!$p['hasActivity'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-500 dark:bg-meta-4 dark:text-gray-400">
                                                Belum Ada Data
                                            </span>
                                        @elseif ($p['isIdeal'])
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                ✓ Efisien
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-black bg-rose-500/10 text-rose-600 dark:text-rose-400">
                                                ✕ Evaluasi
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-[11px] text-gray-600 dark:text-gray-400">
                                        @if (!$p['hasActivity'])
                                            <span class="italic text-gray-400">Tidak ada pencatatan operasional rawat inap pada periode ini.</span>
                                        @elseif ($p['isIdeal'])
                                            <span class="font-medium text-emerald-600 dark:text-emerald-400">Memenuhi seluruh 4 parameter efisiensi Barber-Johnson.</span>
                                        @else
                                            <span>{{ implode(', ', $p['issues']) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            {{-- Baris Rekap Tahunan --}}
                            @php
                                $yp = $barberJohnsonData['yearlyPoint'];
                            @endphp
                            <tr class="bg-primary-500/5 font-bold border-t-2 border-primary-500/20">
                                <td class="px-4 py-3 text-primary-600 dark:text-primary-400 font-black">
                                    {{ $yp['name'] }}
                                </td>
                                <td class="px-3 py-3 text-center {{ $yp['x'] < 1 || $yp['x'] > 3 ? 'text-rose-500' : 'text-gray-800 dark:text-white' }}">
                                    {{ number_format($yp['x'], 1) }} hr
                                </td>
                                <td class="px-3 py-3 text-center {{ $yp['y'] < 3 ? 'text-rose-500' : 'text-gray-800 dark:text-white' }}">
                                    {{ number_format($yp['y'], 1) }} hr
                                </td>
                                <td class="px-3 py-3 text-center {{ $yp['bor'] < 75 || $yp['bor'] > 85 ? 'text-rose-500' : 'text-gray-800 dark:text-white' }}">
                                    {{ number_format($yp['bor'], 1) }}%
                                </td>
                                <td class="px-3 py-3 text-center {{ $yp['bto'] < 30 ? 'text-rose-500' : 'text-gray-800 dark:text-white' }}">
                                    {{ number_format($yp['bto'], 1) }} x
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    @if ($yp['isIdeal'])
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-black bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            ✓ Masuk Efisiensi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[10px] font-black bg-rose-500/10 text-rose-600 dark:text-rose-400">
                                            ✕ Di Luar Efisiensi
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-[11px] text-gray-700 dark:text-gray-300">
                                    @if ($yp['isIdeal'])
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">Capaian tahunan optimal dan berada di dalam Daerah Efisiensi.</span>
                                    @else
                                        <span>{{ implode(', ', $yp['issues']) }}</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Side-by-Side Comparison: Standar Depkes RI vs Barber-Johnson --}}
    <div class="overflow-hidden bg-white border shadow-sm dark:bg-boxdark rounded-3xl border-stroke dark:border-strokedark mb-6">
        <div class="p-6 border-b border-stroke dark:border-strokedark flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-11 h-11 rounded-2xl bg-primary-500/10 text-primary-600 dark:text-primary-400">
                    <span class="icon-[solar--scale-bold-duotone] text-2xl"></span>
                </div>
                <div>
                    <h3 class="text-base font-bold text-gray-800 sm:text-lg dark:text-white">
                        Komparasi 2 Standar Pelayanan: Depkes RI vs Barber-Johnson
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Perbandingan batas nilai ideal dan status evaluasi capaian rumah sakit periode tahun {{ $tahun }}
                    </p>
                </div>
            </div>

            {{-- Quick toggle indicator for the active view --}}
            <div class="flex items-center gap-2 text-xs">
                <span class="text-gray-400 font-medium">Standar Aktif:</span>
                <span class="px-2.5 py-1 rounded-lg font-black uppercase text-[11px] {{ $standard === 'barber_johnson' ? 'bg-primary-500/10 text-primary-600 dark:text-primary-400 ring-1 ring-primary-500/30' : 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 ring-1 ring-emerald-500/30' }}">
                    {{ $standard === 'barber_johnson' ? '2. Barber-Johnson' : '1. Depkes RI' }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm divide-y divide-stroke dark:divide-strokedark">
                <thead>
                    <tr class="bg-gray-50 dark:bg-meta-4/40 text-xs font-black tracking-wider uppercase text-gray-500">
                        <th class="px-5 py-3.5 text-left">Indikator</th>
                        <th class="px-4 py-3.5 text-center">Capaian RS (Tahun {{ $tahun }})</th>
                        <th class="px-4 py-3.5 text-left bg-emerald-500/5 border-l border-stroke dark:border-strokedark">
                            <div class="flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                <span>1. Standar Depkes RI</span>
                            </div>
                        </th>
                        <th class="px-4 py-3.5 text-left bg-primary-500/5 border-l border-stroke dark:border-strokedark">
                            <div class="flex items-center gap-1.5 text-primary-700 dark:text-primary-400">
                                <span class="w-2 h-2 rounded-full bg-primary-500"></span>
                                <span>2. Standar Barber-Johnson</span>
                            </div>
                        </th>
                        <th class="px-5 py-3.5 text-left border-l border-stroke dark:border-strokedark">Keterangan / Daerah Efisiensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stroke dark:divide-strokedark text-xs">
                    @foreach ($standardsComparison as $k => $item)
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-meta-4/20 transition-colors">
                            <td class="px-5 py-3.5 font-bold text-gray-800 dark:text-white">
                                <div class="font-black text-sm">{{ $item['short'] }}</div>
                                <div class="text-[11px] text-gray-400 font-normal">{{ $item['name'] }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <div class="text-base font-black text-gray-800 dark:text-white">
                                    {{ number_format($item['yearlyVal'], 1) }}{{ $item['unit'] }}
                                </div>
                                <div class="text-[10px] text-gray-400">
                                    Rata-rata: {{ number_format($item['avgVal'], 1) }}{{ $item['unit'] }}/bln
                                </div>
                            </td>
                            {{-- Kolom Depkes RI --}}
                            <td class="px-4 py-3.5 border-l border-stroke dark:border-strokedark bg-emerald-500/5 whitespace-nowrap">
                                <div class="font-bold text-gray-800 dark:text-white text-xs">
                                    {{ $item['depkes']['label'] }}
                                </div>
                                <div class="mt-1">
                                    @if ($item['depkes']['isIdeal'])
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            ✓ Sesuai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400">
                                            ✕ Evaluasi
                                        </span>
                                    @endif
                                </div>
                            </td>
                            {{-- Kolom Barber-Johnson --}}
                            <td class="px-4 py-3.5 border-l border-stroke dark:border-strokedark bg-primary-500/5 whitespace-nowrap">
                                <div class="font-bold text-gray-800 dark:text-white text-xs">
                                    {{ $item['barber_johnson']['label'] }}
                                </div>
                                <div class="mt-1">
                                    @if ($item['barber_johnson']['isIdeal'])
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                            ✓ Sesuai
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400">
                                            ✕ Evaluasi
                                        </span>
                                    @endif
                                </div>
                            </td>
                            {{-- Kolom Catatan / Daerah Efisiensi --}}
                            <td class="px-5 py-3.5 border-l border-stroke dark:border-strokedark text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                                {{ $item['note'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Data Matrix Table --}}
    <div
        class="overflow-hidden bg-white border shadow-sm dark:bg-boxdark rounded-3xl border-stroke dark:border-strokedark">
        <div class="px-6 py-4 border-b border-stroke dark:border-strokedark flex items-center justify-between">
            <div>
                <h4 class="text-base font-bold text-gray-800 dark:text-white">Tabel Matriks Indikator Bulanan</h4>
                <p class="text-xs text-gray-400 mt-0.5">Rincian angka indikator per bulan tahun {{ $tahun }} beserta total tahunan</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm divide-y divide-stroke dark:divide-strokedark">
                <thead>
                    <tr class="bg-gray-50 dark:bg-meta-4">
                        <th
                            class="sticky left-0 z-10 px-4 py-3 font-black tracking-widest text-left text-gray-500 uppercase bg-gray-50 dark:bg-meta-4">
                            Indikator</th>
                        @for ($b = 1; $b <= 12; $b++)
                            <th
                                class="px-3 py-3 font-black tracking-widest text-center uppercase border-l border-stroke dark:border-strokedark text-gray-500">
                                {{ Str::limit(ucfirst(strtolower(\App\Helpers\SirsHelper::getMonthName($b))), 3, '') }}
                            </th>
                        @endfor
                        <th
                            class="px-4 py-3 font-black tracking-widest text-center uppercase border-l-2 text-primary-500 border-primary-500/30 bg-primary-500/5">
                            Tahun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stroke dark:divide-strokedark">
                    @foreach ($indicators as $key => $meta)
                        @php
                            $withRange = ($key === 'alos' && $standard === 'barber_johnson') ? true : $meta['withRange'];
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-meta-4/30">
                            <td
                                class="sticky left-0 z-10 px-4 py-3 font-bold text-gray-700 bg-white dark:text-gray-300 dark:bg-boxdark">
                                {!! $meta['label'] !!}</td>
                            @for ($b = 1; $b <= 12; $b++)
                                @php
                                    $nilai = $matrix[$b][$key];
                                    $isOutOfRange = $withRange && !\App\Services\HospitalIndicatorService::isWithinRange($key, $nilai, true, $standard);
                                @endphp
                                <td
                                    class="px-3 py-3 text-center border-l border-stroke dark:border-strokedark {{ $isOutOfRange ? 'text-red-500 font-black' : 'text-gray-700 dark:text-gray-300' }}">
                                    {{ number_format($nilai, $meta['decimals']) }}{{ $meta['suffix'] }}
                                </td>
                            @endfor
                            @php
                                $nilaiTahun = $matrix['tahun'][$key];
                                $isYearlyOutOfRange = $withRange && !\App\Services\HospitalIndicatorService::isWithinRange($key, $nilaiTahun, false, $standard);
                            @endphp
                            <td
                                class="px-4 py-3 font-black text-center border-l-2 text-primary-500 border-primary-500/30 bg-primary-500/5 {{ $isYearlyOutOfRange ? 'text-red-500' : '' }}">
                                {{ number_format($nilaiTahun, $meta['decimals']) }}{{ $meta['suffix'] }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3.5 text-xs text-gray-500 dark:text-gray-400 border-t border-stroke dark:border-strokedark flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <span class="font-bold">Standar Evaluasi Tabel:</span>
                <span class="font-black text-primary-600 dark:text-primary-400">{{ $standard === 'barber_johnson' ? '2. Barber-Johnson (BOR 75-85%, ALOS 3-12 hari, BTO ≥2.5/bln atau ≥30/thn, TOI 1-3 hari)' : '1. Depkes RI (BOR 60-85%, ALOS 6-9 hari, BTO 2-4 kali/bulan atau 40-50/tahun, TOI 1-3 hari, NDR <25‰, GDR <45‰)' }}</span>.
                Nilai berwarna merah berada di luar rentang ideal.
            </div>
            <div class="italic text-gray-400 shrink-0">
                Ubah tombol standar di atas grafik untuk mengganti standar acuan evaluasi.
            </div>
        </div>
    </div>

    @script
        <script>
            Alpine.data('indicatorMatrixView', (rawChartData, rawBjData) => {
                let timeseriesChart = null;
                let bjChart = null;
                const cleanChartData = JSON.parse(JSON.stringify(rawChartData));
                const cleanBjData = JSON.parse(JSON.stringify(rawBjData));

                const safeDestroy = (chart) => {
                    if (!chart) return null;
                    try {
                        chart.stop();
                        chart.destroy();
                    } catch (e) {}
                    return null;
                };

                return {
                    viewMode: 'timeseries', // 'timeseries' | 'barber_johnson'
                    activeIndicator: 'bor',
                    chartType: 'line',
                    activeStandard: cleanChartData.activeStandard || 'depkes',
                    chartData: cleanChartData,
                    bjData: cleanBjData,

                    showMonthlyPoints: true,
                    showYearlyPoint: true,
                    showAuxBorLines: true,

                    get currentIndicator() {
                        return this.chartData.indicators[this.activeIndicator] || {};
                    },

                    get currentStandardMeta() {
                        const ind = this.currentIndicator;
                        if (!ind) return {};
                        if (ind.standards && ind.standards[this.activeStandard]) {
                            return ind.standards[this.activeStandard];
                        }
                        return { min: ind.minTarget, max: ind.maxTarget, targetLabel: ind.targetLabel, isIdeal: ind.isIdeal };
                    },

                    get currentTargetLabel() {
                        return this.currentStandardMeta.targetLabel || this.currentIndicator.targetLabel || '-';
                    },

                    get currentStandardName() {
                        return this.activeStandard === 'barber_johnson' ? 'Standar Barber-Johnson' : 'Standar Depkes RI';
                    },

                    get currentIsIdeal() {
                        return this.currentStandardMeta.isIdeal ?? this.currentIndicator.isIdeal ?? true;
                    },

                    init() {
                        this.$nextTick(() => {
                            if (this.viewMode === 'timeseries') {
                                this.buildTimeseriesChart();
                            } else {
                                this.buildBjChart();
                            }
                        });
                    },

                    destroy() {
                        timeseriesChart = safeDestroy(timeseriesChart);
                        bjChart = safeDestroy(bjChart);
                    },

                    setViewMode(mode) {
                        if (this.viewMode === mode) return;
                        this.viewMode = mode;
                        this.$nextTick(() => {
                            if (mode === 'timeseries') {
                                this.buildTimeseriesChart();
                            } else if (mode === 'barber_johnson') {
                                this.buildBjChart();
                            }
                        });
                    },

                    toggleMonthlyPoints() {
                        this.showMonthlyPoints = !this.showMonthlyPoints;
                        this.buildBjChart();
                    },

                    toggleYearlyPoint() {
                        this.showYearlyPoint = !this.showYearlyPoint;
                        this.buildBjChart();
                    },

                    toggleAuxBorLines() {
                        this.showAuxBorLines = !this.showAuxBorLines;
                        this.buildBjChart();
                    },

                    setStandard(std) {
                        if (this.activeStandard === std) return;
                        this.activeStandard = std;
                        this.updateTimeseriesDatasets();
                    },

                    setIndicator(key) {
                        if (this.activeIndicator === key) return;
                        this.activeIndicator = key;
                        this.updateTimeseriesDatasets();
                    },

                    setChartType(type) {
                        if (this.chartType === type) return;
                        this.chartType = type;
                        this.buildTimeseriesChart();
                    },

                    isDark() {
                        return document.documentElement.classList.contains('dark') || document.body.classList.contains('dark');
                    },

                    getTimeseriesDatasets() {
                        const isDark = this.isDark();
                        let datasets = [];

                        if (this.activeIndicator === 'all') {
                            const keys = ['bor', 'alos', 'bto', 'toi', 'ndr', 'gdr'];
                            datasets = keys.map(k => {
                                const ind = this.chartData.indicators[k];
                                return {
                                    label: ind.shortName + ' (' + ind.unit.trim() + ')',
                                    data: [...ind.data],
                                    borderColor: ind.color,
                                    backgroundColor: ind.bgColor,
                                    borderWidth: 2.5,
                                    tension: 0.35,
                                    pointBackgroundColor: ind.color,
                                    pointBorderColor: isDark ? '#1e293b' : '#ffffff',
                                    pointBorderWidth: 2,
                                    pointRadius: 4,
                                    pointHoverRadius: 6,
                                    fill: false,
                                };
                            });
                        } else {
                            const ind = this.chartData.indicators[this.activeIndicator];
                            if (!ind) return datasets;

                            const stdMeta = (ind.standards && ind.standards[this.activeStandard])
                                ? ind.standards[this.activeStandard]
                                : { min: ind.minTarget, max: ind.maxTarget, targetLabel: ind.targetLabel };

                            datasets.push({
                                label: ind.name,
                                data: [...ind.data],
                                borderColor: ind.color,
                                backgroundColor: ind.bgColor,
                                borderWidth: 3,
                                tension: 0.35,
                                pointBackgroundColor: ind.color,
                                pointBorderColor: isDark ? '#1e293b' : '#ffffff',
                                pointBorderWidth: 2,
                                pointRadius: 5,
                                pointHoverRadius: 8,
                                fill: this.chartType === 'line',
                                borderRadius: this.chartType === 'bar' ? 6 : 0,
                            });

                            if (this.chartType === 'line') {
                                const stdPrefix = this.activeStandard === 'barber_johnson' ? 'BJ' : 'Depkes';
                                if (stdMeta.min !== null && stdMeta.min !== undefined && stdMeta.min > 0) {
                                    datasets.push({
                                        label: 'Batas Bawah ' + stdPrefix + ' (' + stdMeta.min + ind.unit.trim() + ')',
                                        data: Array(12).fill(stdMeta.min),
                                        borderColor: isDark ? 'rgba(52, 211, 153, 0.85)' : '#059669',
                                        borderWidth: 2,
                                        borderDash: [6, 4],
                                        pointRadius: 0,
                                        pointHoverRadius: 0,
                                        fill: false,
                                    });
                                }

                                if (stdMeta.max !== null && stdMeta.max !== undefined && stdMeta.max > 0) {
                                    datasets.push({
                                        label: 'Batas Atas ' + stdPrefix + ' (' + stdMeta.max + ind.unit.trim() + ')',
                                        data: Array(12).fill(stdMeta.max),
                                        borderColor: isDark ? 'rgba(248, 113, 113, 0.85)' : '#e11d48',
                                        borderWidth: 2,
                                        borderDash: [6, 4],
                                        pointRadius: 0,
                                        pointHoverRadius: 0,
                                        fill: false,
                                    });
                                }
                            }
                        }

                        return JSON.parse(JSON.stringify(datasets));
                    },

                    updateTimeseriesDatasets() {
                        if (!timeseriesChart) {
                            this.buildTimeseriesChart();
                            return;
                        }

                        try {
                            timeseriesChart.data.labels = [...this.chartData.labels];
                            timeseriesChart.data.datasets = this.getTimeseriesDatasets();
                            if (timeseriesChart.options && timeseriesChart.options.scales && timeseriesChart.options.scales.y) {
                                timeseriesChart.options.scales.y.suggestedMax = (this.activeIndicator === 'bor') ? 100 : undefined;
                            }
                            timeseriesChart.update();
                        } catch (e) {
                            this.buildTimeseriesChart();
                        }
                    },

                    buildTimeseriesChart() {
                        const container = this.$refs.chartContainer;
                        if (!container) return;

                        timeseriesChart = safeDestroy(timeseriesChart);

                        container.innerHTML = '';
                        const canvas = document.createElement('canvas');
                        canvas.className = 'w-full h-full';
                        container.appendChild(canvas);

                        const isDark = this.isDark();
                        const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)';
                        const textColor = isDark ? '#94a3b8' : '#64748b';
                        const datasets = this.getTimeseriesDatasets();
                        const self = this;

                        try {
                            timeseriesChart = new Chart(canvas, {
                                type: this.chartType,
                                data: {
                                    labels: [...this.chartData.labels],
                                    datasets: datasets
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: {
                                        duration: 350,
                                        easing: 'easeOutQuart'
                                    },
                                    interaction: {
                                        mode: 'index',
                                        intersect: false,
                                    },
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            align: 'end',
                                            labels: {
                                                color: textColor,
                                                usePointStyle: true,
                                                pointStyle: 'circle',
                                                padding: 14,
                                                font: { size: 11, weight: '600' }
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: isDark ? '#1e293b' : '#ffffff',
                                            titleColor: isDark ? '#f1f5f9' : '#0f172a',
                                            bodyColor: isDark ? '#cbd5e1' : '#334155',
                                            borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                                            borderWidth: 1,
                                            padding: 12,
                                            boxPadding: 6,
                                            usePointStyle: true,
                                            callbacks: {
                                                title: function(items) {
                                                    if (!items.length) return '';
                                                    const idx = items[0].dataIndex;
                                                    return (self.chartData.fullLabels && self.chartData.fullLabels[idx])
                                                        ? self.chartData.fullLabels[idx] + ' ' + @js($tahun)
                                                        : items[0].label;
                                                },
                                                label: function(context) {
                                                    const ind = self.chartData.indicators[self.activeIndicator];
                                                    const suffix = ind ? ind.unit : '';
                                                    return ' ' + context.dataset.label + ': ' + Number(context.raw).toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + suffix;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            grid: { display: false },
                                            ticks: {
                                                color: textColor,
                                                font: { size: 12, weight: 'bold' }
                                            }
                                        },
                                        y: {
                                            beginAtZero: true,
                                            suggestedMax: (this.activeIndicator === 'bor') ? 100 : undefined,
                                            grid: { color: gridColor },
                                            ticks: {
                                                color: textColor,
                                                font: { size: 11 }
                                            }
                                        }
                                    }
                                }
                            });
                        } catch (err) {
                            console.error('Inisialisasi Chart.js Tren Waktu gagal:', err);
                        }
                    },

                    buildBjChart() {
                        const container = this.$refs.bjChartContainer;
                        if (!container) return;

                        bjChart = safeDestroy(bjChart);

                        container.innerHTML = '';
                        const canvas = document.createElement('canvas');
                        canvas.className = 'w-full h-full';
                        container.appendChild(canvas);

                        const isDark = this.isDark();
                        const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.06)';
                        const textColor = isDark ? '#94a3b8' : '#64748b';

                        const maxX = this.bjData.axis.maxX;
                        const maxY = this.bjData.axis.maxY;
                        const polygon = this.bjData.polygon || [];
                        const closedPolygon = polygon.length ? [...polygon, polygon[0]] : [];

                        const datasets = [];

                        // 1. Polygon Daerah Efisiensi Barber-Johnson
                        if (closedPolygon.length) {
                            datasets.push({
                                type: 'line',
                                label: 'Daerah Efisiensi Barber-Johnson',
                                data: closedPolygon,
                                fill: true,
                                backgroundColor: isDark ? 'rgba(16, 185, 129, 0.28)' : 'rgba(16, 185, 129, 0.20)',
                                borderColor: '#059669',
                                borderWidth: 2,
                                pointRadius: 0,
                                pointHoverRadius: 0,
                                tension: 0,
                                order: 10,
                            });
                        }

                        // 2. Garis Batas Efisiensi BOR 75% & 85%
                        // BOR 75% (Y = 3.0 * X)
                        datasets.push({
                            type: 'line',
                            label: 'Garis BOR 75% (Batas Efisiensi Bawah)',
                            data: [
                                { x: 0, y: 0 },
                                { x: Math.min(maxX, maxY / 3.0), y: Math.min(maxY, maxX * 3.0) }
                            ],
                            borderColor: '#10b981',
                            borderWidth: 2,
                            borderDash: [6, 4],
                            pointRadius: 0,
                            fill: false,
                            order: 8,
                        });

                        // BOR 85% (Y = (85/15) * X)
                        datasets.push({
                            type: 'line',
                            label: 'Garis BOR 85% (Batas Efisiensi Atas)',
                            data: [
                                { x: 0, y: 0 },
                                { x: Math.min(maxX, maxY / (85 / 15)), y: Math.min(maxY, maxX * (85 / 15)) }
                            ],
                            borderColor: '#047857',
                            borderWidth: 2,
                            borderDash: [6, 4],
                            pointRadius: 0,
                            fill: false,
                            order: 8,
                        });

                        // 3. Garis Bantu BOR opsional (50%, 70%, 90%)
                        if (this.showAuxBorLines) {
                            datasets.push({
                                type: 'line',
                                label: 'Garis BOR 50%',
                                data: [
                                    { x: 0, y: 0 },
                                    { x: Math.min(maxX, maxY), y: Math.min(maxY, maxX) }
                                ],
                                borderColor: isDark ? 'rgba(148, 163, 184, 0.4)' : 'rgba(148, 163, 184, 0.6)',
                                borderWidth: 1.5,
                                borderDash: [3, 3],
                                pointRadius: 0,
                                fill: false,
                                order: 12,
                            });

                            datasets.push({
                                type: 'line',
                                label: 'Garis BOR 70%',
                                data: [
                                    { x: 0, y: 0 },
                                    { x: Math.min(maxX, maxY / (70 / 30)), y: Math.min(maxY, maxX * (70 / 30)) }
                                ],
                                borderColor: isDark ? 'rgba(148, 163, 184, 0.3)' : 'rgba(148, 163, 184, 0.45)',
                                borderWidth: 1.5,
                                borderDash: [3, 3],
                                pointRadius: 0,
                                fill: false,
                                order: 12,
                            });

                            datasets.push({
                                type: 'line',
                                label: 'Garis BOR 90%',
                                data: [
                                    { x: 0, y: 0 },
                                    { x: Math.min(maxX, maxY / 9.0), y: Math.min(maxY, maxX * 9.0) }
                                ],
                                borderColor: isDark ? 'rgba(244, 63, 94, 0.45)' : 'rgba(244, 63, 94, 0.6)',
                                borderWidth: 1.5,
                                borderDash: [3, 3],
                                pointRadius: 0,
                                fill: false,
                                order: 12,
                            });

                            // Garis batas TOI 1 dan 3
                            datasets.push({
                                type: 'line',
                                label: 'Batas TOI 1 Hari',
                                data: [{ x: 1, y: 0 }, { x: 1, y: maxY }],
                                borderColor: isDark ? 'rgba(99, 102, 241, 0.35)' : 'rgba(99, 102, 241, 0.45)',
                                borderWidth: 1.5,
                                borderDash: [4, 4],
                                pointRadius: 0,
                                fill: false,
                                order: 11,
                            });

                            datasets.push({
                                type: 'line',
                                label: 'Batas TOI 3 Hari',
                                data: [{ x: 3, y: 0 }, { x: 3, y: maxY }],
                                borderColor: isDark ? 'rgba(99, 102, 241, 0.35)' : 'rgba(99, 102, 241, 0.45)',
                                borderWidth: 1.5,
                                borderDash: [4, 4],
                                pointRadius: 0,
                                fill: false,
                                order: 11,
                            });
                        }

                        // 4. Titik Sebaran Bulanan
                        if (this.showMonthlyPoints && this.bjData.points && this.bjData.points.length) {
                            const efficientPts = [];
                            const outsidePts = [];

                            this.bjData.points.forEach(p => {
                                if (!p.hasActivity) return;
                                const pt = { x: p.x, y: p.y, meta: p };
                                if (p.isIdeal) {
                                    efficientPts.push(pt);
                                } else {
                                    outsidePts.push(pt);
                                }
                            });

                            if (efficientPts.length) {
                                datasets.push({
                                    type: 'scatter',
                                    label: 'Bulan Masuk Efisiensi',
                                    data: efficientPts,
                                    backgroundColor: '#10b981',
                                    borderColor: '#ffffff',
                                    borderWidth: 2,
                                    pointRadius: 8,
                                    pointHoverRadius: 11,
                                    order: 2,
                                });
                            }

                            if (outsidePts.length) {
                                datasets.push({
                                    type: 'scatter',
                                    label: 'Bulan di Luar Efisiensi',
                                    data: outsidePts,
                                    backgroundColor: '#f59e0b',
                                    borderColor: '#ffffff',
                                    borderWidth: 2,
                                    pointRadius: 8,
                                    pointHoverRadius: 11,
                                    order: 3,
                                });
                            }
                        }

                        // 5. Titik Rekap Tahunan
                        if (this.showYearlyPoint && this.bjData.yearlyPoint) {
                            const yp = this.bjData.yearlyPoint;
                            datasets.push({
                                type: 'scatter',
                                label: yp.name,
                                data: [{ x: yp.x, y: yp.y, meta: yp }],
                                backgroundColor: yp.isIdeal ? '#047857' : '#e11d48',
                                borderColor: '#fbbf24',
                                borderWidth: 3,
                                pointRadius: 12,
                                pointHoverRadius: 16,
                                pointStyle: 'rectRot',
                                order: 1,
                            });
                        }

                        try {
                            bjChart = new Chart(canvas, {
                                type: 'scatter',
                                data: { datasets: datasets },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: {
                                        duration: 350,
                                        easing: 'easeOutQuart'
                                    },
                                    interaction: {
                                        mode: 'nearest',
                                        intersect: false,
                                    },
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            align: 'end',
                                            labels: {
                                                color: textColor,
                                                usePointStyle: true,
                                                padding: 12,
                                                font: { size: 11, weight: '600' }
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: isDark ? '#1e293b' : '#ffffff',
                                            titleColor: isDark ? '#f1f5f9' : '#0f172a',
                                            bodyColor: isDark ? '#cbd5e1' : '#334155',
                                            borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                                            borderWidth: 1,
                                            padding: 12,
                                            boxPadding: 6,
                                            callbacks: {
                                                title: function(items) {
                                                    if (!items.length) return '';
                                                    const meta = items[0].raw && items[0].raw.meta;
                                                    if (meta) {
                                                        return meta.name + (meta.shortName ? ' (' + meta.shortName + ' ' + @js($tahun) + ')' : '');
                                                    }
                                                    return items[0].dataset.label;
                                                },
                                                label: function(context) {
                                                    const meta = context.raw && context.raw.meta;
                                                    if (!meta) {
                                                        return ' ' + context.dataset.label;
                                                    }
                                                    const lines = [
                                                        ' • TOI : ' + Number(meta.x).toFixed(1) + ' hari',
                                                        ' • ALOS: ' + Number(meta.y).toFixed(1) + ' hari',
                                                        ' • BOR : ' + Number(meta.bor).toFixed(1) + '%',
                                                        ' • BTO : ' + Number(meta.bto).toFixed(1) + ' kali',
                                                        ' • Status: ' + (meta.isIdeal ? '✓ Masuk Daerah Efisiensi' : '✕ Di Luar Efisiensi'),
                                                    ];
                                                    if (meta.issues && meta.issues.length) {
                                                        meta.issues.forEach(iss => lines.push('   ⚠ ' + iss));
                                                    }
                                                    return lines;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            type: 'linear',
                                            position: 'bottom',
                                            min: 0,
                                            max: maxX,
                                            title: {
                                                display: true,
                                                text: 'Turn Over Interval / TOI (Hari)',
                                                color: textColor,
                                                font: { size: 12, weight: 'bold' }
                                            },
                                            grid: { color: gridColor },
                                            ticks: { color: textColor, font: { size: 11 } }
                                        },
                                        y: {
                                            type: 'linear',
                                            min: 0,
                                            max: maxY,
                                            title: {
                                                display: true,
                                                text: 'Average Length of Stay / ALOS (Hari)',
                                                color: textColor,
                                                font: { size: 12, weight: 'bold' }
                                            },
                                            grid: { color: gridColor },
                                            ticks: { color: textColor, font: { size: 11 } }
                                        }
                                    }
                                }
                            });
                        } catch (err) {
                            console.error('Inisialisasi Barber-Johnson Chart gagal:', err);
                        }
                    }
                };
            });
        </script>
    @endscript
</x-content>
