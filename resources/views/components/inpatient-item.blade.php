@php
    $p = $patient['pasien']['data'];
    $reg = $patient['pendaftaran'];
    $ranap = $patient['ranap'];
    $pj = $patient['pasien']['penanggungjawab'];
    $isMale = $p['jenis_kelamin'] === 'Laki-laki';
    $isActive = $ranap['status_ranap'] === 'Masa Perawatan';
    $isTni = str_contains(strtoupper($p['jenis_pasien']), 'TNI');
    $isPolri = str_contains(strtoupper($p['jenis_pasien']), 'POLRI');
    $bangsal = $ranap['kamar']['bangsal']['nama_bangsal'] ?? $ranap['kamar']['kode_kamar'];
    $initials = collect(explode(' ', trim($p['nama'])))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-emerald-500/40 transition-all overflow-hidden">
    {{-- Card Top Strip --}}
    <div class="px-4 sm:px-5 py-3 bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-lg font-mono text-[11px] font-black bg-slate-200/70 dark:bg-slate-700 text-slate-800 dark:text-slate-100">
                {{ $reg['no_rawat'] }}
            </span>
            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider {{ $isActive ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                {{ $ranap['status_ranap'] }}
            </span>
            @if ($isTni)
                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase bg-emerald-600 text-white">Pasien Dinas TNI</span>
            @elseif ($isPolri)
                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase bg-amber-500 text-white">Pasien Dinas POLRI</span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
            <span class="px-2.5 py-0.5 rounded-lg bg-sky-500/10 text-sky-700 dark:text-sky-400">
                {{ $bangsal }}
            </span>
            <span class="px-2.5 py-0.5 rounded-lg bg-amber-500/10 text-amber-700 dark:text-amber-400 tabular-nums">
                {{ $ranap['lama_sistem'] }} Hari
            </span>
        </div>
    </div>

    {{-- Card Body --}}
    <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs">
        {{-- Identitas Pasien --}}
        <div class="lg:col-span-4 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $isMale ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                {{ $initials ?: '?' }}
            </div>
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <h4 class="font-black text-sm text-slate-800 dark:text-white truncate">{{ $p['nama'] }}</h4>
                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">RM: {{ $p['no_rekam_medis'] }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-x-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <span class="font-bold {{ $isMale ? 'text-sky-600 dark:text-sky-400' : 'text-rose-500 dark:text-rose-400' }}">{{ $p['jenis_kelamin'] }}</span>
                    <span>&bull;</span>
                    <span>{{ $reg['umur_mendaftar'] }}</span>
                </div>
                <p class="text-[11px] text-slate-400 line-clamp-1">{{ $p['alamat'] }}</p>
            </div>
        </div>

        {{-- DPJP & Waktu Perawatan --}}
        <div class="lg:col-span-3 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4 space-y-1.5">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Dokter DPJP</p>
                <p class="font-bold text-emerald-700 dark:text-emerald-400">{{ $patient['dokter']['nama_dokter'] }}</p>
            </div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400">
                <span class="font-semibold">Masuk:</span> {{ $ranap['waktu_masuk'] }}
                @if ($ranap['status_pulang'] != '-')
                    <br><span class="font-semibold">Keluar:</span> {{ $ranap['waktu_keluar'] }} ({{ $ranap['status_pulang'] }})
                @endif
            </div>
        </div>

        {{-- Diagnosa & ICD --}}
        <div class="lg:col-span-3 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4 space-y-1">
            <p class="text-[10px] font-bold uppercase text-slate-400">Diagnosa &amp; Kode ICD</p>
            <p class="text-[11px] font-semibold text-slate-700 dark:text-slate-200 line-clamp-1">
                Awal: {{ $ranap['diagnosa_awal'] ?: '-' }}
            </p>
            @if ($ranap['icd10'])
                <p class="text-[10px] font-mono text-rose-600 dark:text-rose-400 line-clamp-1">
                    ICD-10: {{ $ranap['icd10']['kd_penyakit'] }} - {{ $ranap['icd10']['nm_penyakit'] }}
                </p>
            @endif
            @if ($ranap['icd9'])
                <p class="text-[10px] font-mono text-indigo-600 dark:text-indigo-400 line-clamp-1">
                    ICD-9: {{ $ranap['icd9']['kode'] }} - {{ $ranap['icd9']['deskripsi_panjang'] }}
                </p>
            @endif
        </div>

        {{-- Penjamin & PJ --}}
        <div class="lg:col-span-2 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4 space-y-1.5">
            <div class="flex flex-wrap items-center gap-1">
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-500/10 text-indigo-700 dark:text-indigo-300">{{ $reg['jenis_bayar'] }}</span>
            </div>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                PJ: <strong class="text-slate-700 dark:text-slate-200">{{ $pj['nama'] ?: '-' }}</strong>
            </p>
        </div>
    </div>
</div>
