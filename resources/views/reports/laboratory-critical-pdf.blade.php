<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Nilai Kritis Laboratorium</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 8px; color: #1e293b; margin: 0; padding: 0; }
        .header-title { text-align: center; margin-bottom: 10px; }
        .header-title h3 { margin: 0 0 2px 0; font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .header-title p { margin: 0; font-size: 8.5px; color: #475569; }
        .meta-info { width: 100%; margin-bottom: 8px; font-size: 8.5px; border-collapse: collapse; }
        .meta-info td { padding: 2px 0; border: none; }
        .kpi-container { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .kpi-box { border: 1px solid #cbd5e1; background-color: #f8fafc; padding: 6px 8px; vertical-align: top; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 3.5px 5px; text-align: left; }
        table.data-table th { background-color: #f1f5f9; color: #0f172a; font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        table.data-table tr:nth-child(even) { background-color: #f8fafc; }
        .text-center { text-align: center !important; }
        .badge-high { display: inline-block; padding: 1px 4px; background-color: #ffe4e6; color: #be123c; font-weight: bold; border-radius: 3px; font-size: 7px; }
        .badge-low { display: inline-block; padding: 1px 4px; background-color: #fef3c7; color: #b45309; font-weight: bold; border-radius: 3px; font-size: 7px; }
    </style>
</head>
<body>
    @include('reports.partials.header')

    <div class="header-title">
        <h3>LAPORAN MONITORING NILAI KRITIS &amp; HASIL ABNORMAL LABORATORIUM</h3>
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
            <td><strong>Filter Status / Flag</strong></td>
            <td>: Status: {{ strtoupper($status) }} | Flag: {{ strtoupper($flag) }}</td>
            <td><strong>Petugas Cetak</strong></td>
            <td>: {{ $printedBy }}</td>
        </tr>
    </table>

    <table class="kpi-container">
        <tr>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Total Temuan Kritis</div>
                <div style="font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 2px;">{{ number_format($summary['total_kritis'] ?? 0) }}</div>
                <div style="font-size: 7.5px; color: #475569;">Pasien Unik: <strong>{{ number_format($summary['pasien_unik'] ?? 0) }}</strong></div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Nilai Tinggi (H / HH / T)</div>
                <div style="font-size: 13px; font-weight: bold; color: #be123c; margin-top: 2px;">{{ number_format($summary['total_tinggi'] ?? 0) }}</div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Nilai Rendah (L / LL)</div>
                <div style="font-size: 13px; font-weight: bold; color: #b45309; margin-top: 2px;">{{ number_format($summary['total_rendah'] ?? 0) }}</div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Sebaran Unit Pelayanan</div>
                <div style="font-size: 8px; color: #334155; margin-top: 3px;">
                    Ranap: <strong>{{ number_format($summary['ranap'] ?? 0) }}</strong> |
                    Poli: <strong>{{ number_format($summary['ralan_poli'] ?? 0) }}</strong> |
                    IGD: <strong>{{ number_format($summary['ralan_igd'] ?? 0) }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th style="width: 11%;">Tgl &amp; Jam</th>
                <th style="width: 11%;">No. Rawat / RM</th>
                <th style="width: 15%;">Nama Pasien</th>
                <th style="width: 15%;">Parameter</th>
                <th class="text-center" style="width: 9%;">Hasil</th>
                <th class="text-center" style="width: 10%;">Nilai Rujukan</th>
                <th class="text-center" style="width: 7%;">Flag</th>
                <th style="width: 18%;">Unit &amp; Dokter Perujuk</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $idx => $row)
                @php $isHigh = $row['flag'] === 'high' || $row['flag'] === 'critical'; @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $row['tgl_periksa'] }}<br>{{ $row['jam'] }}</td>
                    <td style="font-family: monospace;">{{ $row['no_rawat'] }}<br>RM: {{ $row['no_rkm_medis'] }}</td>
                    <td><strong>{{ $row['nama_pasien'] }}</strong></td>
                    <td><strong>{{ $row['parameter'] }}</strong><br><span style="font-size: 7px; color: #64748b;">{{ $row['jenis_pemeriksaan'] }}</span></td>
                    <td class="text-center" style="font-weight: bold; color: {{ $isHigh ? '#be123c' : '#b45309' }};">{{ $row['nilai'] }} {{ $row['satuan'] }}</td>
                    <td class="text-center" style="font-family: monospace;">{{ $row['nilai_rujukan'] }}</td>
                    <td class="text-center">
                        @if ($isHigh)
                            <span class="badge-high">TINGGI ({{ $row['keterangan'] }})</span>
                        @else
                            <span class="badge-low">RENDAH ({{ $row['keterangan'] }})</span>
                        @endif
                    </td>
                    <td>{{ $row['status'] === 'Ralan' && $row['is_igd'] ? 'IGD' : $row['status'] }} - {{ $row['unit'] }}<br><span style="font-size: 7px; color: #475569;">{{ $row['dokter_perujuk'] }}</span></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="color: #94a3b8; padding: 10px;">Tidak ditemukan nilai kritis pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('reports.partials.signature', [
        'notes' => '* Data nilai kritis bersumber dari penandaan hasil abnormal pada tabel <em>detail_periksa_lab</em> SIMRS Khanza.<br>* Pemisahan layanan Rawat Jalan secara eksplisit membedakan Poliklinik (Poli) dan Gawat Darurat (IGD) dengan mengecualikan registrasi Batal/Belum.'
    ])
</body>
</html>
