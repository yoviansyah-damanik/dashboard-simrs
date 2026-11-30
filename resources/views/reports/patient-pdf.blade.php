<!DOCTYPE html>
<html>
<head>
    <title>Data Pasien</title>
    <style>
        body { font-family: sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .header { text-align: center; margin-bottom: 20px; }
        .header h2 { margin: 0; padding: 0; }
        .header p { margin: 5px 0; color: #666; }
        footer {
            position: fixed;
            bottom: -20px;
            left: 0px;
            right: 0px;
            height: 30px;
            text-align: center;
            font-size: 9px;
            color: #777;
        }
        @page {
            margin: 1cm 1cm 2cm 1cm;
        }
    </style>
</head>
<body>
    @include('reports.partials.header')

    <div style="text-align: center; margin-bottom: 12px;">
        <h3 style="margin: 0; font-size: 13px; font-weight: bold; color: #0f172a; text-transform: uppercase;">DATA PASIEN</h3>
        <p style="margin: 3px 0 0 0; font-size: 9px; color: #475569;">Dicetak pada: {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No Rekam Medis</th>
                <th>Nama Pasien</th>
                <th>Jenis Kelamin</th>
                <th>Tempat Lahir</th>
                <th>Tanggal Lahir</th>
                <th>Umur</th>
                <th>Jenis Bayar</th>
                <th>Jenis Pasien</th>
            </tr>
        </thead>
        <tbody>
            @foreach($patients as $index => $patient)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $patient['data']['no_rekam_medis'] }}</td>
                    <td>{{ $patient['data']['nama'] }}</td>
                    <td>{{ $patient['data']['jenis_kelamin'] }}</td>
                    <td>{{ $patient['data']['tempat_lahir'] }}</td>
                    <td>{{ $patient['data']['tanggal_lahir'] }}</td>
                    <td>{{ $patient['data']['umur'] }}</td>
                    <td>{{ $patient['data']['jenis_bayar'] }}</td>
                    <td>{{ $patient['data']['jenis_pasien'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @include('reports.partials.signature')
</body>
</html>
