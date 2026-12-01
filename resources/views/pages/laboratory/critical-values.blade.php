<x-content>
    <x-breadcrumb title="Nilai Kritis Laboratorium" :items="[['title' => 'Laboratorium', 'url' => '/laboratorium'], ['title' => 'Nilai Kritis']]" />

    @php
        $totalRecords = $records->total();
    @endphp

    <div class="space-y-5">
        {{-- 1. Executive Header & Quick Actions --}}
        <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-rose-500 to-amber-600 text-white flex items-center justify-center shadow-lg shadow-rose-500/20 shrink-0">
                        <span class="icon-[solar--danger-triangle-bold-duotone] text-2xl"></span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-base sm:text-lg font-black text-slate-800 dark:text-white tracking-tight">
                                Monitoring Nilai Kritis &amp; Hasil Abnormal Laboratorium
                            </h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 tabular-nums">
                                {{ number_format($summary['total_kritis'], 0, ',', '.') }} temuan
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            Pelaporan hasil laboratorium di luar nilai rujukan (High/Low/Kritis) periode {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} &ndash; {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="inline-flex items-center gap-1">
                        <button type="button" wire:click="setQuickDate('today')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 transition cursor-pointer">Hari Ini</button>
                        <button type="button" wire:click="setQuickDate('7_days')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 transition cursor-pointer">7 Hari</button>
                        <button type="button" wire:click="setQuickDate('this_month')" class="px-2.5 py-1.5 rounded-lg text-xs font-bold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-emerald-500/10 hover:text-emerald-600 transition cursor-pointer">Bulan Ini</button>
                    </div>

                    <button type="button" wire:click="exportPdf" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition-all cursor-pointer disabled:opacity-60">
                        <span class="icon-[solar--printer-minimalistic-bold-duotone] text-base"></span>
                        <span wire:loading.remove wire:target="exportPdf">Cetak PDF Data</span>
                        <span wire:loading wire:target="exportPdf">Menyiapkan PDF...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 2. 4 Executive KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Temuan Kritis</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1 tabular-nums">
                            {{ number_format($summary['total_kritis'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                        <span class="icon-[solar--danger-triangle-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Melibatkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($summary['pasien_unik'], 0, ',', '.') }}</strong> pasien unik
                </p>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Tinggi (H / HH / T)</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-rose-600 dark:text-rose-400 mt-1 tabular-nums">
                            {{ number_format($summary['total_tinggi'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center">
                        <span class="icon-[solar--arrow-up-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $summary['total_kritis'] > 0 ? round(($summary['total_tinggi'] / $summary['total_kritis']) * 100, 1) : 0 }}% dari total temuan
                </p>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nilai Rendah (L / LL)</p>
                        <h3 class="text-2xl sm:text-3xl font-black text-amber-600 dark:text-amber-400 mt-1 tabular-nums">
                            {{ number_format($summary['total_rendah'], 0, ',', '.') }}
                        </h3>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                        <span class="icon-[solar--arrow-down-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $summary['total_kritis'] > 0 ? round(($summary['total_rendah'] / $summary['total_kritis']) * 100, 1) : 0 }}% dari total temuan
                </p>
            </div>

            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sebaran Unit Pelayanan</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5 text-[11px] font-black">
                            <span class="px-2 py-0.5 rounded bg-violet-500/10 text-violet-700 dark:text-violet-300 tabular-nums">Ranap: {{ number_format($summary['ranap']) }}</span>
                            <span class="px-2 py-0.5 rounded bg-sky-500/10 text-sky-700 dark:text-sky-300 tabular-nums">Poli: {{ number_format($summary['ralan_poli']) }}</span>
                            <span class="px-2 py-0.5 rounded bg-rose-500/10 text-rose-700 dark:text-rose-300 tabular-nums">IGD: {{ number_format($summary['ralan_igd']) }}</span>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <span class="icon-[solar--hospital-bold-duotone] text-2xl"></span>
                    </div>
                </div>
                <p class="mt-2.5 text-[10px] text-slate-400">Pemisahan Ranap, Ralan Poli, &amp; IGD</p>
            </div>
        </div>

        {{-- 3. Top Parameter Nilai Kritis Strip --}}
        @if (!empty($topParameters))
            <div class="p-4 sm:p-5 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-3">
                    Top Parameter Nilai Kritis / Abnormal Terbanyak
                </h4>
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5">
                    @foreach ($topParameters as $tp)
                        <div class="p-3 rounded-xl bg-rose-500/5 dark:bg-rose-500/10 border border-rose-500/20">
                            <p class="text-[10px] font-bold text-slate-600 dark:text-slate-300 truncate" title="{{ $tp['parameter'] }}">{{ $tp['parameter'] }}</p>
                            <p class="text-lg font-black text-rose-600 dark:text-rose-400 mt-0.5 tabular-nums">{{ number_format($tp['total']) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 4. Filter Bar --}}
        <div class="p-4 bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm space-y-3">
            <div class="flex flex-col xl:flex-row items-stretch xl:items-center gap-3">
                <div class="relative flex-1">
                    <input type="text" wire:model.live.debounce.500ms="search"
                        placeholder="Cari No. RM, Nama Pasien, No. Rawat, atau Nama Parameter (mis. Hemoglobin, Glukosa)..."
                        class="w-full pl-10 pr-9 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs sm:text-sm text-slate-800 dark:text-white placeholder:text-slate-400 focus:border-emerald-500 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-emerald-500/20 outline-none transition-all">
                    <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                        <span class="icon-[solar--magnifer-bold-duotone] text-lg"></span>
                    </div>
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

                    <select wire:model.live="flag"
                        class="px-3 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 outline-none cursor-pointer">
                        <option value="semua" class="dark:bg-slate-900">Semua Flag</option>
                        <option value="high" class="dark:bg-slate-900">Tinggi (H / HH / T)</option>
                        <option value="low" class="dark:bg-slate-900">Rendah (L / LL)</option>
                    </select>

                    <select wire:model.live="status"
                        class="px-3 py-2.5 bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl text-xs font-bold text-slate-700 dark:text-slate-200 outline-none cursor-pointer">
                        @foreach ($statuses as $st)
                            <option value="{{ $st['value'] }}" class="dark:bg-slate-900">{{ $st['title'] }}</option>
                        @endforeach
                    </select>

                    <button type="button" wire:click="resetFilters"
                        class="inline-flex items-center gap-1 px-3 py-2.5 rounded-xl text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-500/10 hover:bg-rose-500/20 transition cursor-pointer">
                        <span class="icon-[solar--restart-bold-duotone] text-sm"></span>
                        <span>Reset</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- 5. Tabel Data Nilai Kritis --}}
        <div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse min-w-[960px]">
                    <thead>
                        <tr class="bg-slate-50/90 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            <th class="px-4 py-3.5 text-center w-12">#</th>
                            <th class="px-4 py-3.5">Waktu &amp; No. Rawat</th>
                            <th class="px-4 py-3.5">Pasien</th>
                            <th class="px-4 py-3.5">Parameter &amp; Pemeriksaan</th>
                            <th class="px-3 py-3.5 text-center">Hasil</th>
                            <th class="px-3 py-3.5 text-center">Nilai Rujukan</th>
                            <th class="px-3 py-3.5 text-center">Flag</th>
                            <th class="px-4 py-3.5">Unit &amp; DPJP</th>
                            <th class="px-4 py-3.5 text-center w-24">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80 text-xs">
                        @forelse ($records as $row)
                            @php
                                $isHigh = $row['flag'] === 'high' || $row['flag'] === 'critical';
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-4 py-3 text-center text-slate-400 tabular-nums">
                                    {{ $records->perPage() * ($records->currentPage() - 1) + $loop->iteration }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 dark:text-white tabular-nums">{{ $row['tgl_periksa'] }} &bull; {{ $row['jam'] }}</div>
                                    <div class="font-mono text-[10px] text-slate-400 mt-0.5">{{ $row['no_rawat'] }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800 dark:text-white">{{ $row['nama_pasien'] }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">RM: {{ $row['no_rkm_medis'] }} &bull; {{ $row['jenis_kelamin'] }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-black text-slate-800 dark:text-white">{{ $row['parameter'] }}</div>
                                    <div class="text-[10px] text-slate-400 truncate max-w-[220px]">{{ $row['jenis_pemeriksaan'] }}</div>
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    <span class="text-sm font-black tabular-nums {{ $isHigh ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400' }}">
                                        {{ $row['nilai'] }}
                                    </span>
                                    <span class="text-[10px] text-slate-400 block">{{ $row['satuan'] }}</span>
                                </td>
                                <td class="px-3 py-3 text-center font-mono text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ $row['nilai_rujukan'] }}
                                </td>
                                <td class="px-3 py-3 text-center whitespace-nowrap">
                                    @if ($isHigh)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-500/15 text-rose-600 dark:text-rose-400 uppercase">
                                            ▲ Tinggi ({{ $row['keterangan'] }})
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-500/15 text-amber-700 dark:text-amber-400 uppercase">
                                            ▼ Rendah ({{ $row['keterangan'] }})
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-black {{ $row['status'] === 'Ranap' ? 'bg-violet-500/15 text-violet-700 dark:text-violet-300' : ($row['is_igd'] ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300' : 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300') }}">
                                            {{ $row['status'] === 'Ralan' && $row['is_igd'] ? 'IGD' : $row['status'] }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-slate-700 dark:text-slate-200 truncate max-w-[140px]">{{ $row['unit'] }}</span>
                                    </div>
                                    <div class="text-[10px] text-emerald-700 dark:text-emerald-400 truncate max-w-[180px] mt-0.5">{{ $row['dokter_perujuk'] }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <button type="button"
                                        wire:click="openDetail('{{ $row['no_rawat'] }}', '{{ $row['kd_jenis_prw'] }}', '{{ $row['tgl_periksa_raw'] }}', '{{ $row['jam'] }}')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-emerald-500/10 hover:bg-emerald-600 text-emerald-700 dark:text-emerald-400 hover:text-white transition cursor-pointer">
                                        <span class="icon-[solar--eye-bold-duotone] text-sm"></span>
                                        <span>Detail</span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                    <span class="icon-[solar--shield-check-bold-duotone] text-5xl text-emerald-400/50 mb-2"></span>
                                    <p class="text-sm font-bold text-slate-600 dark:text-slate-300">Tidak ditemukan nilai kritis pada periode ini</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($records->hasPages() || $totalRecords > 0)
                <div class="px-5 py-3.5 border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-slate-500 dark:text-slate-400">
                        Menampilkan <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($records->firstItem() ?? 0, 0, ',', '.') }}</strong>
                        &ndash; <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($records->lastItem() ?? 0, 0, ',', '.') }}</strong>
                        dari <strong class="text-slate-700 dark:text-slate-200 tabular-nums">{{ number_format($totalRecords, 0, ',', '.') }}</strong> temuan
                    </div>
                    <div>
                        {{ $records->links(data: ['scrollTo' => false]) }}
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Detail Lab (wajib !mt-0) --}}
    @if ($showDetailModal && $selectedDetail)
        @php
            $hdr = $selectedDetail['header'];
            $smp = $selectedDetail['sample'];
            $res = $selectedDetail['results'];
        @endphp
        <div class="fixed inset-0 z-[100] flex items-start justify-center overflow-y-auto bg-slate-950/70 backdrop-blur-sm p-4 sm:p-6 !mt-0"
            wire:keydown.escape.window="closeDetail">
            <div class="w-full max-w-4xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden !mt-0">
                <div class="px-6 py-4 bg-gradient-to-r from-rose-600 to-amber-600 text-white flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-black truncate">{{ $hdr['jenis_pemeriksaan'] }}</h3>
                        <p class="text-[11px] text-rose-100">{{ $hdr['nama_pasien'] }} &bull; RM: {{ $hdr['no_rkm_medis'] }} &bull; {{ $hdr['no_rawat'] }}</p>
                    </div>
                    <button type="button" wire:click="closeDetail"
                        class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center transition cursor-pointer shrink-0">
                        <span class="icon-[solar--close-circle-bold] text-xl"></span>
                    </button>
                </div>

                <div class="p-5 sm:p-6 space-y-4 max-h-[80vh] overflow-y-auto text-xs">
                    @if ($smp)
                        <div class="p-3.5 rounded-xl bg-sky-500/5 border border-sky-500/20 grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div><span class="text-[10px] font-bold uppercase text-slate-400">Permintaan</span><p class="font-bold text-slate-800 dark:text-white">{{ $smp['tgl_permintaan'] }} {{ $smp['jam_permintaan'] }}</p></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-400">Sampel</span><p class="font-bold text-slate-800 dark:text-white">{{ $smp['tgl_sampel'] }} {{ $smp['jam_sampel'] }}</p></div>
                            <div><span class="text-[10px] font-bold uppercase text-slate-400">Hasil Selesai</span><p class="font-bold text-emerald-600 dark:text-emerald-400">{{ $smp['tgl_hasil'] }} {{ $smp['jam_hasil'] }}</p></div>
                        </div>
                    @endif

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-800 text-[10px] font-bold uppercase text-slate-400">
                                    <th class="px-4 py-2.5">Parameter</th>
                                    <th class="px-3 py-2.5 text-center">Hasil</th>
                                    <th class="px-3 py-2.5 text-center">Satuan</th>
                                    <th class="px-3 py-2.5 text-center">Rujukan</th>
                                    <th class="px-3 py-2.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                @foreach ($res as $item)
                                    @php
                                        $ih = $item['flag'] === 'high' || $item['flag'] === 'critical';
                                        $il = $item['flag'] === 'low';
                                    @endphp
                                    <tr class="{{ $ih ? 'bg-rose-500/5' : ($il ? 'bg-amber-500/5' : '') }}">
                                        <td class="px-4 py-2 font-semibold text-slate-800 dark:text-slate-100">{{ $item['parameter'] }}</td>
                                        <td class="px-3 py-2 text-center font-black {{ $ih ? 'text-rose-600' : ($il ? 'text-amber-600' : 'text-slate-800 dark:text-white') }}">{{ $item['nilai'] }}</td>
                                        <td class="px-3 py-2 text-center text-slate-500">{{ $item['satuan'] }}</td>
                                        <td class="px-3 py-2 text-center font-mono text-slate-500">{{ $item['nilai_rujukan'] }}</td>
                                        <td class="px-3 py-2 text-center">
                                            @if ($ih)
                                                <span class="px-2 py-0.5 rounded bg-rose-500/15 text-rose-600 font-black text-[10px]">▲ {{ strtoupper($item['keterangan']) }}</span>
                                            @elseif ($il)
                                                <span class="px-2 py-0.5 rounded bg-amber-500/15 text-amber-700 font-black text-[10px]">▼ {{ strtoupper($item['keterangan']) }}</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 font-bold text-[10px]">Normal</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="px-6 py-3 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex justify-end">
                    <button type="button" wire:click="closeDetail" class="px-4 py-2 rounded-xl bg-slate-800 dark:bg-slate-700 text-white text-xs font-bold cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    @endif
</x-content>
