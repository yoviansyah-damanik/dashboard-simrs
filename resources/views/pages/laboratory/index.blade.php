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

    {{-- Modal Detail Pemeriksaan, Sampel & Hasil Laboratorium (wajib !mt-0) --}}
    @if ($showDetailModal && $selectedDetail)
        @php
            $hdr = $selectedDetail['header'];
            $smp = $selectedDetail['sample'];
            $res = $selectedDetail['results'];
            $abnCount = $selectedDetail['abnormal_count'];
        @endphp
        <div class="fixed inset-0 z-[100] flex items-start justify-center overflow-y-auto bg-slate-950/70 backdrop-blur-sm p-4 sm:p-6 !mt-0"
            wire:keydown.escape.window="closeDetail">
            <div class="w-full max-w-4xl bg-white dark:bg-slate-900 rounded-3xl border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden !mt-0">
                {{-- Modal Header --}}
                <div class="px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-700 text-white flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center shrink-0">
                            <span class="icon-[solar--test-tube-bold-duotone] text-2xl"></span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm sm:text-base font-black truncate">{{ $hdr['jenis_pemeriksaan'] }}</h3>
                            <p class="text-[11px] text-emerald-100">
                                {{ $hdr['nama_pasien'] }} &bull; RM: {{ $hdr['no_rkm_medis'] }} &bull; No. Rawat: {{ $hdr['no_rawat'] }}
                            </p>
                        </div>
                    </div>
                    <button type="button" wire:click="closeDetail"
                        class="w-8 h-8 rounded-xl bg-white/15 hover:bg-white/25 flex items-center justify-center transition cursor-pointer shrink-0">
                        <span class="icon-[solar--close-circle-bold] text-xl"></span>
                    </button>
                </div>

                {{-- Modal Body --}}
                <div class="p-5 sm:p-6 space-y-5 max-h-[82vh] overflow-y-auto text-xs">
                    {{-- Ringkasan Identitas & Tim Lab --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Pasien &amp; Gender</p>
                            <p class="font-bold text-slate-800 dark:text-white mt-0.5">{{ $hdr['jenis_kelamin'] }}, {{ $hdr['umur'] }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ $hdr['penjamin'] }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Unit &amp; Status</p>
                            <p class="font-bold text-slate-800 dark:text-white mt-0.5">{{ $hdr['status'] }} ({{ $hdr['kategori'] }})</p>
                            <p class="text-[10px] text-slate-500 mt-0.5 truncate">{{ $hdr['unit_asal'] }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Dokter Perujuk</p>
                            <p class="font-bold text-emerald-700 dark:text-emerald-400 mt-0.5 truncate">{{ $hdr['dokter_perujuk'] }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5 truncate">Analis: {{ $hdr['petugas'] }}</p>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700">
                            <p class="text-[10px] font-bold uppercase text-slate-400">Waktu &amp; Biaya</p>
                            <p class="font-bold text-slate-800 dark:text-white mt-0.5">{{ $hdr['tgl_periksa'] }} {{ $hdr['jam'] }}</p>
                            <p class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 mt-0.5">Rp {{ number_format($hdr['biaya'], 0, ',', '.') }}</p>
                        </div>
                    </div>

                    {{-- Informasi Permintaan & Tracking Sampel --}}
                    <div class="p-4 rounded-2xl bg-sky-500/5 dark:bg-sky-500/10 border border-sky-500/20 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="icon-[solar--clock-circle-bold-duotone] text-sky-600 dark:text-sky-400 text-lg"></span>
                                <h4 class="font-bold text-slate-800 dark:text-white uppercase tracking-wider text-[11px]">Tracking Permintaan &amp; Sampel Laboratorium</h4>
                            </div>
                            @if ($smp)
                                <span class="px-2 py-0.5 rounded-md font-mono text-[10px] font-bold bg-sky-500/15 text-sky-700 dark:text-sky-300">
                                    No. Order: {{ $smp['noorder'] }}
                                </span>
                            @endif
                        </div>

                        @if ($smp)
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800">
                                    <p class="text-[10px] font-bold uppercase text-slate-400">1. Permintaan Masuk</p>
                                    <p class="font-black text-slate-800 dark:text-white mt-0.5 tabular-nums">{{ $smp['tgl_permintaan'] }} &bull; {{ $smp['jam_permintaan'] }}</p>
                                </div>
                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800">
                                    <div class="flex justify-between items-center">
                                        <p class="text-[10px] font-bold uppercase text-slate-400">2. Pengambilan Sampel</p>
                                        @if ($smp['tat_sampel'] !== null)
                                            <span class="text-[10px] font-bold text-sky-600 dark:text-sky-400">+{{ $smp['tat_sampel'] }} mnt</span>
                                        @endif
                                    </div>
                                    <p class="font-black text-slate-800 dark:text-white mt-0.5 tabular-nums">{{ $smp['tgl_sampel'] }} &bull; {{ $smp['jam_sampel'] }}</p>
                                </div>
                                <div class="p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/70 dark:border-slate-800">
                                    <div class="flex justify-between items-center">
                                        <p class="text-[10px] font-bold uppercase text-slate-400">3. Hasil Keluar</p>
                                        @if ($smp['tat_total'] !== null)
                                            <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400">TAT: {{ $smp['tat_total'] }} mnt</span>
                                        @endif
                                    </div>
                                    <p class="font-black text-emerald-700 dark:text-emerald-400 mt-0.5 tabular-nums">{{ $smp['tgl_hasil'] }} &bull; {{ $smp['jam_hasil'] }}</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-[11px]">
                                <div>
                                    <span class="font-bold text-slate-400 uppercase text-[10px]">Diagnosa Klinis:</span>
                                    <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $smp['diagnosa_klinis'] }}</p>
                                </div>
                                <div>
                                    <span class="font-bold text-slate-400 uppercase text-[10px]">Informasi Tambahan:</span>
                                    <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $smp['informasi_tambahan'] }}</p>
                                </div>
                            </div>
                        @else
                            <p class="text-xs text-slate-500 dark:text-slate-400 italic">
                                Pemeriksaan ini diinput langsung tanpa data order pada tabel <code>permintaan_lab</code>.
                            </p>
                        @endif
                    </div>

                    {{-- Tabel Hasil Pemeriksaan --}}
                    <div class="rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <div class="px-4 py-3 bg-slate-50 dark:bg-slate-800/60 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                            <h4 class="font-bold text-slate-800 dark:text-white uppercase tracking-wider text-[11px]">
                                Hasil Parameter Pemeriksaan ({{ count($res) }} Item)
                            </h4>
                            @if ($abnCount > 0)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-500/15 text-rose-600 dark:text-rose-400">
                                    {{ $abnCount }} Parameter Abnormal / Kritis
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                                    Semua Normal
                                </span>
                            @endif
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50/70 dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 text-[10px] font-bold uppercase text-slate-400">
                                        <th class="px-4 py-2.5">Parameter Pemeriksaan</th>
                                        <th class="px-3 py-2.5 text-center">Hasil</th>
                                        <th class="px-3 py-2.5 text-center">Satuan</th>
                                        <th class="px-3 py-2.5 text-center">Nilai Rujukan</th>
                                        <th class="px-4 py-2.5 text-center">Status / Flag</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                    @forelse ($res as $row)
                                        @php
                                            $isHigh = $row['flag'] === 'high' || $row['flag'] === 'critical';
                                            $isLow = $row['flag'] === 'low';
                                        @endphp
                                        <tr class="{{ $isHigh ? 'bg-rose-500/5' : ($isLow ? 'bg-amber-500/5' : '') }}">
                                            <td class="px-4 py-2.5 font-semibold text-slate-800 dark:text-slate-100">{{ $row['parameter'] }}</td>
                                            <td class="px-3 py-2.5 text-center font-black tabular-nums {{ $isHigh ? 'text-rose-600 dark:text-rose-400' : ($isLow ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-white') }}">
                                                {{ $row['nilai'] }}
                                            </td>
                                            <td class="px-3 py-2.5 text-center text-slate-500 dark:text-slate-400">{{ $row['satuan'] }}</td>
                                            <td class="px-3 py-2.5 text-center text-slate-500 dark:text-slate-400 font-mono text-[11px]">{{ $row['nilai_rujukan'] }}</td>
                                            <td class="px-4 py-2.5 text-center">
                                                @if ($isHigh)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-rose-500/15 text-rose-600 dark:text-rose-400 uppercase">
                                                        ▲ Tinggi ({{ strtoupper($row['keterangan']) }})
                                                    </span>
                                                @elseif ($isLow)
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-black bg-amber-500/15 text-amber-700 dark:text-amber-400 uppercase">
                                                        ▼ Rendah ({{ strtoupper($row['keterangan']) }})
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                                        Normal
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-slate-400 italic">Belum ada rincian parameter hasil pemeriksaan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-3.5 bg-slate-50 dark:bg-slate-800/60 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between">
                    <span class="text-[11px] text-slate-400">Dokter PJ Lab: <strong class="text-slate-700 dark:text-slate-200">{{ $hdr['dokter_lab'] }}</strong></span>
                    <button type="button" wire:click="closeDetail"
                        class="px-4 py-2 rounded-xl bg-slate-800 dark:bg-slate-700 hover:bg-slate-700 text-white text-xs font-bold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    @endif
</x-content>
