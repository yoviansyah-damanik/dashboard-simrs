<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Data Master Pasien</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 8.5px; color: #1e293b; margin: 0; padding: 0; }
        .header-title { text-align: center; margin-bottom: 10px; }
        .header-title h3 { margin: 0 0 2px 0; font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase; }
        .header-title p { margin: 0; font-size: 8.5px; color: #475569; }
        .meta-info { width: 100%; margin-bottom: 8px; font-size: 8px; border-collapse: collapse; }
        .meta-info td { padding: 2px 0; border: none; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; }
        table.data-table th, table.data-table td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; }
        table.data-table th { background-color: #f1f5f9; color: #0f172a; font-weight: bold; font-size: 7.5px; text-transform: uppercase; }
        table.data-table tr:nth-child(even) { background-color: #f8fafc; }
        .text-center { text-align: center !important; }
        .badge-mask { display: inline-block; padding: 1px 5px; background-color: #fef3c7; color: #92400e; font-weight: bold; border-radius: 3px; font-size: 7.5px; }
        @page { margin: 1cm 1cm 1.5cm 1cm; }
    </style>
</head>
<body>
    @include('reports.partials.header')

    @php
        $masker = \App\Livewire\Patient\Index::class;
        $isMasked = !empty($maskPrivacy);
        $filterList = collect($activeFilters ?? [])->pluck('label')->implode(', ');
    @endphp

    <div class="header-title">
        <h3>LAPORAN DATA MASTER PASIEN</h3>
        <p>Direktori Rekam Medis &amp; Demografi Pasien SIMRS</p>
    </div>

    <table class="meta-info">
        <tr>
            <td style="width: 15%;"><strong>Total Data</strong></td>
            <td style="width: 35%;">: {{ number_format(count($patients), 0, ',', '.') }} pasien @if(!empty($isTruncated)) <span style="color: #b45309;">(dibatasi {{ number_format($maxPdfRows ?? 500, 0, ',', '.') }} dari {{ number_format($totalMatched ?? count($patients), 0, ',', '.') }} data)</span> @endif</td>
            <td style="width: 15%;"><strong>Tanggal Cetak</strong></td>
            <td style="width: 35%;">: {{ $printedAt ?? now()->translatedFormat('d F Y H:i') }} WIB</td>
        </tr>
        <tr>
            <td><strong>Filter Aktif</strong></td>
            <td>: {{ $filterList ?: 'Semua Data' }}{{ !empty($search) ? ' | Pencarian: "' . $search . '"' : '' }}</td>
            <td><strong>Mode Privasi</strong></td>
            <td>:
                @if ($isMasked)
                    <span class="badge-mask">AKTIF (Sensor NIK/RM/Nama)</span>
                @else
                    Tidak Aktif (Identitas Lengkap)
                @endif
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 4%;">No</th>
                <th class="text-center" style="width: 9%;">No. RM</th>
                <th style="width: 18%;">Nama Pasien</th>
                <th style="width: 12%;">NIK</th>
                <th class="text-center" style="width: 8%;">Gender</th>
                <th style="width: 15%;">Tempat, Tgl Lahir</th>
                <th class="text-center" style="width: 7%;">Umur</th>
                <th style="width: 11%;">Jenis Bayar</th>
                <th style="width: 10%;">Jenis Pasien</th>
                <th class="text-center" style="width: 6%;">Tgl Daftar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($patients as $index => $patient)
                @php $d = $patient['data']; @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center" style="font-family: monospace; font-weight: bold;">
                        {{ $isMasked ? $masker::maskText($d['no_rekam_medis'], 'rm') : $d['no_rekam_medis'] }}
                    </td>
                    <td><strong>{{ $isMasked ? $masker::maskText($d['nama'], 'name') : $d['nama'] }}</strong></td>
                    <td style="font-family: monospace;">{{ $isMasked ? $masker::maskText($d['nik'], 'nik') : ($d['nik'] ?: '-') }}</td>
                    <td class="text-center">{{ $d['jenis_kelamin'] }}</td>
                    <td>{{ $d['tempat_lahir'] ?: '-' }}, {{ $d['tanggal_lahir'] }}</td>
                    <td class="text-center">{{ $d['umur'] }}</td>
                    <td>{{ $d['jenis_bayar'] }}</td>
                    <td>{{ $d['jenis_pasien'] }}</td>
                    <td class="text-center">{{ $patient['tgl_daftar'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="color: #94a3b8; padding: 12px;">Tidak ada data pasien sesuai kriteria filter.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('reports.partials.signature', [
        'notes' => $isMasked
            ? '* Identitas pasien pada dokumen ini disamarkan menggunakan Mode Sensor Privasi untuk menjaga kerahasiaan data rekam medis.'
            : '* Dokumen ini memuat data master pasien sesuai filter aktif dari SIMRS Khanza untuk kepentingan administrasi dan verifikasi internal.'
    ])
</body>
</html>
