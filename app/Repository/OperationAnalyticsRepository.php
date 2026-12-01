<?php

namespace App\Repository;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Repositori analitik dan visualisasi data pelayanan kamar bedah (operasi).
 * Mengagregasi data dari tabel booking_operasi, operasi, laporan_operasi, ruang_ok, dokter, dan reg_periksa.
 */
class OperationAnalyticsRepository
{
    const KONEKSI = 'simrs';

    /**
     * Ringkasan KPI operasional, kepatuhan alur (booking -> realisasi -> laporan),
     * permintaan PA, serta rata-rata durasi operasi.
     */
    public static function getSummary(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);
        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime = $endDate . ' 23:59:59';

        // 1. Ringkasan Booking Operasi
        $bookingRow = $db->table('booking_operasi')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->selectRaw("
                COUNT(*) as total_booking,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) as booking_selesai,
                SUM(CASE WHEN status = 'Proses Operasi' THEN 1 ELSE 0 END) as booking_proses,
                SUM(CASE WHEN status = 'Menunggu' THEN 1 ELSE 0 END) as booking_menunggu,
                AVG(
                    CASE
                        WHEN jam_mulai IS NOT NULL AND jam_selesai IS NOT NULL AND jam_selesai > jam_mulai
                        THEN TIMESTAMPDIFF(MINUTE, CONCAT(tanggal, ' ', jam_mulai), CONCAT(tanggal, ' ', jam_selesai))
                        ELSE NULL
                    END
                ) as avg_planned_minutes
            ")
            ->first();

        // 2. Ringkasan Realisasi Operasi (dipisahkan Ranap vs Ralan Poli vs Ralan IGD)
        $operasiRow = $db->table('operasi as o')
            ->leftJoin('reg_periksa as rp', 'o.no_rawat', '=', 'rp.no_rawat')
            ->whereBetween('o.tgl_operasi', [$startDateTime, $endDateTime])
            ->where(function ($q) {
                $q->whereNull('rp.status_lanjut')
                    ->orWhere('rp.status_lanjut', '!=', 'Ralan')
                    ->orWhereNotIn('rp.stts', ['Batal', 'Belum']);
            })
            ->selectRaw("
                COUNT(*) as total_realisasi,
                SUM(CASE WHEN o.status = 'Ranap' THEN 1 ELSE 0 END) as total_ranap,
                SUM(CASE WHEN o.status = 'Ralan' AND COALESCE(rp.kd_poli, '') != 'IGDK' THEN 1 ELSE 0 END) as total_ralan_poli,
                SUM(CASE WHEN o.status = 'Ralan' AND rp.kd_poli = 'IGDK' THEN 1 ELSE 0 END) as total_ralan_igd
            ")
            ->first();

        // 3. Ringkasan Kelengkapan Laporan Operasi, Permintaan PA, & Durasi Aktual
        $laporanRow = $db->table('laporan_operasi')
            ->whereBetween('tanggal', [$startDateTime, $endDateTime])
            ->selectRaw("
                COUNT(*) as total_laporan,
                SUM(CASE WHEN permintaan_pa = 'Ya' THEN 1 ELSE 0 END) as permintaan_pa_ya,
                SUM(CASE WHEN permintaan_pa = 'Tidak' THEN 1 ELSE 0 END) as permintaan_pa_tidak,
                AVG(
                    CASE
                        WHEN selesaioperasi IS NOT NULL AND selesaioperasi > tanggal
                             AND TIMESTAMPDIFF(MINUTE, tanggal, selesaioperasi) BETWEEN 1 AND 720
                        THEN TIMESTAMPDIFF(MINUTE, tanggal, selesaioperasi)
                        ELSE NULL
                    END
                ) as avg_actual_minutes
            ")
            ->first();

        $totalBooking = (int) ($bookingRow->total_booking ?? 0);
        $bookingSelesai = (int) ($bookingRow->booking_selesai ?? 0);
        $bookingProses = (int) ($bookingRow->booking_proses ?? 0);
        $bookingMenunggu = (int) ($bookingRow->booking_menunggu ?? 0);

        $totalRealisasi = (int) ($operasiRow->total_realisasi ?? 0);
        $totalRanap = (int) ($operasiRow->total_ranap ?? 0);
        $totalRalanPoli = (int) ($operasiRow->total_ralan_poli ?? 0);
        $totalRalanIgd = (int) ($operasiRow->total_ralan_igd ?? 0);

        $totalLaporan = (int) ($laporanRow->total_laporan ?? 0);
        $permintaanPaYa = (int) ($laporanRow->permintaan_pa_ya ?? 0);
        $permintaanPaTidak = (int) ($laporanRow->permintaan_pa_tidak ?? 0);

        $realizationRate = $totalBooking > 0 ? min(100, round(($totalRealisasi / $totalBooking) * 100, 1)) : 0;
        $reportComplianceRate = $totalRealisasi > 0 ? min(100, round(($totalLaporan / $totalRealisasi) * 100, 1)) : 0;
        $paRate = $totalLaporan > 0 ? round(($permintaanPaYa / $totalLaporan) * 100, 1) : 0;

        return [
            'total_booking' => $totalBooking,
            'booking_selesai' => $bookingSelesai,
            'booking_proses' => $bookingProses,
            'booking_menunggu' => $bookingMenunggu,
            'total_realisasi' => $totalRealisasi,
            'total_ranap' => $totalRanap,
            'total_ralan_poli' => $totalRalanPoli,
            'total_ralan_igd' => $totalRalanIgd,
            'total_ralan' => $totalRalanPoli + $totalRalanIgd,
            'total_laporan' => $totalLaporan,
            'permintaan_pa_ya' => $permintaanPaYa,
            'permintaan_pa_tidak' => $permintaanPaTidak,
            'pa_rate' => $paRate,
            'realization_rate' => $realizationRate,
            'report_compliance_rate' => $reportComplianceRate,
            'avg_planned_minutes' => round((float) ($bookingRow->avg_planned_minutes ?? 0), 1),
            'avg_actual_minutes' => round((float) ($laporanRow->avg_actual_minutes ?? 0), 1),
        ];
    }

    /**
     * Tren volume operasi adaptif (harian jika rentang <= 45 hari, bulanan jika > 45 hari)
     * lengkap dengan laju pertumbuhan periode-ke-periode (MoM/DoD %).
     */
    public static function getVolumeTrend(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $isMonthly = $start->diffInDays($end) > 45;

        $dateFormatSql = $isMonthly ? "%Y-%m" : "%Y-%m-%d";

        $bookingMap = $db->table('booking_operasi')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->selectRaw("DATE_FORMAT(tanggal, '{$dateFormatSql}') as period_key, COUNT(*) as total")
            ->groupBy('period_key')
            ->pluck('total', 'period_key')
            ->toArray();

        $realisasiRows = $db->table('operasi as o')
            ->leftJoin('reg_periksa as rp', 'o.no_rawat', '=', 'rp.no_rawat')
            ->whereBetween('o.tgl_operasi', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->where(function ($q) {
                $q->whereNull('rp.status_lanjut')
                    ->orWhere('rp.status_lanjut', '!=', 'Ralan')
                    ->orWhereNotIn('rp.stts', ['Batal', 'Belum']);
            })
            ->selectRaw("
                DATE_FORMAT(o.tgl_operasi, '{$dateFormatSql}') as period_key,
                COUNT(*) as total,
                SUM(CASE WHEN o.status = 'Ranap' THEN 1 ELSE 0 END) as ranap,
                SUM(CASE WHEN o.status = 'Ralan' AND COALESCE(rp.kd_poli, '') != 'IGDK' THEN 1 ELSE 0 END) as ralan_poli,
                SUM(CASE WHEN o.status = 'Ralan' AND rp.kd_poli = 'IGDK' THEN 1 ELSE 0 END) as ralan_igd
            ")
            ->groupBy('period_key')
            ->get()
            ->keyBy('period_key');

        $labels = [];
        $bookingSeries = [];
        $realisasiSeries = [];
        $ranapSeries = [];
        $ralanPoliSeries = [];
        $ralanIgdSeries = [];
        $growthSeries = [];

        $cursor = $isMonthly ? $start->copy()->startOfMonth() : $start->copy();
        $endCursor = $isMonthly ? $end->copy()->startOfMonth() : $end->copy();

        $prevVal = null;
        while ($cursor <= $endCursor) {
            $key = $isMonthly ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $label = $isMonthly ? $cursor->translatedFormat('M Y') : $cursor->format('d M');

            $bookingVal = (int) ($bookingMap[$key] ?? 0);
            $row = $realisasiRows->get($key);
            $realVal = (int) ($row->total ?? 0);

            $growth = null;
            if ($prevVal !== null && $prevVal > 0) {
                $growth = round((($realVal - $prevVal) / $prevVal) * 100, 1);
            }
            $prevVal = $realVal;

            $labels[] = $label;
            $bookingSeries[] = $bookingVal;
            $realisasiSeries[] = $realVal;
            $ranapSeries[] = (int) ($row->ranap ?? 0);
            $ralanPoliSeries[] = (int) ($row->ralan_poli ?? 0);
            $ralanIgdSeries[] = (int) ($row->ralan_igd ?? 0);
            $growthSeries[] = $growth;

            $cursor = $isMonthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return [
            'granularity' => $isMonthly ? 'monthly' : 'daily',
            'labels' => $labels,
            'booking' => $bookingSeries,
            'realisasi' => $realisasiSeries,
            'ranap' => $ranapSeries,
            'ralan_poli' => $ralanPoliSeries,
            'ralan_igd' => $ralanIgdSeries,
            'growth' => $growthSeries,
        ];
    }

    /**
     * Utilisasi dan beban ruang kamar bedah (ruang_ok + booking_operasi).
     */
    public static function getRoomUtilization(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);

        $rows = $db->table('booking_operasi as bo')
            ->leftJoin('ruang_ok as r', 'bo.kd_ruang_ok', '=', 'r.kd_ruang_ok')
            ->whereBetween('bo.tanggal', [$startDate, $endDate])
            ->selectRaw("
                COALESCE(bo.kd_ruang_ok, '-') as kd_ruang_ok,
                COALESCE(NULLIF(r.nm_ruang_ok, '-'), NULLIF(r.nm_ruang_ok, ''), 'Belum Ditentukan') as nama_ruang,
                COUNT(*) as total_operasi,
                SUM(CASE WHEN bo.status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN bo.status = 'Proses Operasi' THEN 1 ELSE 0 END) as proses,
                SUM(CASE WHEN bo.status = 'Menunggu' THEN 1 ELSE 0 END) as menunggu,
                SUM(
                    CASE
                        WHEN bo.jam_mulai IS NOT NULL AND bo.jam_selesai IS NOT NULL AND bo.jam_selesai > bo.jam_mulai
                        THEN TIMESTAMPDIFF(MINUTE, CONCAT(bo.tanggal, ' ', bo.jam_mulai), CONCAT(bo.tanggal, ' ', bo.jam_selesai))
                        ELSE 0
                    END
                ) as total_menit
            ")
            ->groupBy('bo.kd_ruang_ok', 'r.nm_ruang_ok')
            ->orderByDesc('total_operasi')
            ->get();

        $grandTotal = (int) $rows->sum('total_operasi');

        return $rows->map(function ($row) use ($grandTotal) {
            $total = (int) $row->total_operasi;
            $totalMenit = (int) $row->total_menit;

            return [
                'kd_ruang_ok' => $row->kd_ruang_ok,
                'nama_ruang' => $row->nama_ruang,
                'total_operasi' => $total,
                'selesai' => (int) $row->selesai,
                'proses' => (int) $row->proses,
                'menunggu' => (int) $row->menunggu,
                'total_jam' => round($totalMenit / 60, 1),
                'avg_menit' => $total > 0 ? round($totalMenit / $total, 1) : 0,
                'share' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0,
            ];
        })->values()->toArray();
    }

    /**
     * Distribusi jam sibuk (peak operating hours) berdasarkan jam mulai operasi.
     */
    public static function getPeakHours(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);

        $rows = $db->table('booking_operasi')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereNotNull('jam_mulai')
            ->selectRaw("HOUR(jam_mulai) as jam, COUNT(*) as total")
            ->groupBy('jam')
            ->pluck('total', 'jam')
            ->toArray();

        $labels = [];
        $values = [];
        $peakHour = null;
        $peakCount = 0;

        for ($h = 7; $h <= 22; $h++) {
            $label = sprintf('%02d:00', $h);
            $count = (int) ($rows[$h] ?? 0);
            $labels[] = $label;
            $values[] = $count;

            if ($count > $peakCount) {
                $peakCount = $count;
                $peakHour = $label;
            }
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'peak_hour' => $peakHour ?? '-',
            'peak_count' => $peakCount,
        ];
    }

    /**
     * Kinerja dan beban kerja Top Dokter Operator berdasarkan realisasi operasi.
     */
    public static function getOperatorPerformance(string $startDate, string $endDate, int $limit = 10): array
    {
        $db = DB::connection(self::KONEKSI);
        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime = $endDate . ' 23:59:59';

        $rows = $db->table('operasi as o')
            ->leftJoin('dokter as d', 'o.operator1', '=', 'd.kd_dokter')
            ->leftJoin('paket_operasi as p', 'o.kode_paket', '=', 'p.kode_paket')
            ->whereBetween('o.tgl_operasi', [$startDateTime, $endDateTime])
            ->whereNotNull('o.operator1')
            ->where('o.operator1', '!=', '-')
            ->where('o.operator1', '!=', '')
            ->selectRaw("
                o.operator1 as kd_dokter,
                COALESCE(d.nm_dokter, o.operator1) as nama_dokter,
                COUNT(*) as total_operasi,
                SUM(CASE WHEN COALESCE(NULLIF(o.kategori, '-'), p.kategori) = 'Khusus' THEN 1 ELSE 0 END) as khusus,
                SUM(CASE WHEN COALESCE(NULLIF(o.kategori, '-'), p.kategori) = 'Besar' THEN 1 ELSE 0 END) as besar,
                SUM(CASE WHEN COALESCE(NULLIF(o.kategori, '-'), p.kategori) = 'Sedang' THEN 1 ELSE 0 END) as sedang,
                SUM(CASE WHEN COALESCE(NULLIF(o.kategori, '-'), p.kategori) = 'Kecil' THEN 1 ELSE 0 END) as kecil,
                SUM(CASE WHEN o.status = 'Ranap' THEN 1 ELSE 0 END) as ranap,
                SUM(CASE WHEN o.status = 'Ralan' THEN 1 ELSE 0 END) as ralan
            ")
            ->groupBy('o.operator1', 'd.nm_dokter')
            ->orderByDesc('total_operasi')
            ->limit($limit)
            ->get();

        $totalAll = (int) $rows->sum('total_operasi');

        return $rows->map(function ($row) use ($totalAll) {
            $total = (int) $row->total_operasi;
            $khusus = (int) $row->khusus;
            $besar = (int) $row->besar;
            $sedang = (int) $row->sedang;
            $kecil = (int) $row->kecil;
            $lainnya = max(0, $total - ($khusus + $besar + $sedang + $kecil));

            return [
                'kd_dokter' => $row->kd_dokter,
                'nama_dokter' => $row->nama_dokter,
                'total_operasi' => $total,
                'khusus' => $khusus,
                'besar' => $besar,
                'sedang' => $sedang,
                'kecil' => $kecil,
                'lainnya' => $lainnya,
                'ranap' => (int) $row->ranap,
                'ralan' => (int) $row->ralan,
                'share' => $totalAll > 0 ? round(($total / $totalAll) * 100, 1) : 0,
            ];
        })->values()->toArray();
    }

    /**
     * Analitik Dokter Anestesi dan distribusi Jenis Anestesi (dengan normalisasi teks SIMRS).
     */
    public static function getAnesthesiaAnalytics(string $startDate, string $endDate, int $limit = 8): array
    {
        $db = DB::connection(self::KONEKSI);
        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime = $endDate . ' 23:59:59';

        // 1. Top Dokter Anestesi
        $doctorRows = $db->table('operasi as o')
            ->leftJoin('dokter as d', 'o.dokter_anestesi', '=', 'd.kd_dokter')
            ->whereBetween('o.tgl_operasi', [$startDateTime, $endDateTime])
            ->whereNotNull('o.dokter_anestesi')
            ->where('o.dokter_anestesi', '!=', '-')
            ->where('o.dokter_anestesi', '!=', '')
            ->selectRaw("
                o.dokter_anestesi as kd_dokter,
                COALESCE(d.nm_dokter, o.dokter_anestesi) as nama_dokter,
                COUNT(*) as total_operasi
            ")
            ->groupBy('o.dokter_anestesi', 'd.nm_dokter')
            ->orderByDesc('total_operasi')
            ->limit($limit)
            ->get();

        $totalDocOps = (int) $doctorRows->sum('total_operasi');
        $doctors = $doctorRows->map(fn($r) => [
            'kd_dokter' => $r->kd_dokter,
            'nama_dokter' => $r->nama_dokter,
            'total_operasi' => (int) $r->total_operasi,
            'share' => $totalDocOps > 0 ? round(((int) $r->total_operasi / $totalDocOps) * 100, 1) : 0,
        ])->values()->toArray();

        // 2. Distribusi Jenis Anestesi (normalisasi variasi input free-text)
        $rawTypes = $db->table('operasi')
            ->whereBetween('tgl_operasi', [$startDateTime, $endDateTime])
            ->selectRaw('jenis_anasthesi, COUNT(*) as total')
            ->groupBy('jenis_anasthesi')
            ->get();

        $normalized = [];
        foreach ($rawTypes as $row) {
            $group = self::normalizeAnesthesiaType((string) ($row->jenis_anasthesi ?? ''));
            $normalized[$group] = ($normalized[$group] ?? 0) + (int) $row->total;
        }
        arsort($normalized);

        $totalTypes = array_sum($normalized);
        $types = [];
        foreach ($normalized as $label => $count) {
            $types[] = [
                'jenis' => $label,
                'total' => $count,
                'share' => $totalTypes > 0 ? round(($count / $totalTypes) * 100, 1) : 0,
            ];
        }

        return [
            'doctors' => $doctors,
            'types' => $types,
        ];
    }

    /**
     * Normalisasi label free-text jenis anestesi di SIMRS Khanza.
     */
    public static function normalizeAnesthesiaType(string $raw): string
    {
        $val = strtoupper(trim($raw));
        if ($val === '' || $val === '-' || $val === 'TIDAK ADA') {
            return 'Tidak Tercatat';
        }
        if (str_contains($val, 'SPIN') || str_contains($val, 'SOINAL') || str_contains($val, 'SPNAL') || str_contains($val, 'SAB') || str_contains($val, 'EPIDURAL')) {
            return 'Spinal / Regional';
        }
        if (str_contains($val, 'UMUM') || str_contains($val, 'GA') || str_contains($val, 'GENERAL') || str_contains($val, 'TOTAL') || str_contains($val, 'TIVA') || str_contains($val, 'INTUB')) {
            return 'Umum (GA)';
        }
        if (str_contains($val, 'LOKAL') || str_contains($val, 'LOCAL') || str_contains($val, 'TOPIKAL')) {
            return 'Lokal';
        }

        return ucwords(strtolower($val));
    }

    /**
     * Agregasi kategori realisasi operasi (RL 3.12: Khusus, Besar, Sedang, Kecil, dll).
     */
    public static function getRealizationCategoryBreakdown(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);

        $rows = $db->table('operasi as o')
            ->leftJoin('paket_operasi as p', 'o.kode_paket', '=', 'p.kode_paket')
            ->whereBetween('o.tgl_operasi', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw("
                COALESCE(NULLIF(o.kategori, '-'), NULLIF(o.kategori, ''), NULLIF(p.kategori, '-'), NULLIF(p.kategori, ''), 'Lainnya') as kategori,
                COUNT(*) as total
            ")
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        $grandTotal = (int) $rows->sum('total');

        return $rows->map(fn($r) => [
            'kategori' => $r->kategori,
            'total' => (int) $r->total,
            'share' => $grandTotal > 0 ? round(((int) $r->total / $grandTotal) * 100, 1) : 0,
        ])->values()->toArray();
    }

    /**
     * Tahap 2: Analisis perbandingan durasi rencana (booking_operasi) vs aktual (laporan_operasi)
     * per kategori tindakan, termasuk Overrun Rate dan On-Time Rate.
     */
    public static function getDurationComparison(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);

        // Hanya membandingkan pasangan jadwal dan laporan yang memiliki durasi valid (5 s/d 720 menit)
        $rows = $db->table('booking_operasi as bo')
            ->join('laporan_operasi as lo', 'bo.no_rawat', '=', 'lo.no_rawat')
            ->leftJoin('paket_operasi as p', 'bo.kode_paket', '=', 'p.kode_paket')
            ->whereBetween('bo.tanggal', [$startDate, $endDate])
            ->whereRaw("bo.jam_mulai IS NOT NULL AND bo.jam_selesai IS NOT NULL AND bo.jam_selesai > bo.jam_mulai")
            ->whereRaw("lo.selesaioperasi IS NOT NULL AND lo.selesaioperasi > lo.tanggal")
            ->whereRaw("TIMESTAMPDIFF(MINUTE, CONCAT(bo.tanggal, ' ', bo.jam_mulai), CONCAT(bo.tanggal, ' ', bo.jam_selesai)) BETWEEN 5 AND 720")
            ->whereRaw("TIMESTAMPDIFF(MINUTE, lo.tanggal, lo.selesaioperasi) BETWEEN 5 AND 720")
            ->selectRaw("
                COALESCE(NULLIF(p.kategori, '-'), NULLIF(p.kategori, ''), 'Lainnya') as kategori,
                COUNT(*) as total_sample,
                AVG(TIMESTAMPDIFF(MINUTE, CONCAT(bo.tanggal, ' ', bo.jam_mulai), CONCAT(bo.tanggal, ' ', bo.jam_selesai))) as avg_planned,
                AVG(TIMESTAMPDIFF(MINUTE, lo.tanggal, lo.selesaioperasi)) as avg_actual,
                SUM(
                    CASE
                        WHEN TIMESTAMPDIFF(MINUTE, lo.tanggal, lo.selesaioperasi) > TIMESTAMPDIFF(MINUTE, CONCAT(bo.tanggal, ' ', bo.jam_mulai), CONCAT(bo.tanggal, ' ', bo.jam_selesai))
                        THEN 1 ELSE 0
                    END
                ) as overrun_count
            ")
            ->groupBy('kategori')
            ->orderByDesc('total_sample')
            ->get();

        $totalSample = 0;
        $totalOverrun = 0;
        $weightedPlanned = 0.0;
        $weightedActual = 0.0;

        $categories = $rows->map(function ($r) use (&$totalSample, &$totalOverrun, &$weightedPlanned, &$weightedActual) {
            $sample = (int) $r->total_sample;
            $planned = round((float) $r->avg_planned, 1);
            $actual = round((float) $r->avg_actual, 1);
            $overrun = (int) $r->overrun_count;
            $onTime = max(0, $sample - $overrun);

            $totalSample += $sample;
            $totalOverrun += $overrun;
            $weightedPlanned += $planned * $sample;
            $weightedActual += $actual * $sample;

            return [
                'kategori' => $r->kategori,
                'total_sample' => $sample,
                'avg_planned' => $planned,
                'avg_actual' => $actual,
                'variance' => round($actual - $planned, 1),
                'overrun_count' => $overrun,
                'overrun_rate' => $sample > 0 ? round(($overrun / $sample) * 100, 1) : 0,
                'ontime_rate' => $sample > 0 ? round(($onTime / $sample) * 100, 1) : 0,
            ];
        })->values()->toArray();

        $overallPlanned = $totalSample > 0 ? round($weightedPlanned / $totalSample, 1) : 0;
        $overallActual = $totalSample > 0 ? round($weightedActual / $totalSample, 1) : 0;
        $overallOverrunRate = $totalSample > 0 ? round(($totalOverrun / $totalSample) * 100, 1) : 0;

        return [
            'summary' => [
                'total_sample' => $totalSample,
                'avg_planned' => $overallPlanned,
                'avg_actual' => $overallActual,
                'variance' => round($overallActual - $overallPlanned, 1),
                'overrun_count' => $totalOverrun,
                'overrun_rate' => $overallOverrunRate,
                'ontime_rate' => $totalSample > 0 ? round(100 - $overallOverrunRate, 1) : 0,
            ],
            'categories' => $categories,
        ];
    }

    /**
     * Tahap 2: Matriks Heatmap Hari (Senin-Minggu) x Jam Mulai (07:00-21:00) kamar bedah.
     */
    public static function getScheduleHeatmap(string $startDate, string $endDate): array
    {
        $db = DB::connection(self::KONEKSI);

        // MySQL DAYOFWEEK: 1=Minggu, 2=Senin, ..., 7=Sabtu
        $rows = $db->table('booking_operasi')
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->whereNotNull('jam_mulai')
            ->selectRaw("DAYOFWEEK(tanggal) as dow, HOUR(jam_mulai) as jam, COUNT(*) as total")
            ->groupBy('dow', 'jam')
            ->get();

        // Urutan tampilan: Senin (2) s/d Minggu (1)
        $dayOrder = [
            2 => 'Senin',
            3 => 'Selasa',
            4 => 'Rabu',
            5 => 'Kamis',
            6 => 'Jumat',
            7 => 'Sabtu',
            1 => 'Minggu',
        ];
        $hours = range(7, 21);

        $matrix = [];
        $dayTotals = [];
        foreach ($dayOrder as $dow => $dayName) {
            $matrix[$dow] = [];
            $dayTotals[$dow] = 0;
            foreach ($hours as $h) {
                $matrix[$dow][$h] = 0;
            }
        }

        $maxCount = 0;
        $peakSlot = '-';
        $peakSlotCount = 0;

        foreach ($rows as $r) {
            $dow = (int) $r->dow;
            $h = (int) $r->jam;
            $cnt = (int) $r->total;
            if (isset($matrix[$dow][$h])) {
                $matrix[$dow][$h] = $cnt;
                $dayTotals[$dow] += $cnt;
                if ($cnt > $maxCount) {
                    $maxCount = $cnt;
                    $peakSlotCount = $cnt;
                    $peakSlot = $dayOrder[$dow] . ' ' . sprintf('%02d:00', $h);
                }
            }
        }

        $busiestDay = '-';
        $busiestDayCount = 0;
        foreach ($dayOrder as $dow => $dayName) {
            if ($dayTotals[$dow] > $busiestDayCount) {
                $busiestDayCount = $dayTotals[$dow];
                $busiestDay = $dayName;
            }
        }

        $rowsFormatted = [];
        foreach ($dayOrder as $dow => $dayName) {
            $cells = [];
            foreach ($hours as $h) {
                $val = $matrix[$dow][$h];
                $intensity = $maxCount > 0 ? round($val / $maxCount, 2) : 0;
                $cells[] = [
                    'hour' => sprintf('%02d:00', $h),
                    'count' => $val,
                    'intensity' => $intensity,
                ];
            }
            $rowsFormatted[] = [
                'day' => $dayName,
                'total' => $dayTotals[$dow],
                'cells' => $cells,
            ];
        }

        return [
            'hours' => array_map(fn($h) => sprintf('%02d', $h), $hours),
            'rows' => $rowsFormatted,
            'max_count' => $maxCount,
            'peak_slot' => $peakSlot,
            'peak_slot_count' => $peakSlotCount,
            'busiest_day' => $busiestDay,
            'busiest_day_count' => $busiestDayCount,
        ];
    }

    /**
     * Tahap 2: Analitik finansial, komposisi komponen biaya, tren pendapatan, dan Top 10 Pareto paket operasi.
     */
    public static function getFinancialAnalytics(string $startDate, string $endDate, int $topLimit = 10): array
    {
        $db = DB::connection(self::KONEKSI);
        $startDateTime = $startDate . ' 00:00:00';
        $endDateTime = $endDate . ' 23:59:59';

        $jasaOperatorSql = "COALESCE(o.biayaoperator1,0) + COALESCE(o.biayaoperator2,0) + COALESCE(o.biayaoperator3,0)";
        $jasaAnestesiSql = "COALESCE(o.biayadokter_anestesi,0) + COALESCE(o.biayaasisten_anestesi,0) + COALESCE(o.biayaasisten_anestesi2,0)";
        $jasaTimLainSql = "COALESCE(o.biayaasisten_operator1,0) + COALESCE(o.biayaasisten_operator2,0) + COALESCE(o.biayaasisten_operator3,0) + COALESCE(o.biayainstrumen,0) + COALESCE(o.biayabidan,0) + COALESCE(o.biayabidan2,0) + COALESCE(o.biayabidan3,0) + COALESCE(o.biayaperawat_luar,0) + COALESCE(o.biaya_omloop,0) + COALESCE(o.biaya_omloop2,0) + COALESCE(o.biaya_omloop3,0) + COALESCE(o.biaya_omloop4,0) + COALESCE(o.biaya_omloop5,0) + COALESCE(o.biayadokter_anak,0) + COALESCE(o.biayaperawaat_resusitas,0) + COALESCE(o.biaya_dokter_pjanak,0) + COALESCE(o.biaya_dokter_umum,0)";
        $sewaAlatSql = "COALESCE(o.biayasewaok,0) + COALESCE(o.biayaalat,0) + COALESCE(o.akomodasi,0) + COALESCE(o.biayasarpras,0)";
        $bagianRsSql = "COALESCE(o.bagian_rs,0)";
        $totalRowSql = "({$jasaOperatorSql} + {$jasaAnestesiSql} + {$jasaTimLainSql} + {$sewaAlatSql} + {$bagianRsSql})";

        // 1. Ringkasan Komponen Biaya
        $sumRow = $db->table('operasi as o')
            ->whereBetween('o.tgl_operasi', [$startDateTime, $endDateTime])
            ->selectRaw("
                COUNT(*) as total_operasi,
                SUM({$jasaOperatorSql}) as jasa_operator,
                SUM({$jasaAnestesiSql}) as jasa_anestesi,
                SUM({$jasaTimLainSql}) as jasa_tim_lain,
                SUM({$sewaAlatSql}) as sewa_alat_sarpras,
                SUM({$bagianRsSql}) as bagian_rs,
                SUM({$totalRowSql}) as total_revenue
            ")
            ->first();

        $totalOps = (int) ($sumRow->total_operasi ?? 0);
        $totalRevenue = (float) ($sumRow->total_revenue ?? 0);
        $avgRevenue = $totalOps > 0 ? round($totalRevenue / $totalOps, 0) : 0;

        $rawComponents = [
            ['key' => 'jasa_operator', 'label' => 'Jasa Dokter Operator', 'amount' => (float) ($sumRow->jasa_operator ?? 0), 'color' => '#10b981'],
            ['key' => 'sewa_alat_sarpras', 'label' => 'Sewa OK, Alat & Sarpras', 'amount' => (float) ($sumRow->sewa_alat_sarpras ?? 0), 'color' => '#6366f1'],
            ['key' => 'jasa_anestesi', 'label' => 'Jasa Tim Anestesi', 'amount' => (float) ($sumRow->jasa_anestesi ?? 0), 'color' => '#0ea5e9'],
            ['key' => 'jasa_tim_lain', 'label' => 'Jasa Asisten & Perawat OK', 'amount' => (float) ($sumRow->jasa_tim_lain ?? 0), 'color' => '#f59e0b'],
            ['key' => 'bagian_rs', 'label' => 'Bagian Rumah Sakit', 'amount' => (float) ($sumRow->bagian_rs ?? 0), 'color' => '#ec4899'],
        ];

        $components = array_map(function ($comp) use ($totalRevenue) {
            $comp['share'] = $totalRevenue > 0 ? round(($comp['amount'] / $totalRevenue) * 100, 1) : 0;
            return $comp;
        }, $rawComponents);

        // 2. Top Paket Penyumbang Pendapatan Terbesar (Pareto)
        $topRows = $db->table('operasi as o')
            ->leftJoin('paket_operasi as p', 'o.kode_paket', '=', 'p.kode_paket')
            ->whereBetween('o.tgl_operasi', [$startDateTime, $endDateTime])
            ->selectRaw("
                o.kode_paket,
                COALESCE(p.nm_perawatan, o.kode_paket) as nama_paket,
                COALESCE(NULLIF(o.kategori, '-'), NULLIF(p.kategori, '-'), 'Lainnya') as kategori,
                COUNT(*) as volume,
                SUM({$totalRowSql}) as total_revenue
            ")
            ->groupBy('o.kode_paket', 'p.nm_perawatan', 'o.kategori', 'p.kategori')
            ->orderByDesc('total_revenue')
            ->limit($topLimit)
            ->get();

        $cumulative = 0.0;
        $topPackages = $topRows->map(function ($r) use ($totalRevenue, &$cumulative) {
            $rev = (float) $r->total_revenue;
            $vol = (int) $r->volume;
            $share = $totalRevenue > 0 ? round(($rev / $totalRevenue) * 100, 1) : 0;
            $cumulative = min(100, round($cumulative + $share, 1));

            return [
                'kode_paket' => $r->kode_paket,
                'nama_paket' => $r->nama_paket,
                'kategori' => $r->kategori,
                'volume' => $vol,
                'total_revenue' => $rev,
                'avg_revenue' => $vol > 0 ? round($rev / $vol, 0) : 0,
                'share' => $share,
                'cumulative_share' => $cumulative,
            ];
        })->values()->toArray();

        // 3. Tren Pendapatan (adaptif harian/bulanan)
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        $isMonthly = $start->diffInDays($end) > 45;
        $dateFormatSql = $isMonthly ? "%Y-%m" : "%Y-%m-%d";

        $revMap = $db->table('operasi as o')
            ->whereBetween('o.tgl_operasi', [$startDateTime, $endDateTime])
            ->selectRaw("DATE_FORMAT(o.tgl_operasi, '{$dateFormatSql}') as period_key, SUM({$totalRowSql}) as revenue")
            ->groupBy('period_key')
            ->pluck('revenue', 'period_key')
            ->toArray();

        $trendLabels = [];
        $trendValues = [];
        $cursor = $isMonthly ? $start->copy()->startOfMonth() : $start->copy();
        $endCursor = $isMonthly ? $end->copy()->startOfMonth() : $end->copy();

        while ($cursor <= $endCursor) {
            $key = $isMonthly ? $cursor->format('Y-m') : $cursor->format('Y-m-d');
            $trendLabels[] = $isMonthly ? $cursor->translatedFormat('M Y') : $cursor->format('d M');
            $trendValues[] = round((float) ($revMap[$key] ?? 0), 0);
            $cursor = $isMonthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return [
            'summary' => [
                'total_operasi' => $totalOps,
                'total_revenue' => $totalRevenue,
                'avg_revenue' => $avgRevenue,
            ],
            'components' => $components,
            'top_packages' => $topPackages,
            'revenue_trend' => [
                'granularity' => $isMonthly ? 'monthly' : 'daily',
                'labels' => $trendLabels,
                'values' => $trendValues,
            ],
        ];
    }
}
