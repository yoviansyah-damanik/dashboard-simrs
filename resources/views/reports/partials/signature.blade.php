@php
    $hospitalProfile = \App\Helpers\ReportHelper::getHospitalProfile();
    $cityName = $city ?? ($hospitalProfile['kabupaten'] ?? ($profil['kabupaten'] ?? ($profile->kota ?? 'Padangsidimpuan')));
    $signDate = $signDate ?? now()->translatedFormat('d F Y');
    $signerName = $signerName ?? ($printedBy ?? (auth()->user()->name ?? ''));
@endphp

<table style="width: 100%; border-collapse: collapse; margin-top: 25px; border: none; page-break-inside: avoid; font-size: 8.5px;">
    <tr style="background: none;">
        <td style="width: 65%; border: none; vertical-align: top; text-align: left;">
            @if (!empty($notes))
                <div style="font-size: 7.5px; color: #64748b; line-height: 1.4;">
                    {!! $notes !!}
                </div>
            @endif
        </td>
        <td style="width: 35%; border: none; text-align: center; vertical-align: top;">
            <div>{{ $cityName }}, {{ $signDate }}</div>
            <div style="font-weight: bold; margin-top: 3px;">Koordinator Unit SIMRS</div>
            <div style="height: 45px;"></div>
            <div style="font-weight: bold; text-decoration: underline; display: inline-block;">
                {{ !empty($signerName) ? $signerName : '( .................................................... )' }}
            </div>
            <div style="font-size: 7.5px; color: #64748b; margin-top: 2px;">NIP / NRP. .................................................</div>
        </td>
    </tr>
</table>
