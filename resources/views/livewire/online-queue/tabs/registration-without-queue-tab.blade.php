<div class="rounded-2xl border border-slate-200/80 bg-white/80 p-5 shadow-sm backdrop-blur-xl dark:border-slate-800/80 dark:bg-slate-900/60 space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">
                Registrasi Rawat Jalan Tanpa Antrean Online
            </h2>
            <p class="text-xs text-slate-500">
                Daftar registrasi pasien pada poliklinik termapping BPJS yang belum memiliki kode booking antrean beserta klasifikasi alasannya
            </p>
        </div>
        @if ($reasonFilter !== '')
            <button type="button" wire:click="setReason('')"
                class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold bg-rose-500/10 text-rose-600 dark:text-rose-400 hover:bg-rose-500/20 transition cursor-pointer w-fit">
                <span class="icon-[solar--close-circle-bold] size-3.5"></span>
                <span>Reset Filter Alasan</span>
            </button>
        @endif
    </div>

    {{-- 4 KPI Ringkasan Cakupan Antrean Registrasi --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/60">
            <span class="text-[10px] uppercase font-bold text-slate-400">Total Registrasi Poli BPJS</span>
            <div class="text-xl font-black text-slate-900 dark:text-white mt-0.5 tabular-nums">
                {{ number_format($coverage['total_registrations']) }}
            </div>
        </div>
        <div class="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
            <span class="text-[10px] uppercase font-bold text-emerald-800 dark:text-emerald-300">Memiliki Antrean</span>
            <div class="flex items-baseline gap-1.5 mt-0.5">
                <span class="text-xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums">{{ number_format($coverage['with_queue']) }}</span>
                <span class="text-xs font-bold text-emerald-700/80 dark:text-emerald-300/80">({{ $coverage['with_queue_percent'] }}%)</span>
            </div>
        </div>
        <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/20">
            <span class="text-[10px] uppercase font-bold text-amber-800 dark:text-amber-300">Tanpa Antrean</span>
            <div class="flex items-baseline gap-1.5 mt-0.5">
                <span class="text-xl font-black text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($coverage['without_queue']) }}</span>
                <span class="text-xs font-bold text-amber-700/80 dark:text-amber-300/80">({{ $coverage['without_queue_percent'] }}%)</span>
            </div>
        </div>
        <div class="p-3.5 rounded-xl bg-sky-500/10 border border-sky-500/20">
            <span class="text-[10px] uppercase font-bold text-sky-800 dark:text-sky-300">Alasan Dominan</span>
            <div class="text-xs font-black text-sky-700 dark:text-sky-300 mt-1 line-clamp-2">
                {{ $summaryByReason[0]['label'] ?? 'Tidak ada' }}
                @if (!empty($summaryByReason[0]['count']))
                    <span class="font-bold text-sky-600/80">({{ number_format($summaryByReason[0]['count']) }})</span>
                @endif
            </div>
        </div>
    </div>

    {{-- Ringkasan Alasan & Top Poliklinik --}}
    @if (!empty($summaryByReason) || !empty($summaryByPolyclinic))
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @if (!empty($summaryByReason))
                <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/30 border border-slate-200/80 dark:border-slate-800 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Klasifikasi Alasan (Klik untuk Filter)</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($summaryByReason as $item)
                            @php $isSelected = $reasonFilter === ($item['reason'] ?? ''); @endphp
                            <button type="button" wire:click="setReason('{{ $item['reason'] ?? '' }}')"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer {{ $isSelected ? 'bg-amber-600 text-white shadow-sm' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-amber-400' }}">
                                <span>{{ $item['label'] ?? '-' }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black {{ $isSelected ? 'bg-white/20 text-white' : 'bg-amber-500/15 text-amber-700 dark:text-amber-300' }}">
                                    {{ number_format($item['count'] ?? 0) }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (!empty($summaryByPolyclinic))
                <div class="p-3.5 rounded-xl bg-slate-50/80 dark:bg-slate-800/30 border border-slate-200/80 dark:border-slate-800 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Sebaran per Poliklinik</div>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach (array_slice($summaryByPolyclinic, 0, 10) as $poly)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300">
                                <span>{{ $poly['polyclinic_name'] ?? '-' }}</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                    {{ number_format($poly['count'] ?? 0) }}
                                </span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Tabel Registrasi Tanpa Antrean --}}
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-800/50 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                    <th class="py-3 px-3">No. Rawat</th>
                    <th class="py-3 px-3">Waktu Registrasi</th>
                    <th class="py-3 px-3">Poliklinik</th>
                    <th class="py-3 px-3">Dokter</th>
                    <th class="py-3 px-3 text-center">Kepesertaan</th>
                    <th class="py-3 px-3 text-center">Status SEP</th>
                    <th class="py-3 px-3">Alasan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/60 font-medium text-slate-700 dark:text-slate-300">
                @forelse ($rows as $row)
                    <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/30 transition">
                        <td class="py-2.5 px-3 font-mono text-[11px] font-bold text-slate-900 dark:text-white whitespace-nowrap">
                            {{ $row['no_rawat'] }}
                        </td>
                        <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap">
                            {{ $row['registration_date'] }} <span class="text-[10px] text-slate-400">{{ $row['registration_time'] }}</span>
                        </td>
                        <td class="py-2.5 px-3 font-semibold text-slate-800 dark:text-slate-200">{{ $row['polyclinic_name'] }}</td>
                        <td class="py-2.5 px-3 text-slate-600 dark:text-slate-300">{{ $row['doctor_name'] }}</td>
                        <td class="py-2.5 px-3 text-center">
                            @if ($row['patient_type'] === 'jkn')
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">JKN</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300">NON JKN</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            @if ($row['has_sep'])
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-500/15 text-sky-700 dark:text-sky-300">Ada SEP</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-400">Belum SEP</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-[10px] font-bold bg-amber-500/10 text-amber-700 dark:text-amber-300">
                                {{ $row['reason_label'] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            Tidak ada registrasi tanpa antrean pada periode terpilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginasi --}}
    <div class="flex items-center justify-between pt-3 border-t border-slate-100 dark:border-slate-800 text-xs text-slate-500">
        <div>
            Menampilkan halaman <span class="font-bold text-slate-800 dark:text-white">{{ $page }}</span> dari
            <span class="font-bold text-slate-800 dark:text-white">{{ $lastPage }}</span> (Total
            {{ number_format($totalRows) }} data)
        </div>
        <div class="flex items-center gap-1.5">
            <button wire:click="prevPage" @disabled($page <= 1)
                class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 disabled:opacity-40 cursor-pointer">
                Sebelumnya
            </button>
            <button wire:click="nextPage" @disabled($page >= $lastPage)
                class="px-2.5 py-1 rounded-lg border border-slate-200 dark:border-slate-700 font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 disabled:opacity-40 cursor-pointer">
                Berikutnya
            </button>
        </div>
    </div>
</div>
