<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi & Analitik Pelayanan Operasi</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 8px; color: #1e293b; margin: 0; padding: 0; }
        .header { text-align: center; margin-bottom: 10px; }
        .header h3 { margin: 0 0 2px 0; font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .header p { margin: 0; font-size: 8.5px; color: #475569; }
        .meta-info { width: 100%; margin-bottom: 8px; font-size: 8.5px; border-collapse: collapse; }
        .meta-info td { padding: 2px 0; border: none; }
        .kpi-container { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .kpi-box { border: 1px solid #cbd5e1; background-color: #f8fafc; padding: 6px 8px; vertical-align: top; }
        .section-title { margin: 10px 0 4px 0; font-size: 9px; font-weight: bold; color: #0f172a; text-transform: uppercase; border-bottom: 1.5px solid #059669; padding-bottom: 2px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 4px; margin-bottom: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 3.5px 5px; }
        table.data-table th { background-color: #f1f5f9; color: #1e293b; font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        table.data-table tr:nth-child(even) { background-color: #f8fafc; }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .two-col { width: 100%; border-collapse: collapse; }
        .two-col > tbody > tr > td { vertical-align: top; border: none; padding: 0; }
    </style>
</head>
<body>
    @include('reports.partials.header')

    @php
        $summary = $analytics['summary'] ?? [];
        $rooms = $analytics['rooms'] ?? [];
        $peakHours = $analytics['peakHours'] ?? [];
        $operators = $analytics['operators'] ?? [];
        $anesthesiaDoctors = $analytics['anesthesia']['doctors'] ?? [];
        $anesthesiaTypes = $analytics['anesthesia']['types'] ?? [];
        $durationComp = $analytics['durationComparison'] ?? ['summary' => [], 'categories' => []];
        $heatmap = $analytics['heatmap'] ?? [];
        $financial = $analytics['financial'] ?? ['summary' => [], 'components' => [], 'top_packages' => []];
        $totalPaketOps = $recapData->sum('jumlah_operasi');
    @endphp

    <div class="header">
        <h3>LAPORAN REKAPITULASI & ANALITIK PELAYANAN KAMAR BEDAH (OPERASI)</h3>
        <p>Periode {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d F Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
    </div>

    <table class="meta-info">
        <tr>
            <td style="width: 15%;"><strong>Periode Data</strong></td>
            <td style="width: 35%;">: {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</td>
            <td style="width: 15%;"><strong>Tanggal Cetak</strong></td>
            <td style="width: 35%;">: {{ $printedAt }} WIB</td>
        </tr>
        <tr>
            <td><strong>Filter Paket</strong></td>
            <td>: {{ $searchPackage ? $searchPackage : 'Semua Paket Operasi' }}</td>
            <td><strong>Petugas Cetak</strong></td>
            <td>: {{ $printedBy }}</td>
        </tr>
    </table>

    {{-- Ringkasan KPI Eksekutif --}}
    <table class="kpi-container">
        <tr>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Realisasi Operasi</div>
                <div style="font-size: 13px; font-weight: bold; color: #059669; margin-top: 2px;">{{ number_format($summary['total_realisasi'] ?? 0) }}</div>
                <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">
                    Ranap: <strong>{{ number_format($summary['total_ranap'] ?? 0) }}</strong> |
                    Poli: <strong>{{ number_format($summary['total_ralan_poli'] ?? 0) }}</strong> |
                    IGD: <strong>{{ number_format($summary['total_ralan_igd'] ?? 0) }}</strong>
                </div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Jadwal Booking OK</div>
                <div style="font-size: 13px; font-weight: bold; color: #4f46e5; margin-top: 2px;">{{ number_format($summary['total_booking'] ?? 0) }}</div>
                <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">
                    Selesai: <strong>{{ number_format($summary['booking_selesai'] ?? 0) }}</strong> |
                    Proses: <strong>{{ number_format($summary['booking_proses'] ?? 0) }}</strong> |
                    Tunggu: <strong>{{ number_format($summary['booking_menunggu'] ?? 0) }}</strong>
                </div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Kelengkapan Laporan & PA</div>
                <div style="font-size: 13px; font-weight: bold; color: #0284c7; margin-top: 2px;">{{ number_format($summary['report_compliance_rate'] ?? 0, 1) }}%</div>
                <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">
                    Laporan: <strong>{{ number_format($summary['total_laporan'] ?? 0) }}</strong> |
                    PA Ya: <strong>{{ number_format($summary['permintaan_pa_ya'] ?? 0) }}</strong> ({{ $summary['pa_rate'] ?? 0 }}%)
                </div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Durasi & Jam Puncak</div>
                <div style="font-size: 13px; font-weight: bold; color: #d97706; margin-top: 2px;">{{ number_format($summary['avg_actual_minutes'] ?? 0, 0) }} mnt</div>
                <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">
                    Rencana: <strong>{{ number_format($summary['avg_planned_minutes'] ?? 0, 0) }} mnt</strong> |
                    Jam Puncak: <strong>{{ $peakHours['peak_hour'] ?? '-' }}</strong>
                </div>
            </td>
        </tr>
    </table>

    {{-- Bagian 1: Utilisasi Ruang OK & Jenis Anestesi (2 Kolom) --}}
    <table class="two-col">
        <tr>
            <td style="width: 55%; padding-right: 8px;">
                <div class="section-title">1. Utilisasi Ruang Kamar Bedah (OK)</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-left">Ruang OK</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-center">Selesai</th>
                            <th class="text-center">Total Jam</th>
                            <th class="text-center">Rata2 (mnt)</th>
                            <th class="text-right">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rooms as $r)
                            <tr>
                                <td class="text-left"><strong>{{ $r['nama_ruang'] }}</strong></td>
                                <td class="text-center"><strong>{{ number_format($r['total_operasi']) }}</strong></td>
                                <td class="text-center">{{ number_format($r['selesai']) }}</td>
                                <td class="text-center">{{ number_format($r['total_jam'], 1) }}</td>
                                <td class="text-center">{{ number_format($r['avg_menit'], 0) }}</td>
                                <td class="text-right">{{ $r['share'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center" style="color: #94a3b8;">Belum ada data utilisasi ruang OK.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td style="width: 45%; padding-left: 8px;">
                <div class="section-title">2. Distribusi Jenis Anestesi</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-left">Jenis Anestesi</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-right">Proporsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($anesthesiaTypes as $at)
                            <tr>
                                <td class="text-left"><strong>{{ $at['jenis'] }}</strong></td>
                                <td class="text-center"><strong>{{ number_format($at['total']) }}</strong></td>
                                <td class="text-right">{{ $at['share'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center" style="color: #94a3b8;">Belum ada data jenis anestesi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    {{-- Bagian 2: Kinerja Top Dokter Operator & Dokter Anestesi --}}
    <div class="section-title">3. Kinerja Top 10 Dokter Operator (Realisasi Operasi)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th class="text-left">Nama Dokter Operator</th>
                <th class="text-center">Total</th>
                <th class="text-center">Khusus</th>
                <th class="text-center">Besar</th>
                <th class="text-center">Sedang</th>
                <th class="text-center">Kecil</th>
                <th class="text-center">Lainnya</th>
                <th class="text-center">Ranap</th>
                <th class="text-center">Ralan</th>
                <th class="text-right">Share</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($operators as $idx => $op)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left"><strong>{{ $op['nama_dokter'] }}</strong></td>
                    <td class="text-center"><strong>{{ number_format($op['total_operasi']) }}</strong></td>
                    <td class="text-center">{{ number_format($op['khusus']) }}</td>
                    <td class="text-center">{{ number_format($op['besar']) }}</td>
                    <td class="text-center">{{ number_format($op['sedang']) }}</td>
                    <td class="text-center">{{ number_format($op['kecil']) }}</td>
                    <td class="text-center">{{ number_format($op['lainnya']) }}</td>
                    <td class="text-center">{{ number_format($op['ranap']) }}</td>
                    <td class="text-center">{{ number_format($op['ralan']) }}</td>
                    <td class="text-right">{{ $op['share'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center" style="color: #94a3b8;">Belum ada data dokter operator pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Bagian 3: Rekapitulasi Top 20 Paket Operasi --}}
    <div class="section-title">4. Rekapitulasi Paket Tindakan Operasi (Top 20 Terbanyak)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th class="text-left" style="width: 12%;">Kode Paket</th>
                <th class="text-left">Nama Paket Operasi</th>
                <th class="text-center" style="width: 12%;">Kategori</th>
                <th class="text-center" style="width: 8%;">Jumlah</th>
                <th class="text-center" style="width: 8%;">Selesai</th>
                <th class="text-center" style="width: 8%;">Proses</th>
                <th class="text-center" style="width: 9%;">Menunggu</th>
                <th class="text-right" style="width: 9%;">Proporsi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($recapData->take(20) as $idx => $item)
                @php $pct = $totalPaketOps > 0 ? ($item->jumlah_operasi / $totalPaketOps) * 100 : 0; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left">{{ $item->kode_paket }}</td>
                    <td class="text-left"><strong>{{ $item->nama_paket }}</strong></td>
                    <td class="text-center">{{ $item->kategori ?: '-' }}</td>
                    <td class="text-center"><strong>{{ number_format($item->jumlah_operasi) }}</strong></td>
                    <td class="text-center">{{ number_format($item->jumlah_selesai) }}</td>
                    <td class="text-center">{{ number_format($item->jumlah_proses) }}</td>
                    <td class="text-center">{{ number_format($item->jumlah_menunggu) }}</td>
                    <td class="text-right">{{ number_format($pct, 1) }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #94a3b8;">Tidak ada data paket operasi untuk periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Bagian 4: Efisiensi Durasi (Rencana vs Aktual) & Komposisi Komponen Biaya (2 Kolom) --}}
    <table class="two-col" style="page-break-inside: avoid;">
        <tr>
            <td style="width: 50%; padding-right: 8px;">
                <div class="section-title">5. Efisiensi Durasi (Rencana vs Aktual)</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-left">Kategori</th>
                            <th class="text-center">Sampel</th>
                            <th class="text-center">Rencana (mnt)</th>
                            <th class="text-center">Aktual (mnt)</th>
                            <th class="text-right">Overrun</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($durationComp['categories'] as $dc)
                            <tr>
                                <td class="text-left"><strong>{{ $dc['kategori'] }}</strong></td>
                                <td class="text-center">{{ number_format($dc['total_sample']) }}</td>
                                <td class="text-center">{{ $dc['avg_planned'] }}</td>
                                <td class="text-center">{{ $dc['avg_actual'] }}</td>
                                <td class="text-right">{{ $dc['overrun_rate'] }}%</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center" style="color: #94a3b8;">Belum ada sampel durasi valid.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td style="width: 50%; padding-left: 8px;">
                <div class="section-title">6. Komposisi Biaya / Pendapatan Operasi (Total: Rp {{ number_format($financial['summary']['total_revenue'] ?? 0, 0, ',', '.') }})</div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th class="text-left">Komponen Biaya</th>
                            <th class="text-right">Nominal (Rp)</th>
                            <th class="text-right">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($financial['components'] as $comp)
                            <tr>
                                <td class="text-left"><strong>{{ $comp['label'] }}</strong></td>
                                <td class="text-right">Rp {{ number_format($comp['amount'], 0, ',', '.') }}</td>
                                <td class="text-right">{{ $comp['share'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </table>

    {{-- Bagian 5: Top 10 Paket Penyumbang Pendapatan Terbesar (Pareto) --}}
    <div class="section-title">7. Top 10 Paket Operasi Penyumbang Pendapatan Terbesar (Pareto)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 5%;">No</th>
                <th class="text-left">Nama Paket Operasi</th>
                <th class="text-center" style="width: 11%;">Kategori</th>
                <th class="text-center" style="width: 8%;">Volume</th>
                <th class="text-right" style="width: 15%;">Rata-rata / Tindakan</th>
                <th class="text-right" style="width: 17%;">Total Pendapatan</th>
                <th class="text-right" style="width: 8%;">Share</th>
                <th class="text-right" style="width: 9%;">Kumulatif</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($financial['top_packages'] as $idx => $pkg)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="text-left"><strong>{{ $pkg['nama_paket'] }}</strong></td>
                    <td class="text-center">{{ $pkg['kategori'] }}</td>
                    <td class="text-center">{{ number_format($pkg['volume']) }}</td>
                    <td class="text-right">Rp {{ number_format($pkg['avg_revenue'], 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($pkg['total_revenue'], 0, ',', '.') }}</strong></td>
                    <td class="text-right">{{ $pkg['share'] }}%</td>
                    <td class="text-right">{{ $pkg['cumulative_share'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="color: #94a3b8;">Belum ada data finansial operasi pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Tanda Tangan Pengesahan Terpusat (Koordinator Unit SIMRS) --}}
    @include('reports.partials.signature', [
        'notes' => '* Data realisasi operasi bersumber dari tabel <em>operasi</em>, jadwal dari <em>booking_operasi</em>, serta kelengkapan laporan &amp; durasi aktual dari <em>laporan_operasi</em>.<br>* Pemisahan status layanan Rawat Jalan secara eksplisit membedakan Poliklinik (Poli) dan Gawat Darurat (IGD) dengan mengecualikan registrasi Batal/Belum.'
    ])
</body>
</html>
