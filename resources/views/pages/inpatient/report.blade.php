<x-content>
    <x-breadcrumb title="Laporan Rawat Inap" :items="[['title' => 'Rawat Inap', 'href' => route('inpatient')], ['title' => 'Laporan Rawat Inap']]" />

    <x-export-loading wire:target="exportCsv, exportPdf, exportExcel" />

    {{-- Filter Periode & Ekspor --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative">
                <select wire:model.live="period"
                    class="appearance-none pl-10 pr-12 py-2.5 bg-white border border-stroke rounded-xl dark:bg-boxdark dark:border-strokedark text-sm font-bold focus:border-primary focus:ring-0 cursor-pointer outline-none transition-all shadow-sm">
                    <option value="monthly">Pilih Bulan</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="today">Hari Ini</option>
                    <option value="last_7_days">7 Hari Lalu</option>
                    <option value="last_30_days">30 Hari Lalu</option>
                    <option value="this_week">Minggu Ini</option>
                    <option value="this_year">Tahun Ini</option>
                    <option value="yearly">Pilih Tahun</option>
                    <option value="custom">Rentang Tanggal (Custom)</option>
                </select>
                <div class="absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
                    <span class="icon-[solar--calendar-minimalistic-bold] text-lg"></span>
                </div>
                <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-gray-400">
                    <span class="icon-[solar--alt-arrow-down-bold-duotone] text-lg"></span>
                </div>
            </div>

            @if ($period === 'monthly')
                <div class="flex items-center gap-2">
                    <select wire:model.live="selectedMonth"
                        class="px-4 py-2.5 bg-white border border-stroke rounded-xl dark:bg-boxdark dark:border-strokedark text-sm font-bold focus:border-primary outline-none shadow-sm cursor-pointer">
                        @foreach ($months as $index => $name)
                            <option value="{{ $index }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="selectedYear"
                        class="px-4 py-2.5 bg-white border border-stroke rounded-xl dark:bg-boxdark dark:border-strokedark text-sm font-bold focus:border-primary outline-none shadow-sm cursor-pointer">
                        @foreach ($years as $y)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            @elseif ($period === 'yearly')
                <select wire:model.live="selectedYear"
                    class="px-4 py-2.5 bg-white border border-stroke rounded-xl dark:bg-boxdark dark:border-strokedark text-sm font-bold focus:border-primary outline-none shadow-sm cursor-pointer">
                    @foreach ($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
            @elseif ($period === 'custom')
                <div
                    class="flex items-center gap-2 px-4 py-1.5 bg-white border border-stroke rounded-xl dark:bg-boxdark dark:border-strokedark shadow-sm">
                    <input type="date" wire:model.live="startDate"
                        class="bg-transparent border-none focus:ring-0 text-sm font-bold cursor-pointer text-gray-700 dark:text-white" />
                    <span class="text-gray-300 font-bold">s/d</span>
                    <input type="date" wire:model.live="endDate"
                        class="bg-transparent border-none focus:ring-0 text-sm font-bold cursor-pointer text-gray-700 dark:text-white" />
                </div>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <x-button color="default" icon="i-ph-file-pdf" wire:click="exportPdf" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="exportPdf">Cetak PDF Data</span>
                <span wire:loading wire:target="exportPdf" class="flex items-center gap-1.5">
                    <span class="icon-[solar--restart-linear] animate-spin text-sm"></span>
                    <span>Menyiapkan PDF...</span>
                </span>
            </x-button>
            <x-button color="green" icon="i-ph-file-xls" wire:click="exportExcel">
                Excel
            </x-button>
            <x-button color="primary" icon="i-ph-file-csv" wire:click="exportCsv">
                CSV
            </x-button>
        </div>
    </div>

    {{-- Ringkasan Statistik --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
        {{-- Total Pasien --}}
        <div
            class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm p-4 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 text-primary bg-primary/10">
                <span class="icon-[solar--bed-bold-duotone] text-2xl"></span>
            </div>
            <div>
                <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Total Pasien</p>
                <p class="text-2xl font-black text-gray-800 dark:text-white">
                    {{ number_format($summary['total_pasien'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Masih Dirawat --}}
        <div
            class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm p-4 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 text-amber-600 bg-amber-500/10">
                <span class="icon-[solar--clock-circle-bold-duotone] text-2xl"></span>
            </div>
            <div>
                <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Masih Dirawat</p>
                <p class="text-2xl font-black text-amber-600">
                    {{ number_format($summary['masih_dirawat'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Sudah Pulang / Keluar --}}
        <div
            class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm p-4 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 text-emerald-600 bg-emerald-500/10">
                <span class="icon-[solar--check-circle-bold-duotone] text-2xl"></span>
            </div>
            <div>
                <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Sudah Pulang</p>
                <p class="text-2xl font-black text-emerald-600">
                    {{ number_format($summary['sudah_pulang'], 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Pasien Dinas (TNI / POLRI) --}}
        <div
            class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm p-4 flex flex-col justify-between">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-black text-purple-600 dark:text-purple-400 uppercase tracking-widest">Pasien Dinas</p>
                    <p class="text-2xl font-black text-purple-700 dark:text-purple-300">
                        {{ number_format($summary['total_dinas'] ?? 0, 0, ',', '.') }}
                    </p>
                </div>
                <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 text-purple-600 bg-purple-500/10">
                    <span class="icon-[solar--shield-bold-duotone] text-2xl"></span>
                </div>
            </div>
            <div class="flex items-center gap-2 mt-2 pt-2 border-t border-stroke/60 dark:border-strokedark/60 text-xs font-semibold">
                <span class="text-emerald-600 dark:text-emerald-400 font-bold">{{ number_format($summary['total_tni'] ?? 0, 0, ',', '.') }} TNI</span>
                <span class="text-gray-300 dark:text-gray-600">&bull;</span>
                <span class="text-blue-600 dark:text-blue-400 font-bold">{{ number_format($summary['total_polri'] ?? 0, 0, ',', '.') }} POLRI</span>
            </div>
        </div>

        {{-- Penjamin Terpilih --}}
        <div
            class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm p-4 flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 text-cyan-600 bg-cyan-500/10">
                <span class="icon-[solar--shield-check-bold-duotone] text-2xl"></span>
            </div>
            <div class="overflow-hidden">
                <p class="text-xs font-black text-gray-400 uppercase tracking-widest">Penjamin</p>
                @php
                    $activePayType = collect($payTypes)->firstWhere('value', $payType);
                @endphp
                <p class="text-base font-bold text-gray-800 dark:text-white truncate" title="{{ $activePayType['title'] ?? 'Semua' }}">
                    {{ $activePayType['title'] ?? 'Semua' }}
                </p>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm p-5 space-y-4">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {{-- Pencarian --}}
            <div>
                <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400">
                    Pencarian Pasien
                </label>
                <div class="relative">
                    <input type="text" wire:model.live.debounce.400ms="search"
                        placeholder="No. Rawat, No. RM, atau Nama..."
                        class="w-full pl-10 pr-9 py-2.5 bg-gray-50 dark:bg-meta-4 border border-stroke dark:border-strokedark rounded-xl text-sm font-medium dark:text-white placeholder:text-gray-400 focus:border-primary focus:bg-white dark:focus:bg-boxdark focus:ring-0 outline-none transition-all shadow-sm" />
                    <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                        <span class="icon-[solar--magnifer-bold-duotone] text-lg"></span>
                    </div>
                    @if ($search)
                        <button type="button" wire:click="$set('search', '')"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <span class="icon-[solar--close-circle-bold] text-base"></span>
                        </button>
                    @endif
                </div>
            </div>

            {{-- Penjamin --}}
            <div>
                <x-form.select label="Penjamin" labelClass="block mb-1.5 text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400" block :items="$payTypes" wire:model.live="payType" />
            </div>

            {{-- Status Pulang --}}
            <div>
                <x-form.select label="Status Pulang" labelClass="block mb-1.5 text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400" block :items="$statusPulangOptions" wire:model.live="statusPulang" />
            </div>

            {{-- Bangsal --}}
            <div>
                <x-form.select label="Bangsal" labelClass="block mb-1.5 text-xs font-bold text-gray-500 uppercase tracking-wider dark:text-gray-400" block :items="$wards" wire:model.live="ward" />
            </div>
        </div>

        {{-- Footer Filter Bar: Limit, Toggle Grafik & Reset --}}
        <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-stroke dark:border-strokedark">
            <div class="flex items-center gap-2.5">
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Tampilkan:</span>
                <select wire:model.live="limit"
                    class="px-3 py-1.5 bg-gray-50 dark:bg-meta-4 border border-stroke dark:border-strokedark rounded-lg text-xs font-bold text-gray-700 dark:text-gray-200 focus:border-primary outline-none cursor-pointer shadow-sm">
                    @foreach ($limits as $l)
                        <option value="{{ $l }}">{{ $l }} baris per halaman</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" wire:click="toggleCharts"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $showCharts ? 'text-primary bg-primary/10 hover:bg-primary/20 dark:text-primary dark:bg-primary/10' : 'text-gray-600 bg-gray-100 hover:bg-gray-200 dark:bg-meta-4 dark:text-gray-300' }}">
                    <span class="{{ $showCharts ? 'icon-[solar--eye-closed-bold-duotone]' : 'icon-[solar--chart-bold-duotone]' }} text-sm"></span>
                    <span>{{ $showCharts ? 'Sembunyikan Grafik' : 'Tampilkan Grafik' }}</span>
                </button>
                @if ($search || $payType !== 'BPJ' || $statusPulang !== 'semua' || $ward !== 'semua')
                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold text-red-600 bg-red-50 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20 transition-all cursor-pointer">
                        <span class="icon-[solar--restart-bold-duotone] text-sm"></span>
                        Reset Semua Filter
                    </button>
                @endif
            </div>
        </div>
    </div>

    {{-- Seksi Grafik & Visualisasi Tren Rawat Inap --}}
    @if ($showCharts)
        <div wire:key="inpatient-charts-container"
            wire:ignore.self
            x-data="inpatientReportCharts(@js($this->chartPayload))"
            class="space-y-4 no-print transition-all duration-300">

            {{-- Baris 1: Tren Pasien Masuk Harian (8 col) & Komposisi Penjamin (4 col) --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                {{-- Tren Pasien Masuk Rawat Inap --}}
                <div class="lg:col-span-8 p-4 sm:p-5 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex flex-col justify-between transition hover:shadow-md">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-stroke/70 dark:border-strokedark/70 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <span class="icon-[solar--graph-up-bold-duotone] text-lg"></span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-gray-800 dark:text-white uppercase tracking-wider">Tren Pasien Masuk Rawat Inap</h3>
                                <p class="text-[11px] text-gray-400 font-medium">Fluktuasi harian tanggal masuk pasien & komparasi gender</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-primary/10 text-primary dark:text-primary border border-primary/20">
                            {{ count($this->chartPayload['trend']['labels']) }} Titik Waktu
                        </span>
                    </div>
                    <div class="relative h-[280px] w-full" wire:ignore>
                        <canvas id="chartInpatientTrend"></canvas>
                    </div>
                </div>

                {{-- Proporsi Penjamin / Jenis Bayar --}}
                <div class="lg:col-span-4 p-4 sm:p-5 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex flex-col justify-between transition hover:shadow-md">
                    <div class="flex items-center justify-between pb-3 border-b border-stroke/70 dark:border-strokedark/70 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-blue-500/10 text-blue-600 flex items-center justify-center shrink-0">
                                <span class="icon-[solar--pie-chart-2-bold-duotone] text-lg"></span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-gray-800 dark:text-white uppercase tracking-wider">Proporsi Penjamin</h3>
                                <p class="text-[11px] text-gray-400 font-medium">Distribusi cara bayar & asuransi pasien ranap</p>
                            </div>
                        </div>
                    </div>
                    <div class="relative h-[280px] w-full flex items-center justify-center" wire:ignore>
                        <canvas id="chartInpatientPayer"></canvas>
                    </div>
                </div>
            </div>

            {{-- Baris 2: Top 8 Bangsal (6 col) & Sebaran Kelompok Umur (6 col) --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                {{-- Top 8 Bangsal / Ruangan --}}
                <div class="p-4 sm:p-5 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex flex-col justify-between transition hover:shadow-md">
                    <div class="flex items-center justify-between pb-3 border-b border-stroke/70 dark:border-strokedark/70 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                                <span class="icon-[solar--bed-bold-duotone] text-lg"></span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-gray-800 dark:text-white uppercase tracking-wider">Top 8 Bangsal / Ruangan</h3>
                                <p class="text-[11px] text-gray-400 font-medium">Bangsal dengan volume pasien masuk tertinggi</p>
                            </div>
                        </div>
                    </div>
                    <div class="relative h-[270px] w-full" wire:ignore>
                        <canvas id="chartInpatientWard"></canvas>
                    </div>
                </div>

                {{-- Sebaran Kelompok Umur SIRS & Gender --}}
                <div class="p-4 sm:p-5 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex flex-col justify-between transition hover:shadow-md">
                    <div class="flex items-center justify-between pb-3 border-b border-stroke/70 dark:border-strokedark/70 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-lg bg-indigo-500/10 text-indigo-600 flex items-center justify-center shrink-0">
                                <span class="icon-[solar--users-group-two-rounded-bold-duotone] text-lg"></span>
                            </div>
                            <div>
                                <h3 class="text-xs font-black text-gray-800 dark:text-white uppercase tracking-wider">Sebaran Kelompok Umur (SIRS)</h3>
                                <p class="text-[11px] text-gray-400 font-medium">Perbandingan Laki-laki vs Perempuan per kategori usia</p>
                            </div>
                        </div>
                    </div>
                    <div class="relative h-[270px] w-full" wire:ignore>
                        <canvas id="chartInpatientAge"></canvas>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Segmented Tab Navigation --}}
    <div class="p-1.5 bg-gray-100 dark:bg-meta-4/60 rounded-2xl border border-stroke/50 dark:border-strokedark/50 inline-flex flex-wrap gap-1.5 no-print">
        <button type="button" wire:click="switchTab('daftar_pasien')"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 cursor-pointer {{ $activeTab === 'daftar_pasien' ? 'bg-white dark:bg-boxdark text-primary font-black shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white font-semibold hover:bg-gray-200/50 dark:hover:bg-meta-4' }}">
            <span class="icon-[solar--bed-bold-duotone] text-base {{ $activeTab === 'daftar_pasien' ? 'text-primary' : '' }}"></span>
            <span>Daftar Pasien Rawat Inap</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $activeTab === 'daftar_pasien' ? 'bg-primary/10 text-primary' : 'bg-gray-200 dark:bg-meta-4 text-gray-600 dark:text-gray-300' }}">
                {{ number_format($summary['total_pasien'], 0, ',', '.') }}
            </span>
        </button>

        <button type="button" wire:click="switchTab('penggunaan_kamar')"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 cursor-pointer {{ $activeTab === 'penggunaan_kamar' ? 'bg-white dark:bg-boxdark text-emerald-700 dark:text-emerald-400 font-black shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white font-semibold hover:bg-gray-200/50 dark:hover:bg-meta-4' }}">
            <span class="icon-[solar--hospital-bold-duotone] text-base {{ $activeTab === 'penggunaan_kamar' ? 'text-emerald-600 dark:text-emerald-400' : '' }}"></span>
            <span>Penggunaan Kamar (Counter)</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $activeTab === 'penggunaan_kamar' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : 'bg-gray-200 dark:bg-meta-4 text-gray-600 dark:text-gray-300' }}">
                {{ number_format($this->roomUsageCounter['summary']['total_counter'] ?? 0, 0, ',', '.') }}x
            </span>
        </button>

        <button type="button" wire:click="switchTab('rekap_dinas')"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 cursor-pointer {{ $activeTab === 'rekap_dinas' ? 'bg-white dark:bg-boxdark text-purple-700 dark:text-purple-400 font-black shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white font-semibold hover:bg-gray-200/50 dark:hover:bg-meta-4' }}">
            <span class="icon-[solar--shield-bold-duotone] text-base {{ $activeTab === 'rekap_dinas' ? 'text-purple-600 dark:text-purple-400' : '' }}"></span>
            <span>Rekap Pasien Dinas</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $activeTab === 'rekap_dinas' ? 'bg-purple-500/10 text-purple-700 dark:text-purple-300' : 'bg-gray-200 dark:bg-meta-4 text-gray-600 dark:text-gray-300' }}">
                {{ number_format($this->dinasBreakdown['summary']['total'] ?? 0, 0, ',', '.') }}
            </span>
        </button>

        <button type="button" wire:click="switchTab('rekap_diagnosa')"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs transition-all duration-200 cursor-pointer {{ $activeTab === 'rekap_diagnosa' ? 'bg-white dark:bg-boxdark text-rose-700 dark:text-rose-400 font-black shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white font-semibold hover:bg-gray-200/50 dark:hover:bg-meta-4' }}">
            <span class="icon-[solar--stethoscope-bold-duotone] text-base {{ $activeTab === 'rekap_diagnosa' ? 'text-rose-600 dark:text-rose-400' : '' }}"></span>
            <span>Rekap Diagnosa Pasien</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $activeTab === 'rekap_diagnosa' ? 'bg-rose-500/10 text-rose-700 dark:text-rose-300' : 'bg-gray-200 dark:bg-meta-4 text-gray-600 dark:text-gray-300' }}">
                {{ count($this->diagnosisBreakdown) }}
            </span>
        </button>
    </div>

    {{-- TAB 1: DAFTAR PASIEN RAWAT INAP --}}
    @if ($activeTab === 'daftar_pasien')
        <div class="bg-white dark:bg-boxdark rounded-3xl border border-stroke dark:border-strokedark shadow-sm overflow-hidden">
            {{-- Judul Formal Laporan --}}
            <div class="px-6 pt-6 pb-4 border-b border-stroke dark:border-strokedark text-center">
                <h3 class="text-base font-black text-gray-800 dark:text-white uppercase tracking-widest">
                    Laporan Pasien Rawat Inap
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 font-medium">
                    Periode Tanggal Masuk:
                    <span class="font-bold text-gray-700 dark:text-gray-200">
                        {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }}
                    </span>
                    s/d
                    <span class="font-bold text-gray-700 dark:text-gray-200">
                        {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}
                    </span>
                    &bull; Penjamin:
                    <span class="font-bold text-primary">
                        {{ $activePayType['title'] ?? 'Semua' }}
                    </span>
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-meta-4 text-xs font-black text-gray-500 dark:text-gray-300 uppercase tracking-wider border-b border-stroke dark:border-strokedark">
                            <th class="px-4 py-3.5 text-center w-12">No</th>
                            <th class="px-4 py-3.5 text-left whitespace-nowrap">No. Rawat</th>
                            <th class="px-4 py-3.5 text-left whitespace-nowrap">No. RM</th>
                            <th class="px-4 py-3.5 text-left min-w-[200px]">Nama Pasien</th>
                            <th class="px-4 py-3.5 text-left min-w-[180px]">Bangsal</th>
                            <th class="px-4 py-3.5 text-center whitespace-nowrap">Tgl Masuk</th>
                            <th class="px-4 py-3.5 text-center whitespace-nowrap">Tgl Keluar</th>
                            <th class="px-4 py-3.5 text-left min-w-[150px]">Penjamin</th>
                            <th class="px-4 py-3.5 text-left min-w-[240px]">DPJP Ranap</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stroke dark:divide-strokedark">
                        @forelse ($patients as $index => $patient)
                            @php
                                $isMasihDirawat = ($patient->tgl_keluar == '0000-00-00' || empty($patient->tgl_keluar));
                                $rowNumber = ($patients instanceof \Illuminate\Pagination\LengthAwarePaginator)
                                    ? ($patients->firstItem() + $index)
                                    : ($index + 1);
                            @endphp
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-meta-4/40 transition-colors">
                                <td class="px-4 py-3.5 text-center font-bold text-gray-500 text-xs">
                                    {{ $rowNumber }}
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs font-bold text-primary whitespace-nowrap">
                                    {{ $patient->no_rawat }}
                                </td>
                                <td class="px-4 py-3.5 font-mono text-xs font-semibold text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                    {{ $patient->no_rkm_medis }}
                                </td>
                                <td class="px-4 py-3.5 font-bold text-gray-800 dark:text-white">
                                    {{ $patient->nm_pasien }}
                                </td>
                                <td class="px-4 py-3.5 text-gray-700 dark:text-gray-300 text-xs font-medium">
                                    {{ $patient->nm_bangsal }}
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs font-medium text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($patient->tgl_masuk)->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if ($isMasihDirawat)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Masih Dirawat
                                        </span>
                                    @else
                                        <span class="text-xs font-medium text-gray-600 dark:text-gray-300">
                                            {{ \Carbon\Carbon::parse($patient->tgl_keluar)->format('d/m/Y') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="inline-block px-2 py-0.5 rounded bg-gray-100 dark:bg-meta-4 font-medium">
                                            {{ $patient->png_jawab ?? '-' }}
                                        </span>
                                        @if ($patient->status_dinas === 'TNI')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
                                                TNI
                                            </span>
                                        @elseif ($patient->status_dinas === 'POLRI')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                                POLRI
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-gray-700 dark:text-gray-300">
                                    @if (!empty($patient->dpjp_ranap))
                                        <div class="flex items-center gap-1.5">
                                            <span class="icon-[solar--stethoscope-bold-duotone] text-primary text-sm shrink-0"></span>
                                            <span class="font-medium">{{ $patient->dpjp_ranap }}</span>
                                        </div>
                                    @else
                                        <span class="text-gray-400 italic">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-16 text-center">
                                    <div class="flex flex-col items-center justify-center gap-3">
                                        <span class="icon-[solar--document-text-bold-duotone] text-5xl text-gray-300 dark:text-gray-600"></span>
                                        <p class="text-gray-500 dark:text-gray-400 font-bold text-sm">Tidak ada data pasien rawat inap yang sesuai.</p>
                                        <p class="text-gray-400 text-xs">Coba ubah filter periode, bangsal, atau kata kunci pencarian.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($patients instanceof \Illuminate\Pagination\LengthAwarePaginator && $patients->hasPages())
                <div class="p-4 border-t border-stroke dark:border-strokedark">
                    {{ $patients->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- TAB 2: PENGGUNAAN KAMAR (COUNTER) --}}
    @if ($activeTab === 'penggunaan_kamar')
        @php
            $counterData = $this->roomUsageCounter;
            $counterSummary = $counterData['summary'];
            $roomList = $counterData['rooms'];
            $classList = $counterData['classes'];
            $wardList = $counterData['wards'];
        @endphp

        <div class="space-y-6">
            {{-- Kartu Ringkasan Metrik KPI Penggunaan Kamar --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                {{-- Kapasitas TT Aktif --}}
                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--hospital-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Kapasitas Tempat Tidur</p>
                        <p class="text-2xl font-black text-emerald-700 dark:text-emerald-400">
                            {{ number_format($counterSummary['total_kamar_aktif'], 0, ',', '.') }} <span class="text-xs font-bold text-gray-500">TT</span>
                        </p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mt-0.5">
                            {{ $counterSummary['total_kamar_terpakai'] }} TT terpakai periode ini
                        </p>
                    </div>
                </div>

                {{-- Total Counter Pemakaian --}}
                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-500/10 text-blue-600 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--clipboard-list-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-blue-600 dark:text-blue-400">Frekuensi Pemakaian</p>
                        <p class="text-2xl font-black text-blue-700 dark:text-blue-300">
                            {{ number_format($counterSummary['total_counter'], 0, ',', '.') }} <span class="text-xs font-bold text-gray-500">Kali</span>
                        </p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mt-0.5">
                            {{ number_format($counterSummary['total_pasien_unik'], 0, ',', '.') }} pasien unik terlayani
                        </p>
                    </div>
                </div>

                {{-- Total Hari Rawat --}}
                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-500/10 text-purple-600 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--calendar-mark-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-purple-600 dark:text-purple-400">Total Hari Rawat</p>
                        <p class="text-2xl font-black text-purple-700 dark:text-purple-300">
                            {{ number_format($counterSummary['total_hari_rawat'], 0, ',', '.') }} <span class="text-xs font-bold text-gray-500">Hari</span>
                        </p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mt-0.5">
                            Akumulasi hari rawatan (Bed-Days)
                        </p>
                    </div>
                </div>

                {{-- Rata-rata ALOS Kamar --}}
                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--clock-circle-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <p class="text-[10px] font-black uppercase tracking-wider text-amber-600 dark:text-amber-400">Rata-rata ALOS Kamar</p>
                        <p class="text-2xl font-black text-amber-600">
                            {{ $counterSummary['alos_kamar'] }} <span class="text-xs font-bold text-gray-500">Hari/Episode</span>
                        </p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 font-medium mt-0.5">
                            Durasi rata-rata per pemakaian
                        </p>
                    </div>
                </div>

                {{-- Status Realtime Terisi vs Kosong --}}
                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm flex flex-col justify-between">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-wider text-gray-400">Kamar Terisi Saat Ini</p>
                            <p class="text-2xl font-black text-gray-800 dark:text-white">
                                {{ $counterSummary['realtime_terisi'] }} <span class="text-xs font-bold text-gray-400">/ {{ $counterSummary['total_kamar_aktif'] }}</span>
                            </p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-black bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400">
                            {{ $counterSummary['okupansi_persen'] }}% Okupansi
                        </span>
                    </div>
                    <div class="flex items-center gap-2 mt-2 pt-2 border-t border-stroke/60 dark:border-strokedark/60 text-xs font-semibold">
                        <span class="text-amber-600 font-bold flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            {{ $counterSummary['realtime_terisi'] }} ISI
                        </span>
                        <span class="text-gray-300 dark:text-gray-600">&bull;</span>
                        <span class="text-emerald-600 font-bold flex items-center gap-1">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            {{ $counterSummary['realtime_kosong'] }} KOSONG
                        </span>
                    </div>
                </div>
            </div>

            {{-- Kartu Rekapitulasi per Kelas Perawatan --}}
            <div class="bg-white dark:bg-boxdark rounded-3xl border border-stroke dark:border-strokedark shadow-sm p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-stroke dark:border-strokedark">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-600 flex items-center justify-center shrink-0">
                            <span class="icon-[solar--bed-bold-duotone] text-lg"></span>
                        </div>
                        <div>
                            <h3 class="text-xs font-black text-gray-800 dark:text-white uppercase tracking-wider">Sebaran Penggunaan Kamar per Kelas Perawatan</h3>
                            <p class="text-[11px] text-gray-400 font-medium">Perbandingan frekuensi counter, kapasitas tempat tidur, dan okupansi per kelas</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5">
                    @foreach ($classList as $cls)
                        <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-meta-4/40 border border-stroke/60 dark:border-strokedark/60 flex flex-col justify-between hover:border-emerald-500/40 transition-colors">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <h4 class="text-xs font-black text-gray-800 dark:text-white uppercase tracking-wide">{{ $cls['kelas'] }}</h4>
                                    <span class="text-[10px] font-bold text-gray-400">{{ $cls['total_kamar'] }} Tempat Tidur</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                    {{ $cls['persentase'] }}%
                                </span>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-1 pt-2 border-t border-stroke/50 dark:border-strokedark/50 text-center">
                                <div>
                                    <span class="block text-[10px] font-semibold text-gray-400">Counter</span>
                                    <span class="text-xs font-black text-gray-800 dark:text-white">{{ number_format($cls['counter_pemakaian'], 0, ',', '.') }}x</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-semibold text-gray-400">Hari Rawat</span>
                                    <span class="text-xs font-black text-purple-600 dark:text-purple-400">{{ number_format($cls['total_hari_rawat'], 0, ',', '.') }}h</span>
                                </div>
                                <div>
                                    <span class="block text-[10px] font-semibold text-gray-400">ALOS</span>
                                    <span class="text-xs font-black text-amber-600">{{ $cls['alos'] }}h</span>
                                </div>
                            </div>

                            <div class="mt-2.5 flex items-center justify-between text-[11px] font-medium pt-2 border-t border-stroke/40 dark:border-strokedark/40">
                                <span class="text-gray-500 dark:text-gray-400">Realtime:</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-amber-600 font-bold">{{ $cls['terisi'] }} Terisi</span>
                                    <span class="text-gray-300 dark:text-gray-600">/</span>
                                    <span class="text-emerald-600 font-bold">{{ $cls['kosong'] }} Kosong</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Tabel Rincian Seluruh Kamar (Counter & Metrik) --}}
            <div class="bg-white dark:bg-boxdark rounded-3xl border border-stroke dark:border-strokedark shadow-sm overflow-hidden">
                {{-- Header Tabel & Toolbar Pencarian/Sortir --}}
                <div class="px-6 py-4 border-b border-stroke dark:border-strokedark flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-black text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span>Daftar Penggunaan Kamar / Bed (Counter)</span>
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
                                {{ count($roomList) }} Kamar
                            </span>
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 font-medium">
                            Klik tombol <strong class="text-emerald-600">"Lihat Pasien"</strong> untuk melihat riwayat pasien yang menempati kamar tersebut.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        {{-- Input Pencarian Kamar --}}
                        <div class="relative">
                            <input type="text" wire:model.live.debounce.300ms="roomSearch"
                                placeholder="Cari Kode Kamar / Bangsal..."
                                class="w-56 pl-9 pr-3 py-1.5 bg-gray-50 dark:bg-meta-4 border border-stroke dark:border-strokedark rounded-xl text-xs font-medium dark:text-white placeholder:text-gray-400 focus:border-primary focus:bg-white focus:ring-0 outline-none transition-all shadow-sm" />
                            <div class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none">
                                <span class="icon-[solar--magnifer-bold-duotone] text-sm"></span>
                            </div>
                        </div>

                        {{-- Tombol Ekspor Khusus Tab Kamar --}}
                        <button type="button" wire:click="exportRoomCounterPdf"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-400 transition cursor-pointer">
                            <span class="icon-[solar--file-text-bold-duotone] text-sm"></span>
                            <span>PDF Kamar</span>
                        </button>
                        <button type="button" wire:click="exportRoomCounterExcel"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-600 hover:bg-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-400 transition cursor-pointer">
                            <span class="icon-[solar--document-medicine-bold-duotone] text-sm"></span>
                            <span>Excel Kamar</span>
                        </button>
                    </div>
                </div>

                {{-- Tabel Data --}}
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-meta-4 text-[11px] font-black text-gray-500 dark:text-gray-300 uppercase tracking-wider border-b border-stroke dark:border-strokedark">
                                <th class="px-3.5 py-3 text-center w-12">No</th>
                                <th class="px-3.5 py-3 text-left whitespace-nowrap cursor-pointer hover:text-emerald-600" wire:click="sortByRoom('kamar')">
                                    <div class="flex items-center gap-1">
                                        <span>Kode Kamar</span>
                                        @if ($roomSortBy === 'kamar')
                                            <span class="text-xs">{{ $roomSortDir === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th class="px-3.5 py-3 text-left min-w-[200px] cursor-pointer hover:text-emerald-600" wire:click="sortByRoom('bangsal')">
                                    <div class="flex items-center gap-1">
                                        <span>Bangsal / Ruangan</span>
                                        @if ($roomSortBy === 'bangsal')
                                            <span class="text-xs">{{ $roomSortDir === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap cursor-pointer hover:text-emerald-600" wire:click="sortByRoom('kelas')">
                                    <div class="flex items-center justify-center gap-1">
                                        <span>Kelas</span>
                                        @if ($roomSortBy === 'kelas')
                                            <span class="text-xs">{{ $roomSortDir === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap">Tarif / Hari</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap">Status Saat Ini</th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap cursor-pointer hover:text-emerald-600" wire:click="sortByRoom('counter')">
                                    <div class="flex items-center justify-end gap-1">
                                        <span>Counter Pemakaian</span>
                                        @if ($roomSortBy === 'counter')
                                            <span class="text-xs">{{ $roomSortDir === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap">Pasien Unik</th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap cursor-pointer hover:text-emerald-600" wire:click="sortByRoom('hari_rawat')">
                                    <div class="flex items-center justify-end gap-1">
                                        <span>Hari Rawat</span>
                                        @if ($roomSortBy === 'hari_rawat')
                                            <span class="text-xs">{{ $roomSortDir === 'asc' ? '▲' : '▼' }}</span>
                                        @endif
                                    </div>
                                </th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap">ALOS</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap">Dirawat</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap">Pulang</th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap">Total Biaya Kamar</th>
                                <th class="px-3.5 py-3 text-right whitespace-nowrap">Share (%)</th>
                                <th class="px-3.5 py-3 text-center whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stroke dark:divide-strokedark">
                            @forelse ($roomList as $index => $r)
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-meta-4/40 transition-colors">
                                    <td class="px-3.5 py-3 text-center font-bold text-gray-500">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-3.5 py-3 font-mono font-black text-emerald-700 dark:text-emerald-400 whitespace-nowrap">
                                        {{ $r['kd_kamar'] }}
                                    </td>
                                    <td class="px-3.5 py-3 font-semibold text-gray-800 dark:text-white">
                                        {{ $r['nm_bangsal'] }}
                                    </td>
                                    <td class="px-3.5 py-3 text-center font-bold whitespace-nowrap">
                                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold bg-gray-100 text-gray-700 dark:bg-meta-4 dark:text-gray-300">
                                            {{ $r['kelas'] }}
                                        </span>
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-mono font-medium text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                        Rp {{ number_format($r['trf_kamar'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3 text-center whitespace-nowrap">
                                        @if ($r['status_realtime'] === 'ISI')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                ISI
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                KOSONG
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-black text-emerald-700 dark:text-emerald-400 text-sm whitespace-nowrap">
                                        {{ number_format($r['counter_pemakaian'], 0, ',', '.') }}x
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-bold text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                        {{ number_format($r['total_pasien_unik'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-bold text-purple-700 dark:text-purple-400 whitespace-nowrap">
                                        {{ number_format($r['total_hari_rawat'], 0, ',', '.') }} hr
                                    </td>
                                    <td class="px-3.5 py-3 text-center font-bold text-amber-600 whitespace-nowrap">
                                        {{ $r['alos'] }} hr
                                    </td>
                                    <td class="px-3.5 py-3 text-center font-semibold text-amber-600 whitespace-nowrap">
                                        {{ $r['masih_dirawat'] }}
                                    </td>
                                    <td class="px-3.5 py-3 text-center font-semibold text-emerald-600 whitespace-nowrap">
                                        {{ $r['sudah_pulang'] }}
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-mono font-semibold text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                        Rp {{ number_format($r['total_biaya'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-bold text-gray-800 dark:text-white whitespace-nowrap">
                                        {{ $r['persentase_utilisasi'] }}%
                                    </td>
                                    <td class="px-3.5 py-3 text-center whitespace-nowrap">
                                        <button type="button" wire:click="openRoomDetail('{{ $r['kd_kamar'] }}')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-primary/10 text-primary hover:bg-primary/20 dark:text-primary transition cursor-pointer">
                                            <span class="icon-[solar--eye-bold-duotone] text-xs"></span>
                                            <span>Lihat Pasien</span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="15" class="px-4 py-12 text-center text-gray-400">
                                        <div class="flex flex-col items-center justify-center">
                                            <span class="icon-[solar--inbox-line-linear] text-4xl mb-2 text-gray-300"></span>
                                            <p class="font-bold text-sm">Tidak Ada Data Penggunaan Kamar</p>
                                            <p class="text-xs text-gray-400">Silakan sesuaikan filter periode, bangsal, atau penjamin.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if (count($roomList) > 0)
                            <tfoot>
                                <tr class="bg-gray-100 dark:bg-meta-4 font-black text-gray-800 dark:text-white border-t-2 border-stroke dark:border-strokedark">
                                    <td colspan="6" class="px-3.5 py-3 text-center uppercase tracking-wider">
                                        TOTAL KESELURUHAN ({{ count($roomList) }} Kamar)
                                    </td>
                                    <td class="px-3.5 py-3 text-right text-emerald-700 dark:text-emerald-400 text-sm">
                                        {{ number_format($counterSummary['total_counter'], 0, ',', '.') }}x
                                    </td>
                                    <td class="px-3.5 py-3 text-right">
                                        {{ number_format($counterSummary['total_pasien_unik'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3 text-right text-purple-700 dark:text-purple-400">
                                        {{ number_format($counterSummary['total_hari_rawat'], 0, ',', '.') }} hr
                                    </td>
                                    <td class="px-3.5 py-3 text-center text-amber-600">
                                        {{ $counterSummary['alos_kamar'] }} hr
                                    </td>
                                    <td class="px-3.5 py-3 text-center text-amber-600">
                                        {{ $counterSummary['masih_dirawat'] }}
                                    </td>
                                    <td class="px-3.5 py-3 text-center text-emerald-600">
                                        {{ $counterSummary['sudah_pulang'] }}
                                    </td>
                                    <td class="px-3.5 py-3 text-right font-mono">
                                        Rp {{ number_format($counterSummary['total_biaya'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-3.5 py-3 text-right">100%</td>
                                    <td class="px-3.5 py-3"></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: REKAP PASIEN DINAS (TNI / POLRI) --}}
    @if ($activeTab === 'rekap_dinas')
        @php
            $dinasData = $this->dinasBreakdown;
            $dinasSum = $dinasData['summary'];
        @endphp
        <div class="space-y-6">
            {{-- Kartu Ringkasan Pasien Dinas Ranap --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-purple-600 dark:text-purple-400">Total Pasien Dinas</span>
                    <div class="text-2xl font-black text-purple-700 dark:text-purple-300 mt-1">
                        {{ number_format($dinasSum['total'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-gray-400 font-medium">Rawat Inap</span>
                </div>

                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pasien TNI</span>
                    <div class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">
                        {{ number_format($dinasSum['tni'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-gray-400 font-medium">TNI AD, AL, AU</span>
                </div>

                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-blue-600 dark:text-blue-400">Pasien POLRI</span>
                    <div class="text-2xl font-black text-blue-700 dark:text-blue-300 mt-1">
                        {{ number_format($dinasSum['polri'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-gray-400 font-medium">Kepolisian RI</span>
                </div>

                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-amber-600 dark:text-amber-400">Masih Dirawat</span>
                    <div class="text-2xl font-black text-amber-600 mt-1">
                        {{ number_format($dinasSum['masih_dirawat'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-gray-400 font-medium">Sedang Berada di Kamar</span>
                </div>

                <div class="p-4 bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm">
                    <span class="text-[10px] font-black uppercase tracking-wider text-teal-600 dark:text-teal-400">Sudah Pulang</span>
                    <div class="text-2xl font-black text-teal-600 mt-1">
                        {{ number_format($dinasSum['sudah_pulang'], 0, ',', '.') }}
                    </div>
                    <span class="text-[11px] text-gray-400 font-medium">Keluar / Sembuh</span>
                </div>
            </div>

            {{-- Tabel Sebaran Pasien Dinas per Bangsal --}}
            <div class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-stroke dark:border-strokedark flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-black text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="icon-[solar--bed-bold-duotone] text-purple-600 dark:text-purple-400 text-lg"></span>
                            Sebaran Pasien Dinas per Bangsal / Ruangan
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                            Distribusi pasien rawat inap dinas (TNI & POLRI) di seluruh ruangan perawatan.
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-meta-4/60 text-xs font-black text-gray-500 dark:text-gray-300 uppercase tracking-wider border-b border-stroke dark:border-strokedark">
                                <th class="px-4 py-3.5 text-center w-12">No</th>
                                <th class="px-4 py-3.5 text-left min-w-[200px]">Bangsal / Ruangan</th>
                                <th class="px-4 py-3.5 text-center min-w-[120px]">Total Dinas</th>
                                <th class="px-4 py-3.5 text-center min-w-[120px]">Proporsi</th>
                                <th class="px-4 py-3.5 text-center min-w-[100px]">TNI</th>
                                <th class="px-4 py-3.5 text-center min-w-[100px]">POLRI</th>
                                <th class="px-4 py-3.5 text-center min-w-[120px]">Masih Dirawat</th>
                                <th class="px-4 py-3.5 text-center min-w-[120px]">Sudah Pulang</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stroke dark:divide-strokedark">
                            @forelse ($dinasData['wards'] as $idx => $dw)
                                <tr class="hover:bg-gray-50/80 dark:hover:bg-meta-4/40 transition-colors">
                                    <td class="px-4 py-3.5 text-center font-bold text-gray-500 text-xs">
                                        {{ $idx + 1 }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ $dw['nm_bangsal'] }}</div>
                                        <div class="text-[11px] font-mono text-gray-400">Kode: {{ $dw['kd_bangsal'] }}</div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-black bg-purple-500/10 text-purple-700 dark:text-purple-300">
                                            {{ number_format($dw['total'], 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <div class="w-full max-w-[100px] mx-auto">
                                            <div class="text-right text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">
                                                {{ $dw['percent'] }}%
                                            </div>
                                            <div class="w-full bg-gray-100 dark:bg-meta-4 h-1.5 rounded-full overflow-hidden">
                                                <div class="bg-purple-600 h-full rounded-full" style="width: {{ $dw['percent'] }}%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-bold text-emerald-600 dark:text-emerald-400">
                                        {{ number_format($dw['tni'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-bold text-blue-600 dark:text-blue-400">
                                        {{ number_format($dw['polri'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-semibold text-amber-600">
                                        {{ number_format($dw['masih_dirawat'], 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-semibold text-teal-600">
                                        {{ number_format($dw['sudah_pulang'], 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-gray-500 dark:text-gray-400">
                                        Tidak ada data pasien dinas rawat inap untuk filter yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 2 Kolom: Kategori Personel & Top Satuan TNI --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Kategori Personel --}}
                <div class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-stroke dark:border-strokedark">
                        <h3 class="text-sm font-black text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="icon-[solar--users-group-two-rounded-bold-duotone] text-purple-600 dark:text-purple-400 text-lg"></span>
                            Kategori Personel Dinas Ranap
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-meta-4/60 text-xs font-black text-gray-500 dark:text-gray-300 uppercase tracking-wider border-b border-stroke dark:border-strokedark">
                                    <th class="px-4 py-3 text-left">Kategori</th>
                                    <th class="px-4 py-3 text-center">Total</th>
                                    <th class="px-4 py-3 text-center">Proporsi</th>
                                    <th class="px-4 py-3 text-center">TNI</th>
                                    <th class="px-4 py-3 text-center">POLRI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stroke dark:divide-strokedark">
                                @forelse ($dinasData['categories'] as $cat)
                                    <tr class="hover:bg-gray-50/80 dark:hover:bg-meta-4/40">
                                        <td class="px-4 py-3 font-bold text-gray-800 dark:text-white">{{ $cat['kategori'] }}</td>
                                        <td class="px-4 py-3 text-center font-black text-purple-600">{{ number_format($cat['total'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-center text-xs font-bold text-gray-500">{{ $cat['percent'] }}%</td>
                                        <td class="px-4 py-3 text-center font-semibold text-emerald-600">{{ number_format($cat['tni'], 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-center font-semibold text-blue-600">{{ number_format($cat['polri'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">Tidak ada data.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Top 10 Satuan TNI --}}
                <div class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm overflow-hidden">
                    <div class="px-6 py-5 border-b border-stroke dark:border-strokedark">
                        <h3 class="text-sm font-black text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                            <span class="icon-[solar--flag-bold-duotone] text-emerald-600 dark:text-emerald-400 text-lg"></span>
                            Top Satuan Pasien TNI Rawat Inap
                        </h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-meta-4/60 text-xs font-black text-gray-500 dark:text-gray-300 uppercase tracking-wider border-b border-stroke dark:border-strokedark">
                                    <th class="px-4 py-3 text-center w-12">No</th>
                                    <th class="px-4 py-3 text-left">Nama Kesatuan</th>
                                    <th class="px-4 py-3 text-center">Total Pasien</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stroke dark:divide-strokedark">
                                @forelse ($dinasData['satuan'] as $sIdx => $sat)
                                    <tr class="hover:bg-gray-50/80 dark:hover:bg-meta-4/40">
                                        <td class="px-4 py-3 text-center font-bold text-gray-500 text-xs">{{ $sIdx + 1 }}</td>
                                        <td class="px-4 py-3 font-bold text-gray-800 dark:text-white">{{ data_get($sat, 'nama_satuan') }}</td>
                                        <td class="px-4 py-3 text-center font-black text-emerald-600">{{ number_format(data_get($sat, 'total', 0), 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-4 py-8 text-center text-gray-500">Tidak ada data kesatuan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- TAB 3: REKAP DIAGNOSA PENYAKIT (ICD-10) --}}
    @if ($activeTab === 'rekap_diagnosa')
        <div class="bg-white dark:bg-boxdark rounded-2xl border border-stroke dark:border-strokedark shadow-sm overflow-hidden">
            <div class="px-6 py-5 border-b border-stroke dark:border-strokedark flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-black text-gray-800 dark:text-white uppercase tracking-wider flex items-center gap-2">
                        <span class="icon-[solar--stethoscope-bold-duotone] text-rose-600 dark:text-rose-400 text-lg"></span>
                        Rekapitulasi Top Diagnosa Pasien Rawat Inap (ICD-10)
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Daftar diagnosa penyakit terbanyak tercatat pada SIMRS (Diagnosa Primer & Sekunder)
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold px-3 py-1 rounded-xl bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400 border border-rose-500/20">
                        {{ count($this->diagnosisBreakdown) }} Kode Diagnosa Teratas
                    </span>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-meta-4/60 text-xs font-black text-gray-500 dark:text-gray-300 uppercase tracking-wider border-b border-stroke dark:border-strokedark">
                            <th class="px-4 py-3.5 text-center w-12">No</th>
                            <th class="px-4 py-3.5 text-center w-28">Kode ICD-10</th>
                            <th class="px-4 py-3.5 text-left min-w-[240px]">Nama Penyakit / Diagnosa</th>
                            <th class="px-4 py-3.5 text-center min-w-[120px]">Diagnosa Primer</th>
                            <th class="px-4 py-3.5 text-center min-w-[120px]">Diagnosa Sekunder</th>
                            <th class="px-4 py-3.5 text-center min-w-[120px]">Total Kasus</th>
                            <th class="px-4 py-3.5 text-center min-w-[110px]">Proporsi (%)</th>
                            <th class="px-4 py-3.5 text-center min-w-[130px]">Gender (L / P)</th>
                            <th class="px-4 py-3.5 text-center min-w-[130px]">Status (Baru / Lama)</th>
                            <th class="px-4 py-3.5 text-center min-w-[180px]">Penjamin (BPJS / Umum / Dinas)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stroke dark:divide-strokedark">
                        @php
                            $diagTotalKasus = collect($this->diagnosisBreakdown)->sum('total');
                            $sumPrimer = 0;
                            $sumSekunder = 0;
                            $sumTotal = 0;
                            $sumPria = 0;
                            $sumWanita = 0;
                            $sumBaru = 0;
                            $sumLama = 0;
                            $sumBpjs = 0;
                            $sumUmum = 0;
                            $sumDinas = 0;
                        @endphp
                        @forelse ($this->diagnosisBreakdown as $idx => $diag)
                            @php
                                $sumPrimer += $diag['primer'];
                                $sumSekunder += $diag['sekunder'];
                                $sumTotal += $diag['total'];
                                $sumPria += $diag['pria'];
                                $sumWanita += $diag['wanita'];
                                $sumBaru += $diag['baru'];
                                $sumLama += $diag['lama'];
                                $sumBpjs += $diag['bpjs'];
                                $sumUmum += $diag['umum'];
                                $sumDinas += $diag['dinas'];
                                $proporsi = $diagTotalKasus > 0 ? round(($diag['total'] / $diagTotalKasus) * 100, 1) : 0;
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-meta-4/30 transition-colors">
                                <td class="px-4 py-3.5 text-center text-xs font-semibold text-gray-400">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-black bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400 border border-rose-500/20 font-mono">
                                        {{ $diag['kd_penyakit'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-gray-800 dark:text-white leading-snug">{{ $diag['nm_penyakit'] }}</div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-black bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400">
                                        {{ number_format($diag['primer']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                                        {{ number_format($diag['sekunder']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center font-black text-gray-900 dark:text-white">
                                    {{ number_format($diag['total']) }}
                                </td>
                                <td class="px-4 py-3.5 text-center font-bold text-xs text-gray-500 dark:text-gray-400">
                                    {{ $proporsi }}%
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    <span class="text-blue-600 dark:text-blue-400 font-bold">{{ number_format($diag['pria']) }}</span>
                                    <span class="text-gray-300 dark:text-gray-600 mx-1">/</span>
                                    <span class="text-pink-600 dark:text-pink-400 font-bold">{{ number_format($diag['wanita']) }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold">{{ number_format($diag['baru']) }}</span>
                                    <span class="text-gray-300 dark:text-gray-600 mx-1">/</span>
                                    <span class="text-gray-600 dark:text-gray-300 font-bold">{{ number_format($diag['lama']) }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-bold">{{ number_format($diag['bpjs']) }}</span>
                                    <span class="text-gray-300 dark:text-gray-600 mx-1">/</span>
                                    <span class="text-amber-600 dark:text-amber-400 font-bold">{{ number_format($diag['umum']) }}</span>
                                    <span class="text-gray-300 dark:text-gray-600 mx-1">/</span>
                                    <span class="text-purple-600 dark:text-purple-400 font-bold">{{ number_format($diag['dinas']) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500">
                                    <div class="flex flex-col items-center justify-center gap-2">
                                        <span class="icon-[solar--document-medicine-bold-duotone] text-4xl opacity-50"></span>
                                        <span class="text-sm font-semibold">Tidak ada rekaman diagnosa pasien untuk filter ini</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($this->diagnosisBreakdown) > 0)
                        <tfoot>
                            <tr class="bg-gray-100 dark:bg-meta-4/80 font-black text-gray-800 dark:text-white border-t-2 border-stroke dark:border-strokedark text-xs">
                                <td colspan="3" class="px-4 py-3.5 text-right uppercase tracking-wider">Total Terpilih:</td>
                                <td class="px-4 py-3.5 text-center text-emerald-600 dark:text-emerald-400">{{ number_format($sumPrimer) }}</td>
                                <td class="px-4 py-3.5 text-center text-amber-600 dark:text-amber-400">{{ number_format($sumSekunder) }}</td>
                                <td class="px-4 py-3.5 text-center text-sm font-black">{{ number_format($sumTotal) }}</td>
                                <td class="px-4 py-3.5 text-center">100%</td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="text-blue-600 dark:text-blue-400">{{ number_format($sumPria) }}</span> /
                                    <span class="text-pink-600 dark:text-pink-400">{{ number_format($sumWanita) }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="text-emerald-600 dark:text-emerald-400">{{ number_format($sumBaru) }}</span> /
                                    <span class="text-gray-600 dark:text-gray-300">{{ number_format($sumLama) }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <span class="text-emerald-600 dark:text-emerald-400">{{ number_format($sumBpjs) }}</span> /
                                    <span class="text-amber-600 dark:text-amber-400">{{ number_format($sumUmum) }}</span> /
                                    <span class="text-purple-600 dark:text-purple-400">{{ number_format($sumDinas) }}</span>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    @endif

    {{-- MODAL DETAIL RIWAYAT PASIEN PADA KAMAR --}}
    @if ($showRoomDetailModal)
        <div class="fixed inset-0 z-999999 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-start justify-center p-4 sm:p-6 !mt-0"
            x-data @keydown.escape.window="$wire.closeRoomDetail()">
            <div class="relative w-full max-w-4xl bg-white dark:bg-boxdark rounded-3xl border border-stroke dark:border-strokedark shadow-2xl overflow-hidden !mt-0 my-8">
                {{-- Modal Header --}}
                <div class="px-6 py-4 border-b border-stroke dark:border-strokedark flex items-center justify-between bg-gradient-to-r from-emerald-500/10 via-transparent to-transparent">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-600 flex items-center justify-center shrink-0">
                            <span class="icon-[solar--bed-bold-duotone] text-xl"></span>
                        </div>
                        <div>
                            <h3 class="text-base font-black text-gray-800 dark:text-white uppercase tracking-wide">
                                Riwayat Pasien Kamar: <span class="font-mono text-emerald-600">{{ $selectedRoomCode }}</span>
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 font-medium">
                                {{ $selectedRoomInfo['nm_bangsal'] ?? '-' }} &bull; Kelas: {{ $selectedRoomInfo['kelas'] ?? '-' }} &bull; Tarif: Rp {{ number_format($selectedRoomInfo['trf_kamar'] ?? 0, 0, ',', '.') }}/hari
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeRoomDetail"
                        class="w-9 h-9 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-meta-4 dark:hover:bg-meta-4/80 text-gray-600 dark:text-gray-300 flex items-center justify-center transition cursor-pointer">
                        <span class="icon-[solar--close-circle-bold] text-xl"></span>
                    </button>
                </div>

                {{-- Modal Body: Ringkasan & Tabel Pasien --}}
                <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-meta-4/40 border border-stroke/50 dark:border-strokedark/50">
                            <span class="block text-[10px] font-bold uppercase text-gray-400">Total Kunjungan</span>
                            <span class="text-lg font-black text-emerald-600">{{ count($selectedRoomPatients) }} Kali</span>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-meta-4/40 border border-stroke/50 dark:border-strokedark/50">
                            <span class="block text-[10px] font-bold uppercase text-gray-400">Total Hari Rawat</span>
                            <span class="text-lg font-black text-purple-600">{{ array_sum(array_column($selectedRoomPatients, 'lama')) }} Hari</span>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-meta-4/40 border border-stroke/50 dark:border-strokedark/50">
                            <span class="block text-[10px] font-bold uppercase text-gray-400">Status Saat Ini</span>
                            <span class="text-lg font-black {{ ($selectedRoomInfo['status_realtime'] ?? '') === 'ISI' ? 'text-amber-600' : 'text-emerald-600' }}">
                                {{ $selectedRoomInfo['status_realtime'] ?? '-' }}
                            </span>
                        </div>
                        <div class="p-3 rounded-xl bg-gray-50 dark:bg-meta-4/40 border border-stroke/50 dark:border-strokedark/50">
                            <span class="block text-[10px] font-bold uppercase text-gray-400">Estimasi Biaya Kamar</span>
                            <span class="text-sm font-black text-gray-800 dark:text-white font-mono">
                                Rp {{ number_format(array_sum(array_column($selectedRoomPatients, 'ttl_biaya')), 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="border border-stroke dark:border-strokedark rounded-2xl overflow-hidden">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-meta-4 text-[10px] font-black uppercase text-gray-500 dark:text-gray-300 border-b border-stroke dark:border-strokedark">
                                    <th class="px-3 py-2.5 text-center w-10">No</th>
                                    <th class="px-3 py-2.5 text-left whitespace-nowrap">No. Rawat</th>
                                    <th class="px-3 py-2.5 text-left whitespace-nowrap">No. RM</th>
                                    <th class="px-3 py-2.5 text-left min-w-[150px]">Nama Pasien</th>
                                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Tgl Masuk</th>
                                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Tgl Keluar</th>
                                    <th class="px-3 py-2.5 text-center whitespace-nowrap">Lama</th>
                                    <th class="px-3 py-2.5 text-left whitespace-nowrap">Penjamin</th>
                                    <th class="px-3 py-2.5 text-left min-w-[160px]">DPJP Ranap</th>
                                    <th class="px-3 py-2.5 text-right whitespace-nowrap">Biaya</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stroke dark:divide-strokedark">
                                @forelse ($selectedRoomPatients as $pIdx => $pat)
                                    <tr class="hover:bg-gray-50/60 dark:hover:bg-meta-4/30">
                                        <td class="px-3 py-2.5 text-center font-bold text-gray-400">{{ $pIdx + 1 }}</td>
                                        <td class="px-3 py-2.5 font-mono font-bold text-primary whitespace-nowrap">{{ $pat['no_rawat'] }}</td>
                                        <td class="px-3 py-2.5 font-mono text-gray-600 dark:text-gray-300 whitespace-nowrap">{{ $pat['no_rkm_medis'] }}</td>
                                        <td class="px-3 py-2.5 font-bold text-gray-800 dark:text-white">
                                            {{ $pat['nm_pasien'] }}
                                            <span class="text-[10px] font-normal text-gray-400">({{ $pat['jk'] }})</span>
                                        </td>
                                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                            {{ \Carbon\Carbon::parse($pat['tgl_masuk'])->format('d/m/Y') }}
                                        </td>
                                        <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                            @if ($pat['is_masih_dirawat'])
                                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400">
                                                    Dirawat
                                                </span>
                                            @else
                                                {{ \Carbon\Carbon::parse($pat['tgl_keluar'])->format('d/m/Y') }}
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-center font-bold text-purple-600 whitespace-nowrap">
                                            {{ $pat['lama'] }} hr
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            <span class="text-gray-700 dark:text-gray-300">{{ $pat['png_jawab'] ?? '-' }}</span>
                                            @if ($pat['status_dinas'] === 'TNI')
                                                <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-100 text-emerald-800">TNI</span>
                                            @elseif ($pat['status_dinas'] === 'POLRI')
                                                <span class="ml-1 px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-100 text-blue-800">POLRI</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2.5 text-gray-600 dark:text-gray-300">
                                            {{ $pat['dpjp'] ?: '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 text-right font-mono font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">
                                            Rp {{ number_format($pat['ttl_biaya'], 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="px-4 py-8 text-center text-gray-400">
                                            Tidak ada riwayat pasien untuk kamar ini pada periode terpilih.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-3.5 border-t border-stroke dark:border-strokedark flex items-center justify-end bg-gray-50/50 dark:bg-meta-4/30">
                    <button type="button" wire:click="closeRoomDetail"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-200 dark:bg-meta-4 hover:bg-gray-300 transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif

    <style>
        @media print {
            nav,
            aside,
            header,
            footer,
            .breadcrumb,
            button {
                display: none !important;
            }

            body {
                background: white !important;
                color: black !important;
            }
        }
    </style>

    @script
        <script>
            Alpine.data('inpatientReportCharts', (initialPayload) => ({
                trendChart: null,
                payerChart: null,
                wardChart: null,
                ageChart: null,
                currentData: initialPayload,
                observers: [],
                _updateListener: null,
                init() {
                    this.currentData = initialPayload;
                    this.$nextTick(() => {
                        this.renderAll(this.currentData);
                        this.attachObservers();
                    });

                    this._updateListener = (e) => {
                        const payload = e.detail?.payload || e.detail;
                        if (payload) {
                            this.currentData = payload;
                            this.renderAll(payload);
                        }
                    };
                    window.addEventListener('inpatient-charts-updated', this._updateListener);
                },
                safeDestroy(chart) {
                    if (chart) {
                        try {
                            chart.stop();
                            chart.destroy();
                        } catch (e) {}
                    }
                    return null;
                },
                attachObservers() {
                    const ids = ['chartInpatientTrend', 'chartInpatientPayer', 'chartInpatientWard', 'chartInpatientAge'];
                    ids.forEach(id => {
                        const canvas = document.getElementById(id);
                        if (canvas && canvas.parentElement) {
                            const ro = new ResizeObserver((entries) => {
                                for (let entry of entries) {
                                    if (entry.contentRect.width > 0 && entry.contentRect.height > 0) {
                                        const chartMap = {
                                            'chartInpatientTrend': this.trendChart,
                                            'chartInpatientPayer': this.payerChart,
                                            'chartInpatientWard': this.wardChart,
                                            'chartInpatientAge': this.ageChart,
                                        };
                                        const existing = chartMap[id];
                                        if (existing) {
                                            try { existing.resize(); } catch (e) {}
                                        }
                                    }
                                }
                            });
                            ro.observe(canvas.parentElement);
                            this.observers.push(ro);
                        }
                    });
                },
                destroy() {
                    if (this._updateListener) {
                        window.removeEventListener('inpatient-charts-updated', this._updateListener);
                        this._updateListener = null;
                    }
                    this.observers.forEach(ro => ro.disconnect());
                    this.observers = [];
                    this.destroyAll();
                },
                destroyAll() {
                    this.trendChart = this.safeDestroy(this.trendChart);
                    this.payerChart = this.safeDestroy(this.payerChart);
                    this.wardChart = this.safeDestroy(this.wardChart);
                    this.ageChart = this.safeDestroy(this.ageChart);
                },
                renderAll(data) {
                    if (!data) return;
                    this.destroyAll();
                    const isDark = document.documentElement.classList.contains('dark');
                    const gridColor = isDark ? 'rgba(255, 255, 255, 0.06)' : 'rgba(0, 0, 0, 0.04)';
                    const textColor = isDark ? '#94A3B8' : '#64748B';

                    // 1. Line Chart: Tren Pasien Masuk Rawat Inap
                    const trendCanvas = document.getElementById('chartInpatientTrend');
                    if (trendCanvas && trendCanvas.isConnected && data.trend) {
                        const existingTrend = Chart.getChart(trendCanvas);
                        if (existingTrend) { this.safeDestroy(existingTrend); }
                        const ctx = trendCanvas.getContext('2d');
                        if (ctx) {
                            const gradPrimary = ctx.createLinearGradient(0, 0, 0, 260);
                            gradPrimary.addColorStop(0, 'rgba(59, 130, 246, 0.28)');
                            gradPrimary.addColorStop(1, 'rgba(59, 130, 246, 0.0)');

                            this.trendChart = new Chart(ctx, {
                                type: 'line',
                                data: {
                                    labels: data.trend.labels || [],
                                    datasets: [
                                        {
                                            label: 'Total Pasien',
                                            data: data.trend.total || [],
                                            borderColor: '#3B82F6',
                                            backgroundColor: gradPrimary,
                                            fill: true,
                                            tension: 0.35,
                                            borderWidth: 2.5,
                                            pointRadius: (data.trend.labels || []).length > 25 ? 1 : 3,
                                            pointHoverRadius: 5,
                                            pointBackgroundColor: '#3B82F6',
                                        },
                                        {
                                            label: 'Laki-laki',
                                            data: data.trend.pria || [],
                                            borderColor: '#06B6D4',
                                            backgroundColor: 'transparent',
                                            borderWidth: 1.8,
                                            tension: 0.35,
                                            pointRadius: 0,
                                            pointHoverRadius: 4,
                                        },
                                        {
                                            label: 'Perempuan',
                                            data: data.trend.wanita || [],
                                            borderColor: '#EC4899',
                                            backgroundColor: 'transparent',
                                            borderWidth: 1.8,
                                            tension: 0.35,
                                            pointRadius: 0,
                                            pointHoverRadius: 4,
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    interaction: { mode: 'index', intersect: false },
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            align: 'end',
                                            labels: {
                                                color: textColor,
                                                usePointStyle: true,
                                                pointStyle: 'circle',
                                                padding: 12,
                                                font: { size: 11, weight: '600' }
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: isDark ? '#1E293B' : '#FFFFFF',
                                            titleColor: isDark ? '#F1F5F9' : '#0F172A',
                                            bodyColor: isDark ? '#CBD5E1' : '#334155',
                                            borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                                            borderWidth: 1,
                                            padding: 10,
                                            boxPadding: 4,
                                            usePointStyle: true,
                                            callbacks: {
                                                label: function(context) {
                                                    const val = context.raw || 0;
                                                    return ` ${context.dataset.label}: ${val.toLocaleString('id-ID')} pasien`;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: { color: gridColor },
                                            ticks: { color: textColor, font: { size: 10 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: { color: textColor, font: { size: 10, weight: 'bold' } }
                                        }
                                    }
                                }
                            });
                        }
                    }

                    // 2. Donut Chart: Proporsi Penjamin
                    const payerCanvas = document.getElementById('chartInpatientPayer');
                    if (payerCanvas && payerCanvas.isConnected && data.payer) {
                        const existingPayer = Chart.getChart(payerCanvas);
                        if (existingPayer) { this.safeDestroy(existingPayer); }
                        const ctx = payerCanvas.getContext('2d');
                        if (ctx) {
                            const palette = ['#10B981', '#3B82F6', '#F59E0B', '#8B5CF6', '#EC4899', '#64748B'];
                            this.payerChart = new Chart(ctx, {
                                type: 'doughnut',
                                data: {
                                    labels: data.payer.labels || [],
                                    datasets: [{
                                        data: data.payer.totals || [],
                                        backgroundColor: palette.slice(0, (data.payer.labels || []).length),
                                        borderWidth: 2,
                                        borderColor: isDark ? '#1E293B' : '#FFFFFF',
                                        hoverOffset: 6
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    cutout: '66%',
                                    animation: false,
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'bottom',
                                            labels: {
                                                color: textColor,
                                                usePointStyle: true,
                                                pointStyle: 'circle',
                                                padding: 8,
                                                font: { size: 10, weight: '600' }
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: isDark ? '#1E293B' : '#FFFFFF',
                                            titleColor: isDark ? '#F1F5F9' : '#0F172A',
                                            bodyColor: isDark ? '#CBD5E1' : '#334155',
                                            borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                                            borderWidth: 1,
                                            padding: 10,
                                            callbacks: {
                                                label: function(context) {
                                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                                    const val = context.raw || 0;
                                                    const pct = total > 0 ? ((val / total) * 100).toFixed(1) : 0;
                                                    return ` ${context.label}: ${val.toLocaleString('id-ID')} (${pct}%)`;
                                                }
                                            }
                                        }
                                    }
                                }
                            });
                        }
                    }

                    // 3. Horizontal Bar Chart: Top 8 Bangsal
                    const wardCanvas = document.getElementById('chartInpatientWard');
                    if (wardCanvas && wardCanvas.isConnected && data.ward) {
                        const existingWard = Chart.getChart(wardCanvas);
                        if (existingWard) { this.safeDestroy(existingWard); }
                        const ctx = wardCanvas.getContext('2d');
                        if (ctx) {
                            this.wardChart = new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: data.ward.labels || [],
                                    datasets: [{
                                        label: 'Total Pasien',
                                        data: data.ward.total || [],
                                        backgroundColor: isDark ? 'rgba(245, 158, 11, 0.75)' : 'rgba(245, 158, 11, 0.85)',
                                        borderColor: '#F59E0B',
                                        borderWidth: 1,
                                        borderRadius: 6,
                                        maxBarThickness: 22,
                                    }]
                                },
                                options: {
                                    indexAxis: 'y',
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: {
                                            backgroundColor: isDark ? '#1E293B' : '#FFFFFF',
                                            titleColor: isDark ? '#F1F5F9' : '#0F172A',
                                            bodyColor: isDark ? '#CBD5E1' : '#334155',
                                            borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                                            borderWidth: 1,
                                            padding: 10,
                                            callbacks: {
                                                label: function(context) {
                                                    return ` Total: ${(context.raw || 0).toLocaleString('id-ID')} pasien`;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            beginAtZero: true,
                                            grid: { color: gridColor },
                                            ticks: { color: textColor, font: { size: 10 } }
                                        },
                                        y: {
                                            grid: { display: false },
                                            ticks: { color: textColor, font: { size: 10, weight: 'bold' } }
                                        }
                                    }
                                }
                            });
                        }
                    }

                    // 4. Grouped Bar Chart: Kelompok Umur & Gender (SIRS)
                    const ageCanvas = document.getElementById('chartInpatientAge');
                    if (ageCanvas && ageCanvas.isConnected && data.age) {
                        const existingAge = Chart.getChart(ageCanvas);
                        if (existingAge) { this.safeDestroy(existingAge); }
                        const ctx = ageCanvas.getContext('2d');
                        if (ctx) {
                            this.ageChart = new Chart(ctx, {
                                type: 'bar',
                                data: {
                                    labels: data.age.labels || [],
                                    datasets: [
                                        {
                                            label: 'Laki-laki',
                                            data: data.age.pria || [],
                                            backgroundColor: 'rgba(59, 130, 246, 0.85)',
                                            borderColor: '#3B82F6',
                                            borderWidth: 1,
                                            borderRadius: 5,
                                            maxBarThickness: 16,
                                        },
                                        {
                                            label: 'Perempuan',
                                            data: data.age.wanita || [],
                                            backgroundColor: 'rgba(236, 72, 153, 0.85)',
                                            borderColor: '#EC4899',
                                            borderWidth: 1,
                                            borderRadius: 5,
                                            maxBarThickness: 16,
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            align: 'end',
                                            labels: {
                                                color: textColor,
                                                usePointStyle: true,
                                                pointStyle: 'circle',
                                                padding: 12,
                                                font: { size: 10, weight: '600' }
                                            }
                                        },
                                        tooltip: {
                                            backgroundColor: isDark ? '#1E293B' : '#FFFFFF',
                                            titleColor: isDark ? '#F1F5F9' : '#0F172A',
                                            bodyColor: isDark ? '#CBD5E1' : '#334155',
                                            borderColor: isDark ? 'rgba(255,255,255,0.1)' : 'rgba(0,0,0,0.1)',
                                            borderWidth: 1,
                                            padding: 10,
                                            callbacks: {
                                                label: function(context) {
                                                    return ` ${context.dataset.label}: ${(context.raw || 0).toLocaleString('id-ID')} pasien`;
                                                }
                                            }
                                        }
                                    },
                                    scales: {
                                        y: {
                                            beginAtZero: true,
                                            grid: { color: gridColor },
                                            ticks: { color: textColor, font: { size: 10 } }
                                        },
                                        x: {
                                            grid: { display: false },
                                            ticks: { color: textColor, font: { size: 10, weight: 'bold' } }
                                        }
                                    }
                                }
                            });
                        }
                    }
                }
            }));
        </script>
    @endscript
</x-content>
