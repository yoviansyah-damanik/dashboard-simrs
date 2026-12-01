@php
    $pasien = $record['pasien'];
    $layanan = $record['layanan'];
    $dokter = $record['dokter'];
    $isRalan = $layanan['status'] === 'Ralan';
    $isMale = $pasien['jenis_kelamin'] === 'Laki-laki';
    $initials = collect(explode(' ', trim($pasien['nama'])))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div wire:click="openDetail('{{ $layanan['no_rawat'] }}', '{{ $layanan['kode_jenis_perawatan'] }}', '{{ $layanan['tgl_periksa_raw'] }}', '{{ $layanan['jam'] }}')"
    class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-sm hover:border-emerald-500/60 hover:shadow-md transition-all overflow-hidden border-l-4 cursor-pointer group {{ $isRalan ? 'border-l-cyan-500' : 'border-l-violet-500' }}">
    {{-- Card Top Strip --}}
    <div class="px-4 sm:px-5 py-2.5 bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-lg font-mono text-[11px] font-black bg-slate-200/70 dark:bg-slate-700 text-slate-800 dark:text-slate-100">
                {{ $layanan['no_rawat'] }}
            </span>
            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider {{ $isRalan ? 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300' : 'bg-violet-500/15 text-violet-700 dark:text-violet-300' }}">
                {{ $layanan['status'] }}
            </span>
            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-bold bg-indigo-500/10 text-indigo-700 dark:text-indigo-300">
                {{ $layanan['kategori'] }}
            </span>
        </div>

        <div class="flex items-center gap-2 text-xs">
            <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums">
                {{ $layanan['tgl_periksa'] }} &bull; {{ $layanan['jam'] }}
            </span>
            <span class="px-2.5 py-0.5 rounded-lg font-black text-xs bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 tabular-nums">
                Rp {{ number_format($layanan['biaya'], 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Card Body --}}
    <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs items-center">
        {{-- Identitas Pasien --}}
        <div class="lg:col-span-4 flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $isMale ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                {{ $initials ?: '?' }}
            </div>
            <div class="min-w-0">
                <h4 class="font-black text-sm text-slate-800 dark:text-white truncate">{{ $pasien['nama'] }}</h4>
                <div class="flex items-center gap-2 text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                    <span class="font-mono font-bold">RM: {{ $pasien['no_rekam_medis'] }}</span>
                    <span>&bull;</span>
                    <span class="font-semibold {{ $isMale ? 'text-sky-600 dark:text-sky-400' : 'text-rose-500 dark:text-rose-400' }}">{{ $pasien['jenis_kelamin'] }}</span>
                </div>
            </div>
        </div>

        {{-- Jenis Pemeriksaan --}}
        <div class="lg:col-span-5 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4">
            <p class="text-[10px] font-bold uppercase text-slate-400">Jenis Pemeriksaan</p>
            <p class="font-bold text-slate-800 dark:text-slate-100 text-xs sm:text-sm mt-0.5">{{ $layanan['jenis_pemeriksaan'] }}</p>
        </div>

        {{-- Dokter Perujuk & Aksi Detail --}}
        <div class="lg:col-span-3 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4 flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] font-bold uppercase text-slate-400">Dokter Perujuk</p>
                <p class="font-semibold text-emerald-700 dark:text-emerald-400 mt-0.5 truncate">{{ $dokter['nama_dokter'] }}</p>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 group-hover:bg-emerald-600 group-hover:text-white transition-all shrink-0">
                <span class="icon-[solar--document-medicine-bold-duotone] text-sm"></span>
                <span>Detail</span>
            </span>
        </div>
    </div>
</div>
