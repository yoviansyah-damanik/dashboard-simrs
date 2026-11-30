<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Matriks Indikator & Diagram Barber-Johnson - {{ $tahun }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 8px; color: #1e293b; margin: 0; padding: 0; }
        .header { text-align: center; margin-bottom: 12px; }
        .header h3 { margin: 0 0 2px 0; font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .header p { margin: 0; font-size: 8.5px; color: #475569; }
        .meta-info { width: 100%; margin-bottom: 10px; font-size: 8.5px; border-collapse: collapse; }
        .meta-info td { padding: 2px 0; border: none; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 3.5px 4.5px; text-align: right; }
        table.data-table th { background-color: #f1f5f9; color: #1e293b; font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        table.data-table th.text-left, table.data-table td.text-left { text-align: left; }
        table.data-table th.text-center, table.data-table td.text-center { text-align: center; }
        table.data-table tr:nth-child(even) { background-color: #f8fafc; }
        .badge { display: inline-block; padding: 1.5px 4px; font-size: 7px; font-weight: bold; border-radius: 3px; text-transform: uppercase; }
        .badge-success { background-color: #d1fae5; color: #065f46; }
        .badge-danger { background-color: #ffe4e6; color: #9f1239; }
        .badge-secondary { background-color: #f1f5f9; color: #64748b; }
        .kpi-container { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .kpi-box { border: 1px solid #cbd5e1; background-color: #f8fafc; padding: 6px 8px; vertical-align: top; }
        .section-title { margin: 10px 0 4px 0; font-size: 9px; font-weight: bold; color: #0f172a; text-transform: uppercase; border-bottom: 1.5px solid #059669; padding-bottom: 2px; }
        .footer { margin-top: 15px; width: 100%; border-collapse: collapse; font-size: 8px; }
        .footer td { border: none; }
    </style>
</head>
<body>
    @include('reports.partials.header')

    <div class="header">
        <h3>MATRIKS INDIKATOR PELAYANAN RAWAT INAP & EVALUASI BARBER-JOHNSON TAHUN {{ $tahun }}</h3>
        <p>Instalasi Rekam Medis & Manajemen Informasi Kesehatan &bull; Sumber Data Terpadu SIMRS</p>
    </div>

    <table class="meta-info">
        <tr>
            <td style="width: 14%;"><strong>Tahun Evaluasi</strong></td>
            <td style="width: 36%;">: {{ $tahun }}</td>
            <td style="width: 16%;"><strong>Tanggal Cetak</strong></td>
            <td style="width: 34%;">: {{ $printedAt }}</td>
        </tr>
        <tr>
            <td><strong>Standar Acuan</strong></td>
            <td>: Depkes RI (BOR 60-85%) & Barber-Johnson (BOR 75-85%)</td>
            <td><strong>Petugas Cetak</strong></td>
            <td>: {{ $printedBy }}</td>
        </tr>
    </table>

    {{-- Ringkasan Kepatuhan Barber-Johnson --}}
    @php
        $bj = $barberJohnsonData ?? [];
        $yp = $bj['yearlyPoint'] ?? [];
        $summary = $bj['summary'] ?? [];
    @endphp
    <table class="kpi-container">
        <tr>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Status Efisiensi Tahunan {{ $tahun }}</div>
                <div style="margin-top: 3px;">
                    @if (!empty($summary['yearlyIsIdeal']))
                        <span class="badge badge-success">✓ Masuk Daerah Efisiensi</span>
                    @else
                        <span class="badge badge-danger">✕ Di Luar Daerah Efisiensi</span>
                    @endif
                </div>
                <div style="font-size: 7.5px; color: #475569; margin-top: 3px;">
                    TOI: <strong>{{ number_format($yp['x'] ?? 0, 1) }} hr</strong> &bull; ALOS: <strong>{{ number_format($yp['y'] ?? 0, 1) }} hr</strong><br>
                    BOR: <strong>{{ number_format($yp['bor'] ?? 0, 1) }}%</strong> &bull; BTO: <strong>{{ number_format($yp['bto'] ?? 0, 1) }}x</strong>
                </div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Kepatuhan Bulan Efisien</div>
                <div style="font-size: 13px; font-weight: bold; color: #059669; margin-top: 2px;">
                    {{ $summary['efficientMonths'] ?? 0 }} <span style="font-size: 8px; color: #64748b; font-weight: normal;">dari {{ $summary['activeMonths'] ?? 12 }} Bulan</span>
                </div>
                <div style="font-size: 7.5px; color: #475569; margin-top: 2px;">
                    Tingkat kepatuhan: <strong>{{ $summary['efficientPercentage'] ?? 0 }}%</strong>
                </div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Diagnosa Operasional</div>
                <div style="font-size: 8.5px; font-weight: bold; color: #0f172a; margin-top: 3px;">
                    @if (!empty($summary['yearlyIsIdeal']))
                        Pemanfaatan TT Seimbang
                    @elseif (($yp['x'] ?? 0) > 3)
                        Under-utilization (TT Menganggur Lama)
                    @elseif (($yp['x'] ?? 0) < 1)
                        Overcrowded (Sanitasi TT Kurang)
                    @elseif (($yp['bor'] ?? 0) < 75)
                        Keterisian Rendah (BOR &lt; 75%)
                    @elseif (($yp['bor'] ?? 0) > 85)
                        Beban Pelayanan Tinggi (BOR &gt; 85%)
                    @else
                        Perlu Evaluasi ALOS/BTO
                    @endif
                </div>
                <div style="font-size: 7.5px; color: #64748b; margin-top: 2px;">
                    @if (!empty($yp['issues']))
                        {{ implode(', ', $yp['issues']) }}
                    @else
                        Posisi titik koordinat berada di dalam poligon efisiensi.
                    @endif
                </div>
            </td>
            <td class="kpi-box" style="width: 25%;">
                <div style="font-size: 7px; font-weight: bold; color: #64748b; text-transform: uppercase;">Standar Barber-Johnson Acuan</div>
                <div style="font-size: 7.5px; color: #334155; margin-top: 2px; line-height: 1.3;">
                    &bull; BOR: <strong>75 - 85%</strong><br>
                    &bull; TOI: <strong>1 - 3 Hari</strong><br>
                    &bull; ALOS: <strong>&ge; 3 Hari</strong> (3 - 12 Hari)<br>
                    &bull; BTO: <strong>&ge; 30 Kali/Tahun</strong> (&ge; 2.5x/Bulan)
                </div>
            </td>
        </tr>
    </table>

    {{-- Tabel 1: Matriks Indikator Bulanan --}}
    <div class="section-title">1. Matriks 6 Indikator Pelayanan Rawat Inap Bulanan & Tahunan</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 18%;">Indikator Pelayanan</th>
                @for ($m = 1; $m <= 12; $m++)
                    <th class="text-center">{{ substr(\App\Helpers\SirsHelper::getMonthName($m), 0, 3) }}</th>
                @endfor
                <th class="text-center" style="background-color: #e2e8f0; width: 9%;">Rekap Thn</th>
                <th class="text-left" style="width: 14%;">Standar BJ</th>
            </tr>
        </thead>
        <tbody>
            @php
                $indicators = [
                    'bor' => ['label' => 'BOR (Bed Occupancy Rate)', 'suffix' => '%', 'standard' => '75 - 85%'],
                    'alos' => ['label' => 'ALOS (Length of Stay)', 'suffix' => ' hr', 'standard' => '3 - 12 hr'],
                    'bto' => ['label' => 'BTO (Bed Turn Over)', 'suffix' => ' x', 'standard' => '≥ 30 kali/thn'],
                    'toi' => ['label' => 'TOI (Turn Over Interval)', 'suffix' => ' hr', 'standard' => '1 - 3 hr'],
                    'ndr' => ['label' => 'NDR (Net Death Rate)', 'suffix' => ' ‰', 'standard' => '< 25 ‰'],
                    'gdr' => ['label' => 'GDR (Gross Death Rate)', 'suffix' => ' ‰', 'standard' => '< 45 ‰'],
                ];
            @endphp
            @foreach ($indicators as $key => $ind)
                <tr>
                    <td class="text-left"><strong>{{ $ind['label'] }}</strong></td>
                    @for ($m = 1; $m <= 12; $m++)
                        @php
                            $val = $matrix[$m][$key] ?? 0;
                        @endphp
                        <td class="text-center">{{ $val > 0 ? number_format($val, 1) . $ind['suffix'] : '-' }}</td>
                    @endfor
                    @php
                        $valYear = $matrix['tahun'][$key] ?? 0;
                    @endphp
                    <td class="text-center" style="font-weight: bold; background-color: #f1f5f9;">
                        {{ $valYear > 0 ? number_format($valYear, 1) . $ind['suffix'] : '-' }}
                    </td>
                    <td class="text-left" style="color: #475569; font-size: 7.5px;">{{ $ind['standard'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Tabel 2: Evaluasi Barber-Johnson per Bulan --}}
    <div class="section-title">2. Evaluasi Efisiensi Tempat Tidur Barber-Johnson (Bulanan & Tahunan)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 10%;">Periode</th>
                <th class="text-center" style="width: 10%;">TOI (1-3 hr)</th>
                <th class="text-center" style="width: 10%;">ALOS (&ge;3 hr)</th>
                <th class="text-center" style="width: 10%;">BOR (75-85%)</th>
                <th class="text-center" style="width: 10%;">BTO (&ge;2.5x)</th>
                <th class="text-center" style="width: 12%;">Status</th>
                <th class="text-left">Catatan Diagnosa & Evaluasi Pelayanan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bj['points'] ?? [] as $p)
                <tr>
                    <td class="text-left"><strong>{{ $p['name'] }}</strong></td>
                    <td class="text-center {{ $p['hasActivity'] && ($p['x'] < 1 || $p['x'] > 3) ? 'text-danger' : '' }}" style="{{ $p['hasActivity'] && ($p['x'] < 1 || $p['x'] > 3) ? 'color: #e11d48; font-weight: bold;' : '' }}">
                        {{ number_format($p['x'], 1) }} hr
                    </td>
                    <td class="text-center {{ $p['hasActivity'] && $p['y'] < 3 ? 'text-danger' : '' }}" style="{{ $p['hasActivity'] && $p['y'] < 3 ? 'color: #e11d48; font-weight: bold;' : '' }}">
                        {{ number_format($p['y'], 1) }} hr
                    </td>
                    <td class="text-center {{ $p['hasActivity'] && ($p['bor'] < 75 || $p['bor'] > 85) ? 'text-danger' : '' }}" style="{{ $p['hasActivity'] && ($p['bor'] < 75 || $p['bor'] > 85) ? 'color: #e11d48; font-weight: bold;' : '' }}">
                        {{ number_format($p['bor'], 1) }}%
                    </td>
                    <td class="text-center {{ $p['hasActivity'] && $p['bto'] < 2.5 ? 'text-danger' : '' }}" style="{{ $p['hasActivity'] && $p['bto'] < 2.5 ? 'color: #e11d48; font-weight: bold;' : '' }}">
                        {{ number_format($p['bto'], 1) }} x
                    </td>
                    <td class="text-center">
                        @if (!$p['hasActivity'])
                            <span class="badge badge-secondary">Belum Ada Data</span>
                        @elseif ($p['isIdeal'])
                            <span class="badge badge-success">✓ Efisien</span>
                        @else
                            <span class="badge badge-danger">✕ Evaluasi</span>
                        @endif
                    </td>
                    <td class="text-left" style="font-size: 7.5px; color: #475569;">
                        @if (!$p['hasActivity'])
                            <span style="font-style: italic; color: #94a3b8;">Tidak ada data operasional rawat inap.</span>
                        @elseif ($p['isIdeal'])
                            <span style="color: #059669; font-weight: bold;">Memenuhi seluruh 4 parameter efisiensi Barber-Johnson.</span>
                        @else
                            <span>{{ implode(', ', $p['issues']) }}</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            {{-- Baris Rekap Tahunan --}}
            <tr style="background-color: #ecfdf5; font-weight: bold; border-top: 1.5px solid #059669;">
                <td class="text-left" style="color: #065f46;"><strong>{{ $yp['name'] ?? 'Rekap Tahunan ' . $tahun }}</strong></td>
                <td class="text-center" style="{{ ($yp['x'] ?? 0) < 1 || ($yp['x'] ?? 0) > 3 ? 'color: #e11d48;' : '' }}">{{ number_format($yp['x'] ?? 0, 1) }} hr</td>
                <td class="text-center" style="{{ ($yp['y'] ?? 0) < 3 ? 'color: #e11d48;' : '' }}">{{ number_format($yp['y'] ?? 0, 1) }} hr</td>
                <td class="text-center" style="{{ ($yp['bor'] ?? 0) < 75 || ($yp['bor'] ?? 0) > 85 ? 'color: #e11d48;' : '' }}">{{ number_format($yp['bor'] ?? 0, 1) }}%</td>
                <td class="text-center" style="{{ ($yp['bto'] ?? 0) < 30 ? 'color: #e11d48;' : '' }}">{{ number_format($yp['bto'] ?? 0, 1) }} x</td>
                <td class="text-center">
                    @if (!empty($yp['isIdeal']))
                        <span class="badge badge-success">✓ Masuk Efisiensi</span>
                    @else
                        <span class="badge badge-danger">✕ Di Luar Efisiensi</span>
                    @endif
                </td>
                <td class="text-left" style="font-size: 7.5px;">
                    @if (!empty($yp['isIdeal']))
                        <span style="color: #065f46; font-weight: bold;">Capaian kumulatif berada di dalam Daerah Efisiensi Barber-Johnson.</span>
                    @else
                        <span>{{ implode(', ', $yp['issues'] ?? []) }}</span>
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    {{-- Tanda Tangan / Pengesahan --}}
    @include('reports.partials.signature', [
        'notes' => 'Catatan:<br>1. Grafik Barber-Johnson memetakan efisiensi pemanfaatan tempat tidur melalui relasi simultan BOR, ALOS, TOI, dan BTO.<br>2. Titik yang jatuh di luar Daerah Efisiensi memerlukan evaluasi operasional (manajemen lama rawat atau utilisasi bed).'
    ])
</body>
</html>
