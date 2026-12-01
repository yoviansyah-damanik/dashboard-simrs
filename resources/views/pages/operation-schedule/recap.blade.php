<x-content>
    <x-breadcrumb title="Rekap & Analitik Operasi" :items="[['title' => 'Jadwal Operasi'], ['title' => 'Rekap & Analitik']]" />

    @php
        $totalOperasi = $recapData->sum('jumlah_operasi');
        $totalSelesai = $recapData->sum('jumlah_selesai');
        $totalProses = $recapData->sum('jumlah_proses');
        $totalMenunggu = $recapData->sum('jumlah_menunggu');

        $summary = $analytics['summary'];
        $rooms = $analytics['rooms'];
        $peakHours = $analytics['peakHours'];
        $operators = $analytics['operators'];
        $anesthesiaDoctors = $analytics['anesthesia']['doctors'];
        $anesthesiaTypes = $analytics['anesthesia']['types'];

        $durationComp = $analytics['durationComparison'];
        $heatmap = $analytics['heatmap'];
        $financial = $analytics['financial'];
    @endphp

    <div class="space-y-5">
        <!-- Control Toolbar: Switcher, Pencarian, Filter Periode, & Cetak PDF -->
        <div class="p-3 sm:p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm backdrop-blur-md">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3.5">
                <!-- Sisi Kiri: Switcher Tampilan & Pencarian Paket -->
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Pill Switcher (Tabel / Analitik & Grafik / Efisiensi & Finansial) -->
                    <div class="inline-flex flex-wrap p-1 bg-slate-100 dark:bg-slate-800/80 rounded-xl shrink-0">
                        <button type="button" wire:click="$set('mainView', 'list')"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $mainView === 'list' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white' }}">
                            <span class="icon-[solar--list-bold-duotone] text-base"></span>
                            <span>Tabel Paket</span>
                        </button>
                        <button type="button" wire:click="$set('mainView', 'chart')"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $mainView === 'chart' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white' }}">
                            <span class="icon-[solar--chart-bold-duotone] text-base"></span>
                            <span>Analitik & Grafik</span>
                        </button>
                        <button type="button" wire:click="$set('mainView', 'efficiency')"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer {{ $mainView === 'efficiency' ? 'bg-white dark:bg-slate-900 text-emerald-600 dark:text-emerald-400 shadow-sm' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white' }}">
                            <span class="icon-[solar--wallet-money-bold-duotone] text-base"></span>
                            <span>Efisiensi & Finansial</span>
                        </button>
                    </div>

                    <!-- Input Pencarian -->
                    <div class="relative flex-1 sm:w-64 min-w-[190px]">
                        <input type="text" wire:model.live.debounce.300ms="searchPackage"
                            placeholder="Cari nama paket operasi..."
                            class="w-full pl-9 pr-3.5 py-2 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 rounded-xl text-xs sm:text-sm text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all">
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <span class="icon-[solar--magnifer-bold-duotone] text-base"></span>
                        </div>
                    </div>
                </div>

                <!-- Sisi Kanan: Pilihan Periode Waktu & Cetak PDF Data -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="relative">
                        <select wire:model.live="period"
                            class="appearance-none pl-9 pr-8 py-2 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 cursor-pointer outline-none transition-all">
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
                                class="px-3 py-2 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none">
                                @foreach ($months as $index => $name)
                                    <option value="{{ $index }}">{{ $name }}</option>
                                @endforeach
                            </select>
                            <select wire:model.live="selectedYear"
                                class="px-3 py-2 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none">
                                @foreach ($years as $y)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($period === 'yearly')
                        <select wire:model.live="selectedYear"
                            class="px-3 py-2 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-200 focus:border-emerald-500 outline-none">
                            @foreach ($years as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    @elseif($period === 'custom')
                        <div class="flex items-center gap-1.5 px-3 py-1.5 bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700/80 rounded-xl text-xs font-medium">
                            <input type="date" wire:model.live="startDate"
                                class="bg-transparent border-none text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-0 p-0 cursor-pointer" />
                            <span class="text-slate-400 font-bold px-1">&rarr;</span>
                            <input type="date" wire:model.live="endDate"
                                class="bg-transparent border-none text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-0 p-0 cursor-pointer" />
                        </div>
                    @endif

                    <!-- Tombol Cetak PDF Data Resmi (DomPDF) -->
                    <x-button color="default" icon="i-ph-file-pdf" wire:click="exportPdf" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="exportPdf">Cetak PDF Data</span>
                        <span wire:loading wire:target="exportPdf" class="flex items-center gap-1.5">
                            <span class="icon-[solar--restart-linear] animate-spin text-sm"></span>
                            <span>Menyiapkan PDF...</span>
                        </span>
                    </x-button>
                </div>
            </div>
        </div>

        <!-- KPI Summary Cards (4 Cards Grid) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
            <!-- 1. Realisasi Operasi (Ranap vs Ralan Poli vs Ralan IGD) -->
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Realisasi Operasi</p>
                        <h4 class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-1 tracking-tight tabular-nums">
                            {{ number_format($summary['total_realisasi']) }}
                        </h4>
                    </div>
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--stethoscope-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                    <span>Ranap: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($summary['total_ranap']) }}</strong></span>
                    <span>&bull;</span>
                    <span>Poli: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($summary['total_ralan_poli']) }}</strong></span>
                    <span>&bull;</span>
                    <span>IGD: <strong class="text-slate-700 dark:text-slate-200">{{ number_format($summary['total_ralan_igd']) }}</strong></span>
                </div>
            </div>

            <!-- 2. Booking & Status OK -->
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Jadwal Booking OK</p>
                        <h4 class="text-2xl sm:text-3xl font-black text-indigo-600 dark:text-indigo-400 mt-1 tracking-tight tabular-nums">
                            {{ number_format($summary['total_booking']) }}
                        </h4>
                    </div>
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--calendar-mark-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                    <span class="text-emerald-600 dark:text-emerald-400">Selesai: {{ number_format($summary['booking_selesai']) }}</span>
                    <span>&bull;</span>
                    <span class="text-sky-600 dark:text-sky-400">Proses: {{ number_format($summary['booking_proses']) }}</span>
                    <span>&bull;</span>
                    <span class="text-amber-600 dark:text-amber-400">Tunggu: {{ number_format($summary['booking_menunggu']) }}</span>
                </div>
            </div>

            <!-- 3. Kelengkapan Laporan Operasi & Permintaan PA -->
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kelengkapan Laporan</p>
                        <h4 class="text-2xl sm:text-3xl font-black text-sky-600 dark:text-sky-400 mt-1 tracking-tight tabular-nums">
                            {{ number_format($summary['report_compliance_rate'], 1) }}%
                        </h4>
                    </div>
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--document-medicine-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                    <span>{{ number_format($summary['total_laporan']) }} Laporan Terisi</span>
                    <span class="text-violet-600 dark:text-violet-400">PA: {{ number_format($summary['permintaan_pa_ya']) }} ({{ $summary['pa_rate'] }}%)</span>
                </div>
            </div>

            <!-- 4. Rata-rata Durasi Aktual & Jam Sibuk -->
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm relative overflow-hidden group">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Durasi Aktual Rata-rata</p>
                        <h4 class="text-2xl sm:text-3xl font-black text-amber-600 dark:text-amber-400 mt-1 tracking-tight tabular-nums">
                            {{ number_format($summary['avg_actual_minutes'], 0) }} <span class="text-sm font-bold text-slate-400">mnt</span>
                        </h4>
                    </div>
                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--stopwatch-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                    <span>Rencana: {{ number_format($summary['avg_planned_minutes'], 0) }} mnt</span>
                    <span>Puncak: <strong class="text-slate-700 dark:text-slate-200">{{ $peakHours['peak_hour'] }}</strong></span>
                </div>
            </div>
        </div>

        @if ($mainView === 'list')
            <!-- Tampilan Tabel Data Rekap Paket Operasi -->
            <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white">Daftar Paket Tindakan Operasi</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Rincian kuantitas, status tindakan, dan proporsi per paket periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                        {{ $recapData->count() }} Paket
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse min-w-[850px]">
                        <thead>
                            <tr class="bg-slate-50/80 dark:bg-slate-900/90 border-b border-slate-200 dark:border-slate-800">
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Paket Operasi</th>
                                <th class="px-3 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-center">Kategori</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200 text-center bg-emerald-500/5 dark:bg-emerald-500/10">Jumlah</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400 text-center">Selesai</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-sky-600 dark:text-sky-400 text-center">Proses</th>
                                <th class="px-4 py-3 text-[11px] font-bold uppercase tracking-wider text-amber-600 dark:text-amber-400 text-center">Menunggu</th>
                                <th class="px-5 py-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 text-right">Proporsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            @forelse($recapData as $item)
                                @php $percent = $totalOperasi > 0 ? ($item->jumlah_operasi / $totalOperasi) * 100 : 0; @endphp
                                <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors group">
                                    <td class="px-5 py-3.5">
                                        <div class="text-xs sm:text-sm font-bold text-slate-800 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors">
                                            {{ $item->nama_paket }}
                                        </div>
                                        <div class="text-[10px] font-mono text-slate-400 mt-0.5">
                                            Kode: {{ $item->kode_paket }}
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5 text-center">
                                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                            {{ $item->kategori ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 text-center font-black text-xs sm:text-sm text-slate-900 dark:text-white bg-emerald-500/5 dark:bg-emerald-500/10 tabular-nums">
                                        {{ number_format($item->jumlah_operasi) }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-xs font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                        {{ number_format($item->jumlah_selesai) }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-xs font-bold text-sky-600 dark:text-sky-400 tabular-nums">
                                        {{ number_format($item->jumlah_proses) }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-xs font-bold text-amber-600 dark:text-amber-400 tabular-nums">
                                        {{ number_format($item->jumlah_menunggu) }}
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center justify-end gap-2.5">
                                            <div class="w-24 sm:w-28 bg-slate-100 dark:bg-slate-800 h-1.5 rounded-full overflow-hidden">
                                                <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-full rounded-full transition-all duration-500" style="width: {{ $percent }}%"></div>
                                            </div>
                                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300 w-11 text-right tabular-nums">
                                                {{ number_format($percent, 1) }}%
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center justify-center text-slate-400">
                                            <span class="icon-[solar--clipboard-remove-bold-duotone] text-4xl mb-2 text-slate-300 dark:text-slate-600"></span>
                                            <p class="text-sm font-semibold text-slate-600 dark:text-slate-400">Tidak ada data jadwal operasi untuk periode ini.</p>
                                            <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">Coba sesuaikan kata kunci pencarian atau rentang tanggal.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($recapData->isNotEmpty())
                            <tfoot>
                                <tr class="bg-slate-50/90 dark:bg-slate-900/90 border-t-2 border-slate-200 dark:border-slate-800 text-xs font-black">
                                    <td class="px-5 py-3.5 text-slate-800 dark:text-white uppercase tracking-wider" colspan="2">TOTAL KESELURUHAN</td>
                                    <td class="px-4 py-3.5 text-center text-slate-900 dark:text-white bg-emerald-500/10 dark:bg-emerald-500/20 tabular-nums">
                                        {{ number_format($totalOperasi) }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-emerald-700 dark:text-emerald-300 tabular-nums">
                                        {{ number_format($totalSelesai) }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-sky-700 dark:text-sky-300 tabular-nums">
                                        {{ number_format($totalProses) }}
                                    </td>
                                    <td class="px-4 py-3.5 text-center text-amber-700 dark:text-amber-300 tabular-nums">
                                        {{ number_format($totalMenunggu) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right text-slate-700 dark:text-slate-300 tabular-nums">
                                        100%
                                    </td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        @elseif ($mainView === 'chart')
            <!-- Tampilan Analitik & Visualisasi Komprehensif Operasi -->
            <div x-data="operationAnalyticsCharts(@js($chartData))" wire:key="operation-analytics-charts-container" wire:ignore.self class="space-y-5">

                <!-- BARIS 1: Tren Volume Operasi + Funnel Kepatuhan Alur & PA -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2 bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                    <span class="icon-[solar--graph-up-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Tren Volume Operasi (Realisasi vs Booking)</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Granularitas {{ $chartData['trend']['granularity'] === 'monthly' ? 'Bulanan' : 'Harian' }} periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="relative h-72 sm:h-80 w-full" wire:ignore>
                            <canvas x-ref="trendCanvas" class="w-full h-full"></canvas>
                        </div>
                    </div>

                    <!-- Funnel Kepatuhan Alur & Permintaan PA -->
                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2.5 mb-5">
                                <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                                    <span class="icon-[solar--shield-check-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Kepatuhan Alur & Mutu OK</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Booking &rarr; Realisasi &rarr; Laporan Operasi</p>
                                </div>
                            </div>

                            <div class="space-y-4">
                                <!-- Tahap 1: Booking -->
                                <div>
                                    <div class="flex justify-between text-xs font-bold mb-1">
                                        <span class="text-slate-600 dark:text-slate-300">1. Booking Terjadwal</span>
                                        <span class="text-indigo-600 dark:text-indigo-400 tabular-nums">{{ number_format($summary['total_booking']) }}</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-indigo-500 rounded-full" style="width: 100%"></div>
                                    </div>
                                </div>

                                <!-- Tahap 2: Realisasi -->
                                <div>
                                    <div class="flex justify-between text-xs font-bold mb-1">
                                        <span class="text-slate-600 dark:text-slate-300">2. Realisasi Tindakan</span>
                                        <span class="text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($summary['total_realisasi']) }} ({{ $summary['realization_rate'] }}%)</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $summary['realization_rate'] }}%"></div>
                                    </div>
                                </div>

                                <!-- Tahap 3: Kelengkapan Laporan -->
                                <div>
                                    <div class="flex justify-between text-xs font-bold mb-1">
                                        <span class="text-slate-600 dark:text-slate-300">3. Laporan Operasi Terisi</span>
                                        <span class="text-sky-600 dark:text-sky-400 tabular-nums">{{ number_format($summary['total_laporan']) }} ({{ $summary['report_compliance_rate'] }}%)</span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                        <div class="h-full bg-sky-500 rounded-full" style="width: {{ $summary['report_compliance_rate'] }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Permintaan Patologi Anatomi (PA) -->
                        <div class="mt-6 pt-4 border-t border-slate-100 dark:border-slate-800">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2.5">Permintaan Patologi Anatomi (PA)</p>
                            <div class="grid grid-cols-2 gap-2.5">
                                <div class="p-3 rounded-xl bg-violet-500/10 border border-violet-500/20">
                                    <p class="text-[10px] font-bold text-violet-600 dark:text-violet-400 uppercase">PA: Ya</p>
                                    <p class="text-lg font-black text-violet-700 dark:text-violet-300 tabular-nums">{{ number_format($summary['permintaan_pa_ya']) }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $summary['pa_rate'] }}% laporan</p>
                                </div>
                                <div class="p-3 rounded-xl bg-slate-100 dark:bg-slate-800/70 border border-slate-200 dark:border-slate-700">
                                    <p class="text-[10px] font-bold text-slate-500 uppercase">PA: Tidak</p>
                                    <p class="text-lg font-black text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($summary['permintaan_pa_tidak']) }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $summary['total_laporan'] > 0 ? number_format(100 - $summary['pa_rate'], 1) : 0 }}% laporan</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BARIS 2: Utilisasi Ruang OK & Distribusi Jam Sibuk -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <!-- Utilisasi Ruang Kamar Bedah -->
                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                                    <span class="icon-[solar--hospital-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Utilisasi Ruang Kamar Bedah (OK)</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Volume tindakan & total jam pemakaian per ruang</p>
                                </div>
                            </div>
                        </div>

                        <div class="relative h-56 w-full mb-4" wire:ignore>
                            <canvas x-ref="roomsCanvas" class="w-full h-full"></canvas>
                        </div>

                        <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800 pt-3">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="text-[10px] font-bold uppercase text-slate-400">
                                        <th class="py-1.5 text-left">Ruang OK</th>
                                        <th class="py-1.5 text-center">Jumlah</th>
                                        <th class="py-1.5 text-center">Total Jam</th>
                                        <th class="py-1.5 text-right">Share</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                    @forelse ($rooms as $r)
                                        <tr>
                                            <td class="py-1.5 font-semibold text-slate-700 dark:text-slate-200">{{ $r['nama_ruang'] }}</td>
                                            <td class="py-1.5 text-center font-bold text-sky-600 dark:text-sky-400 tabular-nums">{{ number_format($r['total_operasi']) }}</td>
                                            <td class="py-1.5 text-center text-slate-600 dark:text-slate-300 tabular-nums">{{ number_format($r['total_jam'], 1) }} jam</td>
                                            <td class="py-1.5 text-right font-bold text-slate-600 dark:text-slate-300 tabular-nums">{{ $r['share'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="py-3 text-center text-slate-400">Belum ada data ruang OK.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Distribusi Jam Sibuk (Peak Operating Hours) -->
                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                        <span class="icon-[solar--clock-circle-bold-duotone] text-xl"></span>
                                    </div>
                                    <div>
                                        <h4 class="text-sm font-bold text-slate-800 dark:text-white">Distribusi Jam Sibuk Kamar Bedah</h4>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Frekuensi jam mulai operasi (07:00 &ndash; 22:00)</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400 text-[11px] font-bold">
                                    Puncak: {{ $peakHours['peak_hour'] }} ({{ number_format($peakHours['peak_count']) }})
                                </span>
                            </div>
                            <div class="relative h-72 sm:h-80 w-full" wire:ignore>
                                <canvas x-ref="peakHoursCanvas" class="w-full h-full"></canvas>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-3">
                            Membantu identifikasi jam penumpukan jadwal (<em>bottleneck</em>) untuk pemerataan <em>shift</em> tim bedah.
                        </p>
                    </div>
                </div>

                <!-- BARIS 3: Kinerja Top Dokter Operator & Analitik Anestesi -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <!-- Top 10 Dokter Operator (Stacked by Kategori) -->
                    <div class="lg:col-span-2 bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                    <span class="icon-[solar--user-hand-up-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Kinerja Top 10 Dokter Operator</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Realisasi tindakan per dokter berdasarkan kategori pembedahan</p>
                                </div>
                            </div>
                        </div>
                        <div class="relative h-80 sm:h-96 w-full" wire:ignore>
                            <canvas x-ref="operatorsCanvas" class="w-full h-full"></canvas>
                        </div>
                    </div>

                    <!-- Jenis Anestesi & Beban Dokter Anestesi -->
                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2.5 mb-4">
                                <div class="w-9 h-9 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                                    <span class="icon-[solar--syringe-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Jenis & Dokter Anestesi</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Distribusi metode anestesi & beban DPJP anestesi</p>
                                </div>
                            </div>
                            <div class="relative h-48 w-full mb-4" wire:ignore>
                                <canvas x-ref="anesthesiaCanvas" class="w-full h-full"></canvas>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 dark:border-slate-800 pt-3">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">Top Dokter Anestesi</p>
                            <div class="space-y-2 max-h-40 overflow-y-auto pr-1">
                                @forelse ($anesthesiaDoctors as $doc)
                                    <div>
                                        <div class="flex justify-between text-xs mb-0.5">
                                            <span class="font-semibold text-slate-700 dark:text-slate-200 truncate pr-2">{{ $doc['nama_dokter'] }}</span>
                                            <span class="font-bold text-emerald-600 dark:text-emerald-400 shrink-0 tabular-nums">{{ number_format($doc['total_operasi']) }} ({{ $doc['share'] }}%)</span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                                            <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $doc['share'] }}%"></div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400 italic">Belum ada data dokter anestesi pada periode ini.</p>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BARIS 4: Top 10 Paket Operasi & Proporsi per Kategori -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2 bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                    <span class="icon-[solar--chart-square-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Top 10 Paket Operasi Terbanyak</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Berdasarkan volume tindakan terjadwal periode terpilih</p>
                                </div>
                            </div>
                        </div>
                        <div class="relative h-80 sm:h-96 w-full" wire:ignore>
                            <canvas x-ref="packagesCanvas" class="w-full h-full"></canvas>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                    <span class="icon-[solar--pie-chart-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Proporsi per Kategori</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Distribusi kategori pembedahan</p>
                                </div>
                            </div>
                        </div>
                        <div class="relative h-80 sm:h-96 w-full" wire:ignore>
                            <canvas x-ref="categoryCanvas" class="w-full h-full"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        @elseif ($mainView === 'efficiency')
            <!-- TAHAP 2: Efisiensi Waktu (Durasi & Heatmap) & Analitik Finansial Kamar Bedah -->
            <div x-data="operationAnalyticsCharts(@js($chartData))" wire:key="operation-efficiency-charts-container" wire:ignore.self class="space-y-5">

                <!-- Mini KPI Banner Tahap 2 -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
                    <div class="p-4 bg-gradient-to-br from-emerald-500/10 to-teal-500/5 dark:from-emerald-500/15 dark:to-slate-900 rounded-2xl border border-emerald-500/20 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">Total Pendapatan OK</p>
                        <h4 class="text-xl sm:text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">
                            Rp {{ number_format($financial['summary']['total_revenue'], 0, ',', '.') }}
                        </h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Rata-rata: <strong>Rp {{ number_format($financial['summary']['avg_revenue'], 0, ',', '.') }}</strong> / tindakan
                        </p>
                    </div>

                    <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Ketepatan Waktu (On-Time)</p>
                        <h4 class="text-xl sm:text-2xl font-black text-sky-600 dark:text-sky-400 mt-1 tabular-nums">
                            {{ number_format($durationComp['summary']['ontime_rate'], 1) }}%
                        </h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Dari <strong>{{ number_format($durationComp['summary']['total_sample']) }}</strong> sampel durasi valid
                        </p>
                    </div>

                    <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Overrun Rate (Melebihi Jadwal)</p>
                        <h4 class="text-xl sm:text-2xl font-black {{ $durationComp['summary']['overrun_rate'] > 30 ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }} mt-1 tabular-nums">
                            {{ number_format($durationComp['summary']['overrun_rate'], 1) }}%
                        </h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Selisih rata-rata: <strong>{{ $durationComp['summary']['variance'] >= 0 ? '+' : '' }}{{ $durationComp['summary']['variance'] }} mnt</strong>
                        </p>
                    </div>

                    <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Slot Terpadat (Heatmap)</p>
                        <h4 class="text-xl sm:text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1">
                            {{ $heatmap['peak_slot'] }}
                        </h4>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                            Hari tersibuk: <strong>{{ $heatmap['busiest_day'] }}</strong> ({{ number_format($heatmap['busiest_day_count']) }} jadwal)
                        </p>
                    </div>
                </div>

                <!-- BARIS 1: Durasi Rencana vs Aktual + Heatmap Hari x Jam Sibuk -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                    <!-- Durasi Rencana vs Aktual -->
                    <div class="xl:col-span-5 bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2.5 mb-4">
                                <div class="w-9 h-9 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                    <span class="icon-[solar--stopwatch-play-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Durasi Rencana vs Aktual (Menit)</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Komparasi estimasi booking vs realisasi laporan per kategori</p>
                                </div>
                            </div>
                            <div class="relative h-56 w-full mb-4" wire:ignore>
                                <canvas x-ref="durationComparisonCanvas" class="w-full h-full"></canvas>
                            </div>
                        </div>

                        <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800 pt-3">
                            <table class="w-full text-xs">
                                <thead>
                                    <tr class="text-[10px] font-bold uppercase text-slate-400">
                                        <th class="py-1.5 text-left">Kategori</th>
                                        <th class="py-1.5 text-center">Rencana</th>
                                        <th class="py-1.5 text-center">Aktual</th>
                                        <th class="py-1.5 text-center">Variansi</th>
                                        <th class="py-1.5 text-right">Overrun</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                    @forelse ($durationComp['categories'] as $dc)
                                        <tr>
                                            <td class="py-1.5 font-semibold text-slate-700 dark:text-slate-200">{{ $dc['kategori'] }} <span class="text-[10px] text-slate-400">({{ $dc['total_sample'] }})</span></td>
                                            <td class="py-1.5 text-center tabular-nums text-indigo-600 dark:text-indigo-400 font-bold">{{ $dc['avg_planned'] }} m</td>
                                            <td class="py-1.5 text-center tabular-nums text-emerald-600 dark:text-emerald-400 font-bold">{{ $dc['avg_actual'] }} m</td>
                                            <td class="py-1.5 text-center tabular-nums font-bold {{ $dc['variance'] > 0 ? 'text-rose-500' : 'text-emerald-600' }}">
                                                {{ $dc['variance'] > 0 ? '+' : '' }}{{ $dc['variance'] }} m
                                            </td>
                                            <td class="py-1.5 text-right tabular-nums font-bold text-amber-600 dark:text-amber-400">{{ $dc['overrun_rate'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-3 text-center text-slate-400">Belum ada sampel durasi valid pada periode ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Heatmap Hari x Jam Sibuk Kamar Bedah -->
                    <div class="xl:col-span-7 bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                                    <span class="icon-[solar--calendar-date-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Heatmap Kepadatan Jadwal (Hari &times; Jam)</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Intensitas jadwal operasi Senin&ndash;Minggu pukul 07:00&ndash;21:00</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] text-slate-400 font-semibold">
                                <span>Sepi</span>
                                <span class="w-3 h-3 rounded bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700"></span>
                                <span class="w-3 h-3 rounded bg-emerald-200 dark:bg-emerald-900/60"></span>
                                <span class="w-3 h-3 rounded bg-emerald-400 dark:bg-emerald-600"></span>
                                <span class="w-3 h-3 rounded bg-emerald-600 dark:bg-emerald-500"></span>
                                <span class="w-3 h-3 rounded bg-rose-500"></span>
                                <span>Padat</span>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full border-separate border-spacing-1 text-[10px]">
                                <thead>
                                    <tr>
                                        <th class="text-left font-bold text-slate-400 uppercase px-1 py-1 w-16">Hari</th>
                                        @foreach ($heatmap['hours'] as $h)
                                            <th class="text-center font-bold text-slate-400 py-1">{{ $h }}</th>
                                        @endforeach
                                        <th class="text-right font-bold text-slate-500 dark:text-slate-300 uppercase px-1 py-1">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($heatmap['rows'] as $row)
                                        <tr>
                                            <td class="font-bold text-slate-700 dark:text-slate-200 px-1 py-1 whitespace-nowrap">{{ $row['day'] }}</td>
                                            @foreach ($row['cells'] as $cell)
                                                @php
                                                    $cnt = $cell['count'];
                                                    $int = $cell['intensity'];
                                                    if ($cnt === 0) {
                                                        $bg = 'bg-slate-100/80 dark:bg-slate-800/60 text-slate-300 dark:text-slate-600';
                                                    } elseif ($int >= 0.8) {
                                                        $bg = 'bg-rose-500 text-white font-black shadow-sm';
                                                    } elseif ($int >= 0.55) {
                                                        $bg = 'bg-emerald-600 text-white font-bold';
                                                    } elseif ($int >= 0.3) {
                                                        $bg = 'bg-emerald-400/90 text-white font-bold';
                                                    } else {
                                                        $bg = 'bg-emerald-200/80 dark:bg-emerald-900/60 text-emerald-900 dark:text-emerald-200 font-semibold';
                                                    }
                                                @endphp
                                                <td title="{{ $row['day'] }} {{ $cell['hour'] }}: {{ $cnt }} jadwal"
                                                    class="text-center py-2 px-1 rounded-md tabular-nums transition-transform hover:scale-105 cursor-default {{ $bg }}">
                                                    {{ $cnt > 0 ? $cnt : '·' }}
                                                </td>
                                            @endforeach
                                            <td class="text-right font-black text-slate-700 dark:text-slate-200 px-1 py-1 tabular-nums">
                                                {{ number_format($row['total']) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- BARIS 2: Tren Pendapatan Kamar Bedah + Komposisi Komponen Biaya -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                    <div class="lg:col-span-2 bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                        <div class="flex items-center gap-2.5 mb-4">
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <span class="icon-[solar--money-bag-bold-duotone] text-xl"></span>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800 dark:text-white">Tren Pendapatan Pelayanan Kamar Bedah</h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    Akumulasi billing komponen operasi ({{ $financial['revenue_trend']['granularity'] === 'monthly' ? 'Bulanan' : 'Harian' }})
                                </p>
                            </div>
                        </div>
                        <div class="relative h-72 sm:h-80 w-full" wire:ignore>
                            <canvas x-ref="revenueTrendCanvas" class="w-full h-full"></canvas>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between">
                        <div>
                            <div class="flex items-center gap-2.5 mb-4">
                                <div class="w-9 h-9 rounded-xl bg-violet-500/10 text-violet-600 dark:text-violet-400 flex items-center justify-center">
                                    <span class="icon-[solar--pie-chart-2-bold-duotone] text-xl"></span>
                                </div>
                                <div>
                                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">Komposisi Komponen Biaya</h4>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Struktur kontribusi jasa medis & sarana OK</p>
                                </div>
                            </div>
                            <div class="relative h-44 w-full mb-4" wire:ignore>
                                <canvas x-ref="costComponentsCanvas" class="w-full h-full"></canvas>
                            </div>
                        </div>

                        <div class="space-y-2 border-t border-slate-100 dark:border-slate-800 pt-3 text-xs">
                            @foreach ($financial['components'] as $comp)
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $comp['color'] }}"></span>
                                        <span class="text-slate-600 dark:text-slate-300 truncate">{{ $comp['label'] }}</span>
                                    </div>
                                    <div class="text-right shrink-0 tabular-nums">
                                        <span class="font-bold text-slate-800 dark:text-white">Rp {{ number_format($comp['amount'], 0, ',', '.') }}</span>
                                        <span class="text-[10px] text-slate-400 ml-1">({{ $comp['share'] }}%)</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <!-- BARIS 3: Pareto Top 10 Paket Penyumbang Pendapatan Terbesar -->
                <div class="bg-white dark:bg-slate-900/80 p-5 sm:p-6 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                <span class="icon-[solar--ranking-bold-duotone] text-xl"></span>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-800 dark:text-white">Pareto Top 10 Paket Operasi Penyumbang Pendapatan Terbesar</h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">Komparasi total billing (batang) terhadap kontribusi kumulatif % (garis)</p>
                            </div>
                        </div>
                    </div>

                    <div class="relative h-72 sm:h-80 w-full mb-5" wire:ignore>
                        <canvas x-ref="topRevenuePackagesCanvas" class="w-full h-full"></canvas>
                    </div>

                    <div class="overflow-x-auto border-t border-slate-100 dark:border-slate-800 pt-3">
                        <table class="w-full text-xs">
                            <thead>
                                <tr class="text-[10px] font-bold uppercase text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                    <th class="py-2 text-center w-8">#</th>
                                    <th class="py-2 text-left">Nama Paket Operasi</th>
                                    <th class="py-2 text-center">Kategori</th>
                                    <th class="py-2 text-center">Volume</th>
                                    <th class="py-2 text-right">Rata-rata / Tindakan</th>
                                    <th class="py-2 text-right">Total Pendapatan</th>
                                    <th class="py-2 text-right">Share</th>
                                    <th class="py-2 text-right">Kumulatif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                                @forelse ($financial['top_packages'] as $idx => $pkg)
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-800/30">
                                        <td class="py-2 text-center font-bold text-slate-400">{{ $idx + 1 }}</td>
                                        <td class="py-2 font-bold text-slate-800 dark:text-white">{{ $pkg['nama_paket'] }}</td>
                                        <td class="py-2 text-center">
                                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[10px] font-bold text-slate-600 dark:text-slate-300">{{ $pkg['kategori'] }}</span>
                                        </td>
                                        <td class="py-2 text-center font-bold tabular-nums text-slate-700 dark:text-slate-200">{{ number_format($pkg['volume']) }}</td>
                                        <td class="py-2 text-right tabular-nums text-slate-500 dark:text-slate-400">Rp {{ number_format($pkg['avg_revenue'], 0, ',', '.') }}</td>
                                        <td class="py-2 text-right font-black tabular-nums text-emerald-600 dark:text-emerald-400">Rp {{ number_format($pkg['total_revenue'], 0, ',', '.') }}</td>
                                        <td class="py-2 text-right font-bold tabular-nums text-slate-600 dark:text-slate-300">{{ $pkg['share'] }}%</td>
                                        <td class="py-2 text-right font-bold tabular-nums text-indigo-600 dark:text-indigo-400">{{ $pkg['cumulative_share'] }}%</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="py-4 text-center text-slate-400">Belum ada data finansial operasi pada periode ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @script
        <script>
            Alpine.data('operationAnalyticsCharts', (initialCharts) => {
                // Simpan instance Chart.js di closure agar tidak ter-proxy oleh Alpine/Livewire
                const instances = {};
                let currentData = JSON.parse(JSON.stringify(initialCharts || {}));
                let livewireCleanup = null;

                const safeDestroy = (key) => {
                    if (instances[key]) {
                        try {
                            instances[key].stop();
                            instances[key].destroy();
                        } catch (e) {}
                        instances[key] = null;
                    }
                };

                const isDark = () =>
                    document.documentElement.classList.contains('dark') ||
                    document.body.classList.contains('dark');

                return {
                    init() {
                        this.$nextTick(() => {
                            this.renderAll();
                        });

                        livewireCleanup = Livewire.on('refresh-recap-charts', (eventData) => {
                            let payload = null;
                            if (eventData && eventData.charts) {
                                payload = eventData.charts;
                            } else if (Array.isArray(eventData) && eventData[0] && eventData[0].charts) {
                                payload = eventData[0].charts;
                            } else if (eventData && typeof eventData === 'object' && !Array.isArray(eventData)) {
                                payload = eventData.charts || Object.values(eventData).find(v => v && v.charts)?.charts;
                            }
                            if (!payload) return;

                            currentData = JSON.parse(JSON.stringify(payload));
                            this.$nextTick(() => {
                                this.renderAll();
                            });
                        });
                    },

                    destroy() {
                        if (typeof livewireCleanup === 'function') {
                            try { livewireCleanup(); } catch (e) {}
                            livewireCleanup = null;
                        }
                        Object.keys(instances).forEach(k => safeDestroy(k));
                    },

                    createChart(key, canvas, config) {
                        if (!canvas || !canvas.isConnected) return;
                        safeDestroy(key);

                        const existing = Chart.getChart(canvas);
                        if (existing) {
                            try {
                                existing.stop();
                                existing.destroy();
                            } catch (e) {}
                        }

                        try {
                            instances[key] = new Chart(canvas, config);
                        } catch (err) {
                            console.error(`Chart init error [${key}]:`, err);
                        }
                    },

                    renderAll() {
                        const dark = isDark();
                        const textColor = dark ? '#94a3b8' : '#64748b';
                        const gridColor = dark ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';

                        const commonLegend = {
                            display: true,
                            position: 'top',
                            labels: { color: textColor, usePointStyle: true, boxWidth: 8, font: { size: 11 } }
                        };

                        // 1. Tren Volume Operasi (Line)
                        if (currentData.trend && this.$refs.trendCanvas) {
                            this.createChart('trend', this.$refs.trendCanvas, {
                                type: 'line',
                                data: {
                                    labels: [...(currentData.trend.labels || [])],
                                    datasets: (currentData.trend.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    interaction: { mode: 'index', intersect: false },
                                    plugins: { legend: commonLegend },
                                    scales: {
                                        x: { grid: { display: false }, ticks: { color: textColor, font: { size: 10 } } },
                                        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } }
                                    }
                                }
                            });
                        }

                        // 2. Utilisasi Ruang OK (Horizontal Bar)
                        if (currentData.rooms && this.$refs.roomsCanvas) {
                            this.createChart('rooms', this.$refs.roomsCanvas, {
                                type: 'bar',
                                data: {
                                    labels: [...(currentData.rooms.labels || [])],
                                    datasets: (currentData.rooms.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    indexAxis: 'y',
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: { legend: { display: false } },
                                    scales: {
                                        x: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
                                        y: { grid: { display: false }, ticks: { color: textColor, font: { size: 11 } } }
                                    }
                                }
                            });
                        }

                        // 3. Jam Sibuk Kamar Bedah (Bar)
                        if (currentData.peakHours && this.$refs.peakHoursCanvas) {
                            this.createChart('peakHours', this.$refs.peakHoursCanvas, {
                                type: 'bar',
                                data: {
                                    labels: [...(currentData.peakHours.labels || [])],
                                    datasets: (currentData.peakHours.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: { legend: { display: false } },
                                    scales: {
                                        x: { grid: { display: false }, ticks: { color: textColor, font: { size: 10 } } },
                                        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } }
                                    }
                                }
                            });
                        }

                        // 4. Top 10 Dokter Operator (Stacked Horizontal Bar)
                        if (currentData.operators && this.$refs.operatorsCanvas) {
                            this.createChart('operators', this.$refs.operatorsCanvas, {
                                type: 'bar',
                                data: {
                                    labels: [...(currentData.operators.labels || [])],
                                    datasets: (currentData.operators.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    indexAxis: 'y',
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: { legend: commonLegend },
                                    scales: {
                                        x: { stacked: true, beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
                                        y: { stacked: true, grid: { display: false }, ticks: { color: textColor, font: { size: 11 } } }
                                    }
                                }
                            });
                        }

                        // 5. Jenis Anestesi (Doughnut)
                        if (currentData.anesthesiaTypes && this.$refs.anesthesiaCanvas) {
                            this.createChart('anesthesiaTypes', this.$refs.anesthesiaCanvas, {
                                type: 'doughnut',
                                data: {
                                    labels: [...(currentData.anesthesiaTypes.labels || [])],
                                    datasets: (currentData.anesthesiaTypes.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    cutout: '62%',
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'right',
                                            labels: { color: textColor, usePointStyle: true, boxWidth: 8, font: { size: 10 } }
                                        }
                                    }
                                }
                            });
                        }

                        // 6. Top 10 Paket Operasi (Horizontal Bar)
                        if (currentData.packages && this.$refs.packagesCanvas) {
                            this.createChart('packages', this.$refs.packagesCanvas, {
                                type: 'bar',
                                data: {
                                    labels: [...(currentData.packages.labels || [])],
                                    datasets: (currentData.packages.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    indexAxis: 'y',
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: { legend: { display: false } },
                                    scales: {
                                        x: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
                                        y: { grid: { display: false }, ticks: { color: textColor, font: { size: 10 } } }
                                    }
                                }
                            });
                        }

                        // 7. Proporsi Kategori (Doughnut)
                        if (currentData.category && this.$refs.categoryCanvas) {
                            this.createChart('category', this.$refs.categoryCanvas, {
                                type: 'doughnut',
                                data: {
                                    labels: [...(currentData.category.labels || [])],
                                    datasets: (currentData.category.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    cutout: '60%',
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'bottom',
                                            labels: { color: textColor, usePointStyle: true, boxWidth: 8, font: { size: 11 } }
                                        }
                                    }
                                }
                            });
                        }

                        // === TAHAP 2 CHARTS (Efisiensi & Finansial) ===
                        const formatRp = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                        const formatRpShort = (val) => {
                            const n = Number(val || 0);
                            if (n >= 1e9) return 'Rp ' + (n / 1e9).toFixed(1) + 'M';
                            if (n >= 1e6) return 'Rp ' + (n / 1e6).toFixed(0) + 'Jt';
                            if (n >= 1e3) return 'Rp ' + (n / 1e3).toFixed(0) + 'Rb';
                            return 'Rp ' + n;
                        };

                        // 8. Durasi Rencana vs Aktual per Kategori (Grouped Bar)
                        if (currentData.durationComparison && this.$refs.durationComparisonCanvas) {
                            this.createChart('durationComparison', this.$refs.durationComparisonCanvas, {
                                type: 'bar',
                                data: {
                                    labels: [...(currentData.durationComparison.labels || [])],
                                    datasets: (currentData.durationComparison.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    plugins: { legend: commonLegend },
                                    scales: {
                                        x: { grid: { display: false }, ticks: { color: textColor, font: { size: 11 } } },
                                        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, callback: (v) => v + ' mnt' } }
                                    }
                                }
                            });
                        }

                        // 9. Tren Pendapatan Kamar Bedah (Area Line)
                        if (currentData.revenueTrend && this.$refs.revenueTrendCanvas) {
                            this.createChart('revenueTrend', this.$refs.revenueTrendCanvas, {
                                type: 'line',
                                data: {
                                    labels: [...(currentData.revenueTrend.labels || [])],
                                    datasets: (currentData.revenueTrend.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    interaction: { mode: 'index', intersect: false },
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: { callbacks: { label: (ctx) => ' Pendapatan: ' + formatRp(ctx.raw) } }
                                    },
                                    scales: {
                                        x: { grid: { display: false }, ticks: { color: textColor, font: { size: 10 } } },
                                        y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, callback: (v) => formatRpShort(v) } }
                                    }
                                }
                            });
                        }

                        // 10. Komposisi Komponen Biaya (Doughnut)
                        if (currentData.costComponents && this.$refs.costComponentsCanvas) {
                            this.createChart('costComponents', this.$refs.costComponentsCanvas, {
                                type: 'doughnut',
                                data: {
                                    labels: [...(currentData.costComponents.labels || [])],
                                    datasets: (currentData.costComponents.datasets || []).map(d => ({ ...d }))
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    cutout: '62%',
                                    plugins: {
                                        legend: { display: false },
                                        tooltip: { callbacks: { label: (ctx) => ' ' + ctx.label + ': ' + formatRp(ctx.raw) } }
                                    }
                                }
                            });
                        }

                        // 11. Pareto Top 10 Paket Penyumbang Pendapatan (Bar + Cumulative Line)
                        if (currentData.topRevenuePackages && this.$refs.topRevenuePackagesCanvas) {
                            const pareto = currentData.topRevenuePackages;
                            this.createChart('topRevenuePackages', this.$refs.topRevenuePackagesCanvas, {
                                type: 'bar',
                                data: {
                                    labels: (pareto.labels || []).map(l => l.length > 26 ? l.substring(0, 26) + '…' : l),
                                    datasets: [
                                        {
                                            type: 'bar',
                                            label: 'Total Pendapatan (Rp)',
                                            data: [...(pareto.revenues || [])],
                                            backgroundColor: '#10b981',
                                            borderRadius: 5,
                                            yAxisID: 'y',
                                            order: 2,
                                        },
                                        {
                                            type: 'line',
                                            label: 'Kumulatif (%)',
                                            data: [...(pareto.cumulative || [])],
                                            borderColor: '#6366f1',
                                            backgroundColor: '#6366f1',
                                            borderWidth: 2.5,
                                            tension: 0.25,
                                            pointRadius: 4,
                                            yAxisID: 'y1',
                                            order: 1,
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    animation: false,
                                    interaction: { mode: 'index', intersect: false },
                                    plugins: {
                                        legend: commonLegend,
                                        tooltip: {
                                            callbacks: {
                                                label: (ctx) => ctx.dataset.yAxisID === 'y1'
                                                    ? ' Kumulatif: ' + ctx.raw + '%'
                                                    : ' Pendapatan: ' + formatRp(ctx.raw)
                                            }
                                        }
                                    },
                                    scales: {
                                        x: { grid: { display: false }, ticks: { color: textColor, font: { size: 10 } } },
                                        y: {
                                            beginAtZero: true,
                                            position: 'left',
                                            grid: { color: gridColor },
                                            ticks: { color: textColor, callback: (v) => formatRpShort(v) }
                                        },
                                        y1: {
                                            beginAtZero: true,
                                            max: 100,
                                            position: 'right',
                                            grid: { drawOnChartArea: false },
                                            ticks: { color: '#6366f1', callback: (v) => v + '%' }
                                        }
                                    }
                                }
                            });
                        }
                    }
                };
            });
        </script>
    @endscript
</x-content>
