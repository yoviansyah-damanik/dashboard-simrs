<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Penggunaan Kamar Rawat Inap (Counter)</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 8.5px;
            color: #333;
            margin: 0;
            padding: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        th, td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            text-align: left;
        }
        th {
            background-color: #059669;
            color: #ffffff;
            font-weight: bold;
            font-size: 8px;
            text-transform: uppercase;
            text-align: center;
        }
        tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .meta-info {
            display: table;
            width: 100%;
            margin-bottom: 8px;
            font-size: 8.5px;
        }
        .meta-row {
            display: table-row;
        }
        .meta-cell {
            display: table-cell;
            padding: 2px 0;
        }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 3px;
            font-size: 7.5px;
            font-weight: bold;
            text-align: center;
        }
        .badge-isi {
            background-color: #fef3c7;
            color: #b45309;
        }
        .badge-kosong {
            background-color: #dcfce7;
            color: #15803d;
        }
        .kpi-container {
            display: table;
            width: 100%;
            margin-top: 6px;
            margin-bottom: 10px;
        }
        .kpi-card {
            display: table-cell;
            width: 20%;
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 4px;
            padding: 6px 8px;
            text-align: center;
        }
        .kpi-title {
            font-size: 7.5px;
            text-transform: uppercase;
            color: #166534;
            font-weight: bold;
        }
        .kpi-value {
            font-size: 13px;
            font-weight: bold;
            color: #047857;
            margin-top: 2px;
        }
        .kpi-sub {
            font-size: 7px;
            color: #64748b;
            margin-top: 1px;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 14px;
            margin-bottom: 4px;
            border-left: 3px solid #059669;
            padding-left: 6px;
            text-transform: uppercase;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 25px;
            text-align: center;
            font-size: 7.5px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
        @page {
            margin: 1.2cm 1cm 1.6cm 1cm;
        }
    </style>
</head>
<body>
    @include('reports.partials.header')

    <div style="text-align: center; margin-bottom: 10px;">
        <h3 style="margin: 0; font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase;">
            LAPORAN PENGGUNAAN KAMAR RAWAT INAP (COUNTER)
        </h3>
        <p style="margin: 2px 0 0; font-size: 9px; color: #475569;">
            Monitoring Utilisasi, Frekuensi Penghunian (Counter), Hari Rawat, dan Okupansi Tempat Tidur
        </p>
    </div>

    {{-- Metadata Filter --}}
    <div class="meta-info">
        <div class="meta-row">
            <div class="meta-cell" style="width: 50%;">
                <strong>Periode Tanggal Masuk:</strong>
                {{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}
            </div>
            <div class="meta-cell" style="width: 50%; text-align: right;">
                <strong>Penjamin / Cara Bayar:</strong> {{ $payTypeTitle ?? 'Semua Penjamin' }}
            </div>
        </div>
        <div class="meta-row">
            <div class="meta-cell">
                <strong>Unit Bangsal:</strong> {{ $wardTitle ?? 'Semua Bangsal' }} |
                <strong>Kategori Pasien:</strong> {{ $patientTypeTitle ?? 'Semua Jenis Pasien' }}
            </div>
            <div class="meta-cell" style="text-align: right;">
                <strong>Dicetak pada:</strong> {{ now()->format('d/m/Y H:i') }} WIB
            </div>
        </div>
    </div>

    {{-- Ringkasan Metrik KPI --}}
    @php
        $sum = $data['summary'] ?? [];
    @endphp
    <div class="kpi-container">
        <div class="kpi-card" style="margin-right: 5px;">
            <div class="kpi-title">Kapasitas Tempat Tidur</div>
            <div class="kpi-value">{{ number_format($sum['total_kamar_aktif'] ?? 0, 0, ',', '.') }} TT</div>
            <div class="kpi-sub">{{ number_format($sum['total_kamar_terpakai'] ?? 0, 0, ',', '.') }} Terpakai Periode Ini</div>
        </div>
        <div class="kpi-card" style="margin-right: 5px; background-color: #eff6ff; border-color: #bfdbfe;">
            <div class="kpi-title" style="color: #1e40af;">Total Pemakaian (Counter)</div>
            <div class="kpi-value" style="color: #1d4ed8;">{{ number_format($sum['total_counter'] ?? 0, 0, ',', '.') }}x</div>
            <div class="kpi-sub">{{ number_format($sum['total_pasien_unik'] ?? 0, 0, ',', '.') }} Pasien Unik</div>
        </div>
        <div class="kpi-card" style="margin-right: 5px; background-color: #fdf4ff; border-color: #f0abfc;">
            <div class="kpi-title" style="color: #86198f;">Total Hari Rawat</div>
            <div class="kpi-value" style="color: #a21caf;">{{ number_format($sum['total_hari_rawat'] ?? 0, 0, ',', '.') }} Hari</div>
            <div class="kpi-sub">Akumulasi Bed-Days</div>
        </div>
        <div class="kpi-card" style="margin-right: 5px; background-color: #fffbeb; border-color: #fde68a;">
            <div class="kpi-title" style="color: #92400e;">Rata-rata ALOS Kamar</div>
            <div class="kpi-value" style="color: #b45309;">{{ $sum['alos_kamar'] ?? 0 }} Hari</div>
            <div class="kpi-sub">Per Episode Rawatan</div>
        </div>
        <div class="kpi-card" style="background-color: #f8fafc; border-color: #cbd5e1;">
            <div class="kpi-title" style="color: #334155;">Status Realtime TT</div>
            <div class="kpi-value" style="color: #0f172a;">{{ $sum['realtime_terisi'] ?? 0 }} ISI / {{ $sum['realtime_kosong'] ?? 0 }} KOSONG</div>
            <div class="kpi-sub">Okupansi Saat Ini: {{ $sum['okupansi_persen'] ?? 0 }}%</div>
        </div>
    </div>

    {{-- Ringkasan Per Kelas Perawatan --}}
    @if (!empty($data['classes']))
        <div class="section-title">Ringkasan Penggunaan Kamar per Kelas Perawatan</div>
        <table>
            <thead>
                <tr style="background-color: #0284c7;">
                    <th style="width: 25px;">No</th>
                    <th>Kelas Perawatan</th>
                    <th style="width: 70px;">Jumlah TT</th>
                    <th style="width: 90px;">Counter Pemakaian</th>
                    <th style="width: 80px;">Total Pasien</th>
                    <th style="width: 80px;">Total Hari Rawat</th>
                    <th style="width: 70px;">ALOS (Hari)</th>
                    <th style="width: 70px;">Terisi / Kosong</th>
                    <th style="width: 100px;">Total Biaya (Rp)</th>
                    <th style="width: 60px;">Share (%)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['classes'] as $idx => $cls)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><strong>{{ $cls['kelas'] }}</strong></td>
                        <td class="text-center">{{ $cls['total_kamar'] }} TT</td>
                        <td class="text-right"><strong>{{ number_format($cls['counter_pemakaian'], 0, ',', '.') }}x</strong></td>
                        <td class="text-right">{{ number_format($cls['total_pasien'], 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($cls['total_hari_rawat'], 0, ',', '.') }}</td>
                        <td class="text-center">{{ $cls['alos'] }}</td>
                        <td class="text-center">{{ $cls['terisi'] }} / {{ $cls['kosong'] }}</td>
                        <td class="text-right">Rp {{ number_format($cls['total_biaya'], 0, ',', '.') }}</td>
                        <td class="text-right"><strong>{{ $cls['persentase'] }}%</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Tabel Utama: Seluruh Kamar / Bed (Counter Penggunaan) --}}
    <div class="section-title">Detail Penggunaan Tempat Tidur (Bed / Kamar) Rawat Inap</div>
    <table>
        <thead>
            <tr>
                <th style="width: 20px;">No</th>
                <th style="width: 80px;">Kode Kamar</th>
                <th>Bangsal / Ruangan</th>
                <th style="width: 65px;">Kelas</th>
                <th style="width: 65px;">Tarif / Hari</th>
                <th style="width: 45px;">Status</th>
                <th style="width: 65px;">Counter</th>
                <th style="width: 50px;">Pasien</th>
                <th style="width: 55px;">Hari Rawat</th>
                <th style="width: 45px;">ALOS</th>
                <th style="width: 50px;">Dirawat</th>
                <th style="width: 50px;">Pulang</th>
                <th style="width: 75px;">Biaya Kamar</th>
                <th style="width: 45px;">Share</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data['rooms'] as $idx => $r)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td style="font-family: monospace; font-weight: bold; color: #047857;">{{ $r['kd_kamar'] }}</td>
                    <td>{{ $r['nm_bangsal'] }}</td>
                    <td class="text-center">{{ $r['kelas'] }}</td>
                    <td class="text-right">Rp {{ number_format($r['trf_kamar'], 0, ',', '.') }}</td>
                    <td class="text-center">
                        @if ($r['status_realtime'] === 'ISI')
                            <span class="badge badge-isi">ISI</span>
                        @else
                            <span class="badge badge-kosong">KOSONG</span>
                        @endif
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #047857;">{{ number_format($r['counter_pemakaian'], 0, ',', '.') }}x</td>
                    <td class="text-right">{{ number_format($r['total_pasien_unik'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($r['total_hari_rawat'], 0, ',', '.') }}</td>
                    <td class="text-center">{{ $r['alos'] }}</td>
                    <td class="text-center">{{ $r['masih_dirawat'] }}</td>
                    <td class="text-center">{{ $r['sudah_pulang'] }}</td>
                    <td class="text-right">Rp {{ number_format($r['total_biaya'], 0, ',', '.') }}</td>
                    <td class="text-right">{{ $r['persentase_utilisasi'] }}%</td>
                </tr>
            @empty
                <tr>
                    <td colspan="14" class="text-center" style="padding: 15px; color: #94a3b8;">
                        Tidak ada data penggunaan kamar untuk periode dan kriteria ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr style="background-color: #e2e8f0; font-weight: bold;">
                <td colspan="6" class="text-center">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ number_format($sum['total_counter'] ?? 0, 0, ',', '.') }}x</td>
                <td class="text-right">{{ number_format($sum['total_pasien_unik'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($sum['total_hari_rawat'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-center">{{ $sum['alos_kamar'] ?? 0 }}</td>
                <td class="text-center">{{ $sum['masih_dirawat'] ?? 0 }}</td>
                <td class="text-center">{{ $sum['sudah_pulang'] ?? 0 }}</td>
                <td class="text-right">Rp {{ number_format($sum['total_biaya'] ?? 0, 0, ',', '.') }}</td>
                <td class="text-right">100%</td>
            </tr>
        </tfoot>
    </table>

    {{-- Tanda Tangan Pengesahan --}}
    @include('reports.partials.signature')

    <footer>
        Halaman dicetak secara otomatis oleh sistem {{ config('app.name') }} &bull; {{ config('app.hospital_name') }} &bull; {{ now()->format('d/m/Y H:i:s') }}
    </footer>
</body>
</html>
