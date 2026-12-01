@php
    $p = $patient['pasien']['data'] ?? $patient['pasien'];
    $reg = $patient['pendaftaran'];
    $jenisPasien = $p['jenis_pasien'] ?? '-';
    $isMale = ($p['jenis_kelamin'] ?? '') === 'Laki-laki';
    $isRanap = ($reg['status_lanjut'] ?? '') === 'Ranap';
    $isTni = str_contains(strtoupper($jenisPasien), 'TNI');
    $isPolri = str_contains(strtoupper($jenisPasien), 'POLRI');
    $nama = $p['nama'] ?? '-';
    $initials = collect(explode(' ', trim($nama)))->filter()->take(2)->map(fn($w) => strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp

<div class="bg-white dark:bg-slate-900/80 rounded-2xl border border-slate-200 dark:border-slate-800 border-l-4 shadow-sm hover:border-emerald-500/40 transition-all overflow-hidden {{ StatusHelper::getBorderColor('status_pelayanan', $reg['status_pelayanan']) }}">
    {{-- Card Top Strip --}}
    <div class="px-4 sm:px-5 py-2.5 bg-slate-50/80 dark:bg-slate-800/50 border-b border-slate-100 dark:border-slate-800 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-lg font-mono text-[11px] font-black bg-slate-200/70 dark:bg-slate-700 text-slate-800 dark:text-slate-100">
                {{ $reg['no_rawat'] }}
            </span>
            <span @class([
                'px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider',
                StatusHelper::getColor('status_pelayanan', $reg['status_pelayanan']),
            ])>
                {{ $reg['status_pelayanan'] }}
            </span>
            @if ($isTni)
                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase bg-emerald-600 text-white">Pasien Dinas TNI</span>
            @elseif ($isPolri)
                <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase bg-amber-500 text-white">Pasien Dinas POLRI</span>
            @endif
        </div>

        <div class="flex items-center gap-2">
            @if (!empty($reg['waktu_pendaftaran']))
                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400 tabular-nums">{{ $reg['waktu_pendaftaran'] }}</span>
            @endif
            <span class="px-2.5 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider {{ $isRanap ? 'bg-violet-500/15 text-violet-700 dark:text-violet-300' : 'bg-cyan-500/15 text-cyan-700 dark:text-cyan-300' }}">
                {{ $reg['status_lanjut'] }}
            </span>
        </div>
    </div>

    {{-- Card Body --}}
    <div class="p-4 sm:p-5 grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs">
        {{-- Identitas Pasien --}}
        <div class="lg:col-span-5 flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-xs shrink-0 {{ $isMale ? 'bg-sky-500/15 text-sky-700 dark:text-sky-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                {{ $initials ?: '?' }}
            </div>
            <div class="min-w-0 space-y-1">
                <div class="flex flex-wrap items-center gap-1.5">
                    <h4 class="font-black text-sm text-slate-800 dark:text-white truncate">{{ $nama }}</h4>
                    <span class="font-mono text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">RM: {{ $p['no_rekam_medis'] ?? '-' }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-x-2 text-[11px] text-slate-500 dark:text-slate-400">
                    <span class="font-bold {{ $isMale ? 'text-sky-600 dark:text-sky-400' : 'text-rose-500 dark:text-rose-400' }}">{{ $p['jenis_kelamin'] ?? '-' }}</span>
                    <span>&bull;</span>
                    <span>{{ $reg['umur_mendaftar'] ?? '-' }}</span>
                    <span>&bull;</span>
                    <span>{{ ($p['tempat_lahir'] ?? '-') . ', ' . ($p['tanggal_lahir'] ?? '-') }}</span>
                </div>
                <p class="text-[11px] text-slate-400 line-clamp-1">{{ $p['alamat'] ?? '-' }}</p>
            </div>
        </div>

        {{-- Poliklinik & Dokter --}}
        <div class="lg:col-span-4 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4 space-y-1.5">
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Poliklinik</p>
                <p class="font-bold text-slate-800 dark:text-slate-100">{{ $patient['poliklinik']['nama_poliklinik'] }}</p>
            </div>
            <div>
                <p class="text-[10px] font-bold uppercase text-slate-400">Dokter DPJP</p>
                <p class="font-semibold text-emerald-700 dark:text-emerald-400">{{ $patient['dokter']['nama_dokter'] }}</p>
            </div>
        </div>

        {{-- Penjamin --}}
        <div class="lg:col-span-3 lg:border-l border-slate-100 dark:border-slate-800 lg:pl-4 space-y-1.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-500/10 text-indigo-700 dark:text-indigo-300">{{ $reg['jenis_bayar'] }}</span>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $jenisPasien }}</span>
            </div>
            @if (!empty($p['no_peserta']) && $p['no_peserta'] !== '-')
                <p class="text-[11px] font-mono text-slate-500 dark:text-slate-400">No. Peserta: {{ $p['no_peserta'] }}</p>
            @endif
        </div>
    </div>
</div>
