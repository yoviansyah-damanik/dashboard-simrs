<x-content>
    <x-breadcrumb title="Rekap & Demografi Pasien" :items="[['title' => 'Data Pasien', 'url' => '/pasien'], ['title' => 'Rekap & Demografi']]" />

    @php
        $summary = $this->summary;
        $demo = $this->demographics;
        $totalPasien = (int) ($summary['total'] ?? 0);
        $laki = (int) ($summary['gender']['laki'] ?? 0);
        $perempuan = (int) ($summary['gender']['perempuan'] ?? 0);
        $pctLaki = $totalPasien > 0 ? round(($laki / $totalPasien) * 100, 1) : 0;
        $pctPerempuan = $totalPasien > 0 ? round(($perempuan / $totalPasien) * 100, 1) : 0;
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header & Control Toolbar --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center shadow-lg shadow-emerald-500/20 shrink-0">
                        <span class="icon-[solar--pie-chart-2-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                            Rekapitulasi &amp; Demografi Pasien
                        </h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Analisis komprehensif profil pasien berdasarkan usia, gender, kedinasan, penjamin, pendidikan, dan sebaran wilayah
                        </p>
                    </div>
                </div>

                {{-- Switcher & Filter Periode --}}
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex p-1 bg-slate-100 dark:bg-slate-800/80 rounded-xl shrink-0">
                        <button type="button" wire:click="$set('mainView', 'chart')"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $mainView === 'chart' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white' }}">
                            <span class="icon-[solar--chart-bold-duotone] text-base"></span>
                            <span>Grafik</span>
                        </button>
                        <button type="button" wire:click="$set('mainView', 'figures')"
                            class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $mainView === 'figures' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white' }}">
                            <span class="icon-[solar--document-text-bold-duotone] text-base"></span>
                            <span>Dalam Angka</span>
                        </button>
                    </div>

                    <div class="relative">
                        <select wire:model.live="period"
                            class="appearance-none pl-9 pr-8 py-2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 cursor-pointer outline-none transition-all">
                            <option value="all">Keseluruhan</option>
                            <option value="today">Hari Ini</option>
                            <option value="last_7_days">7 Hari Terakhir</option>
                            <option value="last_30_days">30 Hari Terakhir</option>
                            <option value="this_week">Minggu Ini</option>
                            <option value="this_month">Bulan Ini</option>
                            <option value="this_year">Tahun Ini</option>
                            <option value="monthly">Pilih Bulan</option>
                            <option value="yearly">Pilih Tahun</option>
                            <option value="custom">Rentang Kustom</option>
                        </select>
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-emerald-600 dark:text-emerald-400">
                            <span class="icon-[solar--calendar-minimalistic-bold] text-base"></span>
                        </div>
                        <div class="absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none text-slate-400">
                            <span class="icon-[solar--alt-arrow-down-bold] text-xs"></span>
                        </div>
                    </div>

                    @if ($period === 'monthly')
                        <div class="flex items-center gap-2">
                            <select wire:model.live="selectedMonth"
                                class="px-3 py-2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none">
                                @foreach ($this->months as $index => $name)
                                    <option value="{{ $index }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <select wire:model.live="selectedYear"
                                class="px-3 py-2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none">
                                @foreach ($this->years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($period === 'yearly')
                        <select wire:model.live="selectedYear"
                            class="px-3 py-2 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none">
                            @foreach ($this->years as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    @elseif($period === 'custom')
                        <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs">
                            <input type="date" wire:model.live="startDate"
                                class="bg-transparent border-none text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-0 p-0 cursor-pointer" />
                            <span class="text-slate-400 font-bold px-1">&rarr;</span>
                            <input type="date" wire:model.live="endDate"
                                class="bg-transparent border-none text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-0 p-0 cursor-pointer" />
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- 2. Executive KPI Cards Row --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            {{-- Total Pasien --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Pasien</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums">
                            {{ number_format($totalPasien, 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--users-group-two-rounded-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Sebaran di <strong class="text-slate-700 dark:text-slate-200">{{ count($summary['charts']['region']['labels']) }}</strong> provinsi terdata
                </p>
            </div>

            {{-- Komposisi Gender --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between mb-1.5">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Komposisi Gender</p>
                    <span class="icon-[solar--men-bold-duotone] text-sky-500 text-lg"></span>
                </div>
                <div class="flex items-baseline justify-between text-xs font-bold mb-2">
                    <span class="text-sky-600 dark:text-sky-400 tabular-nums">L: {{ number_format($laki, 0, ',', '.') }} ({{ $pctLaki }}%)</span>
                    <span class="text-rose-500 dark:text-rose-400 tabular-nums">P: {{ number_format($perempuan, 0, ',', '.') }} ({{ $pctPerempuan }}%)</span>
                </div>
                <div class="w-full h-2.5 bg-rose-500/80 rounded-full overflow-hidden flex">
                    <div class="bg-sky-500 h-full" style="width: {{ $pctLaki }}%"></div>
                </div>
                <p class="mt-2 text-[10px] text-slate-400">Rasio gender pasien periode terpilih</p>
            </div>

            {{-- Rata-rata Usia --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Usia</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-1 tabular-nums">
                            {{ $summary['average_age'] }} <span class="text-sm font-bold text-slate-400">Thn</span>
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--calendar-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Berdasarkan <strong class="text-slate-700 dark:text-slate-200">{{ count($summary['age_groups']) }}</strong> kelompok usia Kemenkes
                </p>
            </div>

            {{-- Status Kedinasan --}}
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kelompok Pasien</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px] font-black">
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">TNI: {{ number_format($summary['type']['tni'], 0, ',', '.') }}</span>
                            <span class="px-2 py-0.5 rounded-md bg-amber-500/10 text-amber-700 dark:text-amber-400 tabular-nums">POLRI: {{ number_format($summary['type']['polri'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--shield-user-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Pasien Umum: <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($summary['type']['umum'], 0, ',', '.') }}</strong>
                </p>
            </div>
        </div>

        {{-- 3. Rincian Kelompok Usia & Gender Strip --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex items-center justify-between mb-3.5">
                <div class="flex items-center gap-2">
                    <span class="icon-[solar--chart-2-bold-duotone] text-emerald-600 dark:text-emerald-400 text-lg"></span>
                    <h3 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-white uppercase tracking-wider">Rincian Kelompok Usia &amp; Gender</h3>
                </div>
                <div class="flex items-center gap-3 text-[11px] font-bold">
                    <span class="flex items-center gap-1 text-sky-600 dark:text-sky-400"><span class="w-2 h-2 rounded-full bg-sky-500"></span> Laki-laki</span>
                    <span class="flex items-center gap-1 text-rose-500 dark:text-rose-400"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Perempuan</span>
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
                @foreach ($summary['age_groups'] as $age)
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/70 hover:border-emerald-500/40 transition-colors">
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <span class="text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400 truncate">{{ $age->kelompok ?: 'Lainnya' }}</span>
                        </div>
                        <p class="text-lg font-black text-slate-800 dark:text-white tabular-nums">{{ number_format($age->total, 0, ',', '.') }}</p>
                        <div class="mt-1.5 pt-1.5 border-t border-slate-200/70 dark:border-slate-700 flex items-center justify-between text-[10px] font-bold tabular-nums">
                            <span class="text-sky-600 dark:text-sky-400">L: {{ number_format($age->laki) }}</span>
                            <span class="text-rose-500 dark:text-rose-400">P: {{ number_format($age->perempuan) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- 4. Main Content Area (Grafik vs Dalam Angka) --}}
        @if ($mainView === 'chart')
            <div class="space-y-5">
                {{-- Row 1: Tren Pendaftaran & 10 Provinsi Terbanyak --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center gap-2.5 mb-4">
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <span class="icon-[solar--graph-up-bold-duotone] text-xl"></span>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800 dark:text-white">Tren Pendaftaran Pasien Baru</h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Pertumbuhan registrasi pasien master pada periode terpilih</p>
                            </div>
                        </div>
                        <div class="h-80" wire:ignore wire:key="chart-pat-trend">
                            <x-chart chartId="chartPatTrend" chartType="line"
                                :labels="$summary['charts']['trend']['labels']"
                                :datasets="$summary['charts']['trend']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center gap-2.5 mb-4">
                            <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                                <span class="icon-[solar--map-point-bold-duotone] text-xl"></span>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800 dark:text-white">Top 10 Provinsi Domisili Pasien</h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Distribusi asal wilayah pasien terdaftar</p>
                            </div>
                        </div>
                        <div class="h-80" wire:ignore wire:key="chart-pat-region">
                            <x-chart chartId="chartPatRegion" chartType="bar" barType="y"
                                :labels="$summary['charts']['region']['labels']"
                                :datasets="$summary['charts']['region']['datasets']" />
                        </div>
                    </div>
                </div>

                {{-- Row 2: Demografi Grid --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Sebaran Jenis Kelamin</h4>
                        <div class="h-64 flex items-center justify-center" wire:ignore wire:key="chart-pat-gender">
                            <x-chart chartId="chartPatGender" chartType="doughnut"
                                :labels="$demo['charts']['gender']['labels']"
                                :datasets="$demo['charts']['gender']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Kelompok Usia per Gender</h4>
                        <div class="h-64" wire:ignore wire:key="chart-pat-age">
                            <x-chart chartId="chartPatAge" chartType="bar" barType="x"
                                :labels="$demo['charts']['age']['labels']"
                                :datasets="$demo['charts']['age']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Top 10 Penjamin / Cara Bayar</h4>
                        <div class="h-64" wire:ignore wire:key="chart-pat-paytype">
                            <x-chart chartId="chartPatPayType" chartType="bar" barType="y"
                                :labels="$demo['charts']['pay_type']['labels']"
                                :datasets="$demo['charts']['pay_type']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Sebaran Pendidikan</h4>
                        <div class="h-64" wire:ignore wire:key="chart-pat-education">
                            <x-chart chartId="chartPatEducation" chartType="bar" barType="x"
                                :labels="$demo['charts']['education']['labels']"
                                :datasets="$demo['charts']['education']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Status Pernikahan</h4>
                        <div class="h-64 flex items-center justify-center" wire:ignore wire:key="chart-pat-marital">
                            <x-chart chartId="chartPatMarital" chartType="pie"
                                :labels="$demo['charts']['marital_status']['labels']"
                                :datasets="$demo['charts']['marital_status']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Golongan Darah</h4>
                        <div class="h-64 flex items-center justify-center" wire:ignore wire:key="chart-pat-blood">
                            <x-chart chartId="chartPatBlood" chartType="doughnut"
                                :labels="$demo['charts']['blood_type']['labels']"
                                :datasets="$demo['charts']['blood_type']['datasets']" />
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm md:col-span-2">
                        <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-4">Sebaran Agama</h4>
                        <div class="h-64" wire:ignore wire:key="chart-pat-religion">
                            <x-chart chartId="chartPatReligion" chartType="bar" barType="x"
                                :labels="$demo['charts']['religion']['labels']"
                                :datasets="$demo['charts']['religion']['datasets']" />
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- Tampilan Dalam Angka (Modern Progress Cards Grid) --}}
            @php
                $figureGroups = [
                    [
                        'title' => 'Penjamin / Pembayar',
                        'items' => collect($demo['pay_type'])->map(fn($i) => ['label' => $i->png_jawab ?: '-', 'value' => (int) $i->total])->toArray(),
                    ],
                    [
                        'title' => 'Pendidikan',
                        'items' => collect($demo['education'])->map(fn($i) => ['label' => $i->pnd ?: '-', 'value' => (int) $i->total])->toArray(),
                    ],
                    [
                        'title' => 'Status Pernikahan',
                        'items' => collect($demo['marital_status'])->map(fn($i) => ['label' => $i->stts_nikah ?: '-', 'value' => (int) $i->total])->toArray(),
                    ],
                    [
                        'title' => 'Golongan Darah',
                        'items' => collect($demo['blood_type'])->map(fn($i) => ['label' => $i->gol_darah ?: '-', 'value' => (int) $i->total])->toArray(),
                    ],
                    [
                        'title' => 'Agama',
                        'items' => collect($demo['religion'])->map(fn($i) => ['label' => $i->agama ?: '-', 'value' => (int) $i->total])->toArray(),
                    ],
                    [
                        'title' => 'Top 10 Provinsi',
                        'items' => collect($summary['charts']['region']['labels'])->map(fn($label, $idx) => [
                            'label' => $label ?: '-',
                            'value' => (int) ($summary['charts']['region']['datasets'][0]['data'][$idx] ?? 0),
                        ])->toArray(),
                    ],
                ];
            @endphp

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach ($figureGroups as $group)
                    @php
                        $groupTotal = array_sum(array_column($group['items'], 'value'));
                    @endphp
                    <div class="bg-white dark:bg-slate-900/80 p-5 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between pb-3 mb-3 border-b border-slate-100 dark:border-slate-800">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">{{ $group['title'] }}</h4>
                            <span class="text-[11px] font-bold text-slate-400 tabular-nums">Total: {{ number_format($groupTotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                            @forelse ($group['items'] as $row)
                                @php $pct = $groupTotal > 0 ? round(($row['value'] / $groupTotal) * 100, 1) : 0; @endphp
                                <div>
                                    <div class="flex items-center justify-between text-xs mb-1">
                                        <span class="font-semibold text-slate-700 dark:text-slate-200 truncate pr-2">{{ $row['label'] }}</span>
                                        <span class="font-bold text-slate-800 dark:text-white shrink-0 tabular-nums">
                                            {{ number_format($row['value'], 0, ',', '.') }}
                                            <span class="text-[10px] font-normal text-slate-400">({{ $pct }}%)</span>
                                        </span>
                                    </div>
                                    <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $pct }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400 italic text-center py-4">Tidak ada data pada periode ini.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    @script
        <script>
            Alpine.data('chartComponent', (chartId, chartType, barType, initialLabels, initialDatasets) => {
                let chartInstance = null;
                let updateHandler = null;
                let initTimeout = null;
                let currentData = {
                    labels: JSON.parse(JSON.stringify(initialLabels || [])),
                    datasets: JSON.parse(JSON.stringify(initialDatasets || []))
                };

                const safeDestroy = () => {
                    if (chartInstance) {
                        try {
                            chartInstance.stop();
                            chartInstance.destroy();
                        } catch (e) {}
                        chartInstance = null;
                    }
                };

                return {
                    init() {
                        this.initChart(currentData);

                        updateHandler = (event) => {
                            const payload = JSON.parse(JSON.stringify(event.detail));
                            if (!payload || !payload.labels) return;
                            currentData = payload;
                            this.initChart(payload);
                        };

                        window.addEventListener(`refreshChartData-${chartId}`, updateHandler);
                    },
                    destroy() {
                        if (initTimeout) clearTimeout(initTimeout);
                        if (updateHandler) window.removeEventListener(`refreshChartData-${chartId}`, updateHandler);
                        safeDestroy();
                    },
                    initChart(data) {
                        if (!data || !data.labels) return;
                        if (initTimeout) clearTimeout(initTimeout);

                        initTimeout = setTimeout(() => {
                            const container = this.$refs.chartContainer;
                            if (!container || !container.isConnected) return;

                            let canvas = container.querySelector('canvas');
                            if (!canvas) {
                                canvas = document.createElement('canvas');
                                canvas.id = chartId;
                                canvas.className = 'w-full h-full';
                                container.appendChild(canvas);
                            }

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

                            try {
                                chartInstance = new Chart(canvas, {
                                    type: chartType,
                                    data: {
                                        labels: [...(data.labels || [])],
                                        datasets: (data.datasets || []).map(ds => ({ ...ds }))
                                    },
                                    options: {
                                        scales: chartType === 'doughnut' || chartType === 'pie' ? {} : {
                                            y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor } },
                                            x: { beginAtZero: true, grid: { display: false }, ticks: { color: textColor } },
                                        },
                                        plugins: {
                                            legend: {
                                                labels: { color: textColor, usePointStyle: true, boxWidth: 8, font: { size: 11 } }
                                            }
                                        },
                                        indexAxis: barType,
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        animation: false
                                    }
                                });
                            } catch (e) {
                                console.error(`Chart init error [${chartId}]:`, e);
                            }
                        }, 40);
                    }
                };
            });

            const handleRefresh = (eventName, chartMappings) => {
                Livewire.on(eventName, (eventData) => {
                    try {
                        let payload = null;
                        if (eventData && eventData.charts) {
                            payload = eventData.charts;
                        } else if (Array.isArray(eventData) && eventData[0] && eventData[0].charts) {
                            payload = eventData[0].charts;
                        }
                        if (!payload) return;

                        const cleanCharts = JSON.parse(JSON.stringify(payload));
                        Alpine.nextTick(() => {
                            setTimeout(() => {
                                chartMappings.forEach(mapping => {
                                    const chartData = cleanCharts[mapping.prop];
                                    if (chartData) {
                                        window.dispatchEvent(new CustomEvent(`refreshChartData-${mapping.name}`, { detail: chartData }));
                                    }
                                });
                            }, 100);
                        });
                    } catch (e) {
                        console.error(`Error refreshing ${eventName}:`, e);
                    }
                });
            };

            handleRefresh('refresh-main-charts', [
                { name: 'chartPatTrend', prop: 'trend' },
                { name: 'chartPatRegion', prop: 'region' }
            ]);

            handleRefresh('refresh-demo-charts', [
                { name: 'chartPatGender', prop: 'gender' },
                { name: 'chartPatAge', prop: 'age' },
                { name: 'chartPatPayType', prop: 'pay_type' },
                { name: 'chartPatEducation', prop: 'education' },
                { name: 'chartPatMarital', prop: 'marital_status' },
                { name: 'chartPatBlood', prop: 'blood_type' },
                { name: 'chartPatReligion', prop: 'religion' }
            ]);
        </script>
    @endscript
</x-content>
