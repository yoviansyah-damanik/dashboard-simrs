<?php

namespace App\Repository;

use App\Helpers\DateHelper;
use App\Models\LabExam;
use App\Models\Patient;
use App\Models\RegisteredPatient;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

interface LaboratoryInterface {}

class LaboratoryRepository implements LaboratoryInterface
{
    const LIMIT_DEFAULT = 25;

    /**
     * Ambil data pemeriksaan laboratorium
     */
    public static function getAll(
        string $startDate,
        string $endDate,
        int $limit = self::LIMIT_DEFAULT,
        ?string $search = null,
        ?string $status = null,
        ?string $kategori = null,
        ?string $gender = null
    ): LengthAwarePaginator | \Illuminate\Support\Collection {
        $pmlSub = DB::connection('simrs')->table('permintaan_lab')
            ->select('no_rawat', 'tgl_hasil', 'jam_hasil', DB::raw('MAX(dokter_perujuk) as dokter_perujuk'))
            ->groupBy('no_rawat', 'tgl_hasil', 'jam_hasil');

        $query = DB::connection('simrs')
            ->table('periksa_lab as pl')
            ->join('reg_periksa as rp', 'pl.no_rawat', '=', 'rp.no_rawat')
            ->join('pasien as p', 'rp.no_rkm_medis', '=', 'p.no_rkm_medis')
            ->join('jns_perawatan_lab as jpl', 'pl.kd_jenis_prw', '=', 'jpl.kd_jenis_prw')
            ->leftJoinSub($pmlSub, 'pml', function ($join) {
                $join->on('pl.no_rawat', '=', 'pml.no_rawat')
                    ->on('pl.tgl_periksa', '=', 'pml.tgl_hasil')
                    ->on('pl.jam', '=', 'pml.jam_hasil');
            })
            ->leftJoin('dokter as d', DB::raw('COALESCE(pml.dokter_perujuk, pl.dokter_perujuk)'), '=', 'd.kd_dokter')
            ->select([
                'pl.no_rawat',
                'pl.kd_jenis_prw',
                'pl.tgl_periksa',
                'pl.jam',
                'pl.biaya',
                'pl.status',
                'pl.kategori',
                'jpl.nm_perawatan as jenis_pemeriksaan',
                'rp.no_rkm_medis',
                'p.nm_pasien as nama_pasien',
                'p.jk as jenis_kelamin',
                'd.nm_dokter as nama_dokter_perujuk',
            ])
            ->whereBetween('pl.tgl_periksa', [$startDate, $endDate]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('p.nm_pasien', 'like', "%$search%")
                    ->orWhere('rp.no_rkm_medis', 'like', "%$search%")
                    ->orWhere('pl.no_rawat', 'like', "%$search%");
            });
        }

        if ($status && $status !== 'semua') {
            $query->where('pl.status', $status);
        }

        if ($kategori && $kategori !== 'semua') {
            $query->where('pl.kategori', $kategori);
        }

        if ($gender && $gender !== 'semua') {
            $query->where('p.jk', $gender);
        }

        $query->orderByDesc('pl.tgl_periksa')->orderByDesc('pl.jam');

        $result = $limit > 0 ? $query->paginate($limit) : $query->get();

        $collection = $result instanceof LengthAwarePaginator ? $result->getCollection() : $result;

        $collection->transform(fn($row) => self::mapping($row));

        return $result;
    }

    private static function mapping(object $row): array
    {
        return [
            'layanan' => [
                'no_rawat' => $row->no_rawat,
                'kode_jenis_perawatan' => $row->kd_jenis_prw,
                'jenis_pemeriksaan' => $row->jenis_pemeriksaan,
                'tgl_periksa' => DateHelper::dateFormat($row->tgl_periksa, isTranslated: true, translatedFormat: 'd F Y'),
                'tgl_periksa_raw' => $row->tgl_periksa,
                'jam' => $row->jam,
                'biaya' => $row->biaya,
                'status' => ucfirst(strtolower($row->status)),
                'kategori' => $row->kategori,
            ],
            'pasien' => [
                'no_rekam_medis' => $row->no_rkm_medis,
                'nama' => $row->nama_pasien,
                'jenis_kelamin' => $row->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
            ],
            'dokter' => [
                'nama_dokter' => $row->nama_dokter_perujuk ?? '-',
            ],
        ];
    }

    public static function getLabStatuses(): array
    {
        return [
            ['title' => 'Semua', 'value' => 'semua'],
            ...collect(LabExam::KELOMPOK_STATUS)->map(fn($s) => ['title' => $s, 'value' => $s])->toArray(),
        ];
    }

    public static function getLabKategori(): array
    {
        return [
            ['title' => 'Semua', 'value' => 'semua'],
            ...collect(LabExam::KELOMPOK_KATEGORI)->map(fn($k) => ['title' => $k, 'value' => $k])->toArray(),
        ];
    }

    /**
     * Ambil data rekapitulasi dan analisis diagnostik laboratorium
     */
    public static function getRecapData(?string $startDate = null, ?string $endDate = null): array
    {
        $base = DB::connection('simrs')->table('periksa_lab as pl')
            ->when($startDate && $endDate, fn($q) => $q->whereBetween('pl.tgl_periksa', [$startDate, $endDate]));

        $totalPemeriksaan = (clone $base)->count();

        $uniquePatients = (clone $base)
            ->join('reg_periksa as rp', 'pl.no_rawat', '=', 'rp.no_rawat')
            ->distinct('rp.no_rkm_medis')
            ->count('rp.no_rkm_medis');

        $statusStats = (clone $base)
            ->selectRaw('sum(case when pl.status = "Ralan" then 1 else 0 end) as ralan, sum(case when pl.status = "Ranap" then 1 else 0 end) as ranap')
            ->first();

        $kategoriStats = (clone $base)
            ->select('pl.kategori', DB::raw('count(*) as total'))
            ->groupBy('pl.kategori')
            ->get();

        $topPemeriksaan = (clone $base)
            ->join('jns_perawatan_lab as jpl', 'pl.kd_jenis_prw', '=', 'jpl.kd_jenis_prw')
            ->select('jpl.nm_perawatan', DB::raw('count(*) as total'))
            ->groupBy('jpl.nm_perawatan')
            ->orderByDesc('total')
            ->take(10)
            ->get();

        // Dokter pengirim diambil dari permintaan_lab.dokter_perujuk
        $pmlSub = DB::connection('simrs')->table('permintaan_lab')
            ->select('no_rawat', 'tgl_hasil', 'jam_hasil', DB::raw('MAX(dokter_perujuk) as dokter_perujuk'))
            ->groupBy('no_rawat', 'tgl_hasil', 'jam_hasil');

        $topDokter = (clone $base)
            ->leftJoinSub($pmlSub, 'pml', function ($join) {
                $join->on('pl.no_rawat', '=', 'pml.no_rawat')
                    ->on('pl.tgl_periksa', '=', 'pml.tgl_hasil')
                    ->on('pl.jam', '=', 'pml.jam_hasil');
            })
            ->leftJoin('dokter as d', DB::raw('COALESCE(pml.dokter_perujuk, pl.dokter_perujuk)'), '=', 'd.kd_dokter')
            ->select(DB::raw('COALESCE(d.nm_dokter, pml.dokter_perujuk, pl.dokter_perujuk, "-") as nama_dokter'), DB::raw('count(*) as total'))
            ->groupBy('nama_dokter')
            ->orderByDesc('total')
            ->take(10)
            ->get();

        $topPenjamin = (clone $base)
            ->join('reg_periksa as rp', 'pl.no_rawat', '=', 'rp.no_rawat')
            ->join('penjab as pj', 'rp.kd_pj', '=', 'pj.kd_pj')
            ->select('pj.png_jawab', DB::raw('count(*) as total'))
            ->groupBy('pj.png_jawab')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        $trendData = self::getTrendData((clone $base), 'pl.tgl_periksa', $startDate, $endDate);
        $sampleStats = self::getSampleAnalytics($startDate, $endDate);

        // Pemisahan Ralan Poli vs IGD
        $ralanBreakdown = (clone $base)
            ->join('reg_periksa as rp', 'pl.no_rawat', '=', 'rp.no_rawat')
            ->where('pl.status', 'Ralan')
            ->selectRaw("
                SUM(CASE WHEN rp.kd_poli != 'IGDK' THEN 1 ELSE 0 END) as poli,
                SUM(CASE WHEN rp.kd_poli = 'IGDK' THEN 1 ELSE 0 END) as igd
            ")
            ->first();

        return [
            'total_pemeriksaan' => $totalPemeriksaan,
            'unique_patients' => $uniquePatients,
            'status' => [
                'ralan' => (int) ($statusStats->ralan ?? 0),
                'ralan_poli' => (int) ($ralanBreakdown->poli ?? 0),
                'ralan_igd' => (int) ($ralanBreakdown->igd ?? 0),
                'ranap' => (int) ($statusStats->ranap ?? 0),
            ],
            'sample_stats' => $sampleStats,
            'kategori' => $kategoriStats,
            'top_pemeriksaan' => $topPemeriksaan,
            'top_dokter' => $topDokter,
            'top_penjamin' => $topPenjamin,
            'charts' => [
                'trend' => [
                    'labels' => $trendData['labels'],
                    'datasets' => [
                        [
                            'label' => 'Total Pemeriksaan',
                            'data' => $trendData['totals'],
                            'borderColor' => '#059669',
                            'backgroundColor' => 'rgba(5, 150, 105, 0.12)',
                            'fill' => true,
                            'tension' => 0.4,
                        ],
                        [
                            'label' => 'Rawat Jalan',
                            'data' => $trendData['ralan'],
                            'borderColor' => '#0284c7',
                            'backgroundColor' => 'transparent',
                            'borderDash' => [4, 4],
                            'tension' => 0.4,
                        ],
                        [
                            'label' => 'Rawat Inap',
                            'data' => $trendData['ranap'],
                            'borderColor' => '#8b5cf6',
                            'backgroundColor' => 'transparent',
                            'borderDash' => [2, 2],
                            'tension' => 0.4,
                        ],
                    ],
                ],
                'status' => [
                    'labels' => ['Rawat Jalan', 'Rawat Inap'],
                    'datasets' => [[
                        'data' => [(int) ($statusStats->ralan ?? 0), (int) ($statusStats->ranap ?? 0)],
                        'backgroundColor' => ['#0284c7', '#8b5cf6'],
                    ]],
                ],
                'top_pemeriksaan' => [
                    'labels' => $topPemeriksaan->pluck('nm_perawatan')->toArray(),
                    'datasets' => [[
                        'label' => 'Jumlah Pemeriksaan',
                        'data' => $topPemeriksaan->pluck('total')->toArray(),
                        'backgroundColor' => '#10b981',
                        'borderRadius' => 6,
                    ]],
                ],
                'top_penjamin' => [
                    'labels' => $topPenjamin->pluck('png_jawab')->toArray(),
                    'datasets' => [[
                        'label' => 'Pemeriksaan',
                        'data' => $topPenjamin->pluck('total')->toArray(),
                        'backgroundColor' => '#f59e0b',
                        'borderRadius' => 6,
                    ]],
                ],
            ],
        ];
    }

    /**
     * Hitung rangkaian waktu kontinu tren pemeriksaan laboratorium
     */
    private static function getTrendData($query, string $dateColumn, ?string $startDate, ?string $endDate): array
    {
        $hasRange = $startDate && $endDate;
        $spanInDays = $hasRange ? \Carbon\Carbon::parse($startDate)->diffInDays(\Carbon\Carbon::parse($endDate)) : null;

        if (!$hasRange) {
            $data = (clone $query)
                ->selectRaw("YEAR({$dateColumn}) as label, count(*) as total, sum(case when status = 'Ralan' then 1 else 0 end) as ralan, sum(case when status = 'Ranap' then 1 else 0 end) as ranap")
                ->groupBy('label')
                ->orderBy('label')
                ->get();

            return [
                'labels' => $data->pluck('label')->map(fn($v) => (string) $v)->toArray(),
                'totals' => $data->pluck('total')->map(fn($v) => (int) $v)->toArray(),
                'ralan' => $data->pluck('ralan')->map(fn($v) => (int) $v)->toArray(),
                'ranap' => $data->pluck('ranap')->map(fn($v) => (int) $v)->toArray(),
            ];
        }

        if ($spanInDays > 60) {
            $data = (clone $query)
                ->selectRaw("DATE_FORMAT({$dateColumn}, '%Y-%m') as ym, count(*) as total, sum(case when status = 'Ralan' then 1 else 0 end) as ralan, sum(case when status = 'Ranap' then 1 else 0 end) as ranap")
                ->groupBy('ym')
                ->orderBy('ym')
                ->get()
                ->keyBy('ym');

            $labels = [];
            $totals = [];
            $ralans = [];
            $ranaps = [];

            $start = \Carbon\Carbon::parse($startDate)->startOfMonth();
            $end = \Carbon\Carbon::parse($endDate)->endOfMonth();

            while ($start->lte($end)) {
                $ym = $start->format('Y-m');
                $labels[] = $start->translatedFormat('M Y');
                $totals[] = (int) ($data[$ym]->total ?? 0);
                $ralans[] = (int) ($data[$ym]->ralan ?? 0);
                $ranaps[] = (int) ($data[$ym]->ranap ?? 0);
                $start->addMonth();
            }

            return [
                'labels' => $labels,
                'totals' => $totals,
                'ralan' => $ralans,
                'ranap' => $ranaps,
            ];
        }

        $data = (clone $query)
            ->selectRaw("DATE_FORMAT({$dateColumn}, '%Y-%m-%d') as dt, count(*) as total, sum(case when status = 'Ralan' then 1 else 0 end) as ralan, sum(case when status = 'Ranap' then 1 else 0 end) as ranap")
            ->groupBy('dt')
            ->orderBy('dt')
            ->get()
            ->keyBy('dt');

        $labels = [];
        $totals = [];
        $ralans = [];
        $ranaps = [];

        $start = \Carbon\Carbon::parse($startDate);
        $end = \Carbon\Carbon::parse($endDate);

        while ($start->lte($end)) {
            $dt = $start->format('Y-m-d');
            $labels[] = $start->format('d/m');
            $totals[] = (int) ($data[$dt]->total ?? 0);
            $ralans[] = (int) ($data[$dt]->ralan ?? 0);
            $ranaps[] = (int) ($data[$dt]->ranap ?? 0);
            $start->addDay();
        }

        return [
            'labels' => $labels,
            'totals' => $totals,
            'ralan' => $ralans,
            'ranap' => $ranaps,
        ];
    }

    /**
     * Ambil detail lengkap satu pemeriksaan lab: info pasien, permintaan & sampel (permintaan_lab),
     * serta seluruh item hasil pemeriksaan (detail_periksa_lab + template_laboratorium).
     */
    public static function getExamDetail(string $noRawat, string $kdJenisPrw, string $tglPeriksa, string $jam): ?array
    {
        $db = DB::connection('simrs');

        $header = $db->table('periksa_lab as pl')
            ->join('reg_periksa as rp', 'pl.no_rawat', '=', 'rp.no_rawat')
            ->join('pasien as p', 'rp.no_rkm_medis', '=', 'p.no_rkm_medis')
            ->join('jns_perawatan_lab as jpl', 'pl.kd_jenis_prw', '=', 'jpl.kd_jenis_prw')
            ->leftJoin('dokter as dp', 'pl.dokter_perujuk', '=', 'dp.kd_dokter')
            ->leftJoin('dokter as dl', 'pl.kd_dokter', '=', 'dl.kd_dokter')
            ->leftJoin('petugas as pt', 'pl.nip', '=', 'pt.nip')
            ->leftJoin('penjab as pj', 'rp.kd_pj', '=', 'pj.kd_pj')
            ->leftJoin('poliklinik as pol', 'rp.kd_poli', '=', 'pol.kd_poli')
            ->where('pl.no_rawat', $noRawat)
            ->where('pl.kd_jenis_prw', $kdJenisPrw)
            ->where('pl.tgl_periksa', $tglPeriksa)
            ->where('pl.jam', $jam)
            ->select([
                'pl.*',
                'jpl.nm_perawatan as jenis_pemeriksaan',
                'rp.no_rkm_medis',
                'rp.kd_poli',
                'pol.nm_poli',
                'pj.png_jawab as penjamin',
                'p.nm_pasien',
                'p.jk',
                'p.tgl_lahir',
                'dp.nm_dokter as dokter_perujuk_nama',
                'dl.nm_dokter as dokter_lab_nama',
                'pt.nama as petugas_nama',
            ])
            ->first();

        if (!$header) {
            return null;
        }

        // Ambil info permintaan & sampel terkait dari permintaan_lab
        $order = $db->table('permintaan_lab as pml')
            ->leftJoin('dokter as d', 'pml.dokter_perujuk', '=', 'd.kd_dokter')
            ->where('pml.no_rawat', $noRawat)
            ->where(function ($q) use ($tglPeriksa, $jam) {
                $q->where(function ($sub) use ($tglPeriksa, $jam) {
                    $sub->where('pml.tgl_hasil', $tglPeriksa)->where('pml.jam_hasil', $jam);
                })->orWhere('pml.tgl_hasil', $tglPeriksa);
            })
            ->select('pml.*', 'd.nm_dokter as order_dokter_nama')
            ->orderByRaw("CASE WHEN pml.tgl_hasil = ? AND pml.jam_hasil = ? THEN 0 ELSE 1 END", [$tglPeriksa, $jam])
            ->first();

        $tatSampel = null;
        $tatHasil = null;
        $tatTotal = null;

        $isValidTime = fn($dt) => !empty($dt) && !str_starts_with((string) $dt, '0000-00-00');
        if ($order) {
            if ($isValidTime($order->tgl_permintaan) && $isValidTime($order->tgl_sampel)) {
                $t1 = \Carbon\Carbon::parse($order->tgl_permintaan . ' ' . $order->jam_permintaan);
                $t2 = \Carbon\Carbon::parse($order->tgl_sampel . ' ' . $order->jam_sampel);
                if ($t2->gte($t1)) {
                    $tatSampel = (int) $t1->diffInMinutes($t2);
                }
            }
            if ($isValidTime($order->tgl_sampel) && $isValidTime($order->tgl_hasil)) {
                $t2 = \Carbon\Carbon::parse($order->tgl_sampel . ' ' . $order->jam_sampel);
                $t3 = \Carbon\Carbon::parse($order->tgl_hasil . ' ' . $order->jam_hasil);
                if ($t3->gte($t2)) {
                    $tatHasil = (int) $t2->diffInMinutes($t3);
                }
            }
            if ($isValidTime($order->tgl_permintaan) && $isValidTime($order->tgl_hasil)) {
                $t1 = \Carbon\Carbon::parse($order->tgl_permintaan . ' ' . $order->jam_permintaan);
                $t3 = \Carbon\Carbon::parse($order->tgl_hasil . ' ' . $order->jam_hasil);
                if ($t3->gte($t1)) {
                    $tatTotal = (int) $t1->diffInMinutes($t3);
                }
            }
        }

        // Ambil seluruh detail parameter hasil pemeriksaan
        $details = $db->table('detail_periksa_lab as dpl')
            ->leftJoin('template_laboratorium as tl', 'dpl.id_template', '=', 'tl.id_template')
            ->where('dpl.no_rawat', $noRawat)
            ->where('dpl.kd_jenis_prw', $kdJenisPrw)
            ->where('dpl.tgl_periksa', $tglPeriksa)
            ->where('dpl.jam', $jam)
            ->select([
                'dpl.id_template',
                'dpl.nilai',
                'dpl.nilai_rujukan',
                'dpl.keterangan',
                'dpl.biaya_item',
                'tl.Pemeriksaan as nama_parameter',
                'tl.satuan',
                'tl.urut',
            ])
            ->orderBy('tl.urut')
            ->get()
            ->map(function ($item) {
                $flag = self::classifyLabFlag((string) ($item->keterangan ?? ''));
                return [
                    'parameter' => $item->nama_parameter ?: ('Item #' . $item->id_template),
                    'nilai' => $item->nilai !== null && $item->nilai !== '' ? $item->nilai : '-',
                    'satuan' => $item->satuan ?: '-',
                    'nilai_rujukan' => $item->nilai_rujukan ?: '-',
                    'keterangan' => trim((string) ($item->keterangan ?? '')),
                    'flag' => $flag,
                    'biaya_item' => (float) ($item->biaya_item ?? 0),
                ];
            })
            ->values()
            ->toArray();

        $abnormalCount = collect($details)->filter(fn($d) => $d['flag'] !== 'normal')->count();

        return [
            'header' => [
                'no_rawat' => $header->no_rawat,
                'no_rkm_medis' => $header->no_rkm_medis,
                'nama_pasien' => $header->nm_pasien,
                'jenis_kelamin' => $header->jk === 'L' ? 'Laki-laki' : 'Perempuan',
                'umur' => $header->tgl_lahir ? DateHelper::getAge($header->tgl_lahir, true, true) : '-',
                'penjamin' => $header->penjamin ?: '-',
                'unit_asal' => $header->nm_poli ?: '-',
                'jenis_pemeriksaan' => $header->jenis_pemeriksaan,
                'kategori' => $header->kategori ?: '-',
                'status' => ucfirst(strtolower($header->status ?? '')),
                'tgl_periksa' => DateHelper::dateFormat($header->tgl_periksa, isTranslated: true, translatedFormat: 'd F Y'),
                'jam' => $header->jam,
                'biaya' => (float) ($header->biaya ?? 0),
                'dokter_perujuk' => $order->order_dokter_nama ?? $header->dokter_perujuk_nama ?? '-',
                'dokter_lab' => $header->dokter_lab_nama ?: '-',
                'petugas' => $header->petugas_nama ?: '-',
            ],
            'sample' => $order ? [
                'noorder' => $order->noorder,
                'tgl_permintaan' => $isValidTime($order->tgl_permintaan) ? DateHelper::dateFormat($order->tgl_permintaan, isTranslated: true, translatedFormat: 'd M Y') : '-',
                'jam_permintaan' => $order->jam_permintaan ?: '-',
                'tgl_sampel' => $isValidTime($order->tgl_sampel) ? DateHelper::dateFormat($order->tgl_sampel, isTranslated: true, translatedFormat: 'd M Y') : 'Belum Diambil',
                'jam_sampel' => $isValidTime($order->tgl_sampel) ? ($order->jam_sampel ?: '-') : '-',
                'tgl_hasil' => $isValidTime($order->tgl_hasil) ? DateHelper::dateFormat($order->tgl_hasil, isTranslated: true, translatedFormat: 'd M Y') : 'Belum Keluar',
                'jam_hasil' => $isValidTime($order->tgl_hasil) ? ($order->jam_hasil ?: '-') : '-',
                'diagnosa_klinis' => trim((string) ($order->diagnosa_klinis ?? '')) ?: '-',
                'informasi_tambahan' => trim((string) ($order->informasi_tambahan ?? '')) ?: '-',
                'tat_sampel' => $tatSampel,
                'tat_hasil' => $tatHasil,
                'tat_total' => $tatTotal,
            ] : null,
            'results' => $details,
            'abnormal_count' => $abnormalCount,
        ];
    }

    /**
     * Klasifikasi flag keterangan hasil lab (Normal vs Tinggi/Kritis vs Rendah/Kritis).
     */
    public static function classifyLabFlag(string $keterangan): string
    {
        $k = strtoupper(trim($keterangan));
        if ($k === '' || $k === '-' || $k === 'NORMAL' || $k === 'N') {
            return 'normal';
        }
        if (in_array($k, ['H', 'HH', 'HIGH', 'T', 'TINGGI', 'KRITIS TINGGI'], true) || str_contains($k, 'HIGH') || str_contains($k, 'TINGGI')) {
            return 'high';
        }
        if (in_array($k, ['L', 'LL', 'LOW', 'RENDAH', 'KRITIS RENDAH'], true) || str_contains($k, 'LOW') || str_contains($k, 'RENDAH')) {
            return 'low';
        }
        if (str_contains($k, 'KRITIS') || $k === 'K') {
            return 'critical';
        }

        return 'normal';
    }

    /**
     * Analitik data sampel dan Turnaround Time (TAT) dari tabel permintaan_lab.
     */
    public static function getSampleAnalytics(?string $startDate = null, ?string $endDate = null): array
    {
        $db = DB::connection('simrs');

        $base = $db->table('permintaan_lab')
            ->when($startDate && $endDate, fn($q) => $q->whereBetween('tgl_permintaan', [$startDate, $endDate]));

        $row = (clone $base)
            ->selectRaw("
                COUNT(*) as total_permintaan,
                SUM(CASE WHEN tgl_sampel IS NOT NULL AND tgl_sampel != '0000-00-00' THEN 1 ELSE 0 END) as sampel_diambil,
                SUM(CASE WHEN tgl_hasil IS NOT NULL AND tgl_hasil != '0000-00-00' THEN 1 ELSE 0 END) as hasil_selesai,
                SUM(CASE WHEN status = 'ralan' THEN 1 ELSE 0 END) as ralan,
                SUM(CASE WHEN status = 'ranap' THEN 1 ELSE 0 END) as ranap,
                AVG(
                    CASE
                        WHEN tgl_permintaan != '0000-00-00' AND tgl_sampel != '0000-00-00'
                             AND TIMESTAMPDIFF(MINUTE, CONCAT(tgl_permintaan,' ',jam_permintaan), CONCAT(tgl_sampel,' ',jam_sampel)) BETWEEN 0 AND 1440
                        THEN TIMESTAMPDIFF(MINUTE, CONCAT(tgl_permintaan,' ',jam_permintaan), CONCAT(tgl_sampel,' ',jam_sampel))
                        ELSE NULL
                    END
                ) as avg_tat_sampel,
                AVG(
                    CASE
                        WHEN tgl_sampel != '0000-00-00' AND tgl_hasil != '0000-00-00'
                             AND TIMESTAMPDIFF(MINUTE, CONCAT(tgl_sampel,' ',jam_sampel), CONCAT(tgl_hasil,' ',jam_hasil)) BETWEEN 0 AND 1440
                        THEN TIMESTAMPDIFF(MINUTE, CONCAT(tgl_sampel,' ',jam_sampel), CONCAT(tgl_hasil,' ',jam_hasil))
                        ELSE NULL
                    END
                ) as avg_tat_hasil,
                AVG(
                    CASE
                        WHEN tgl_permintaan != '0000-00-00' AND tgl_hasil != '0000-00-00'
                             AND TIMESTAMPDIFF(MINUTE, CONCAT(tgl_permintaan,' ',jam_permintaan), CONCAT(tgl_hasil,' ',jam_hasil)) BETWEEN 0 AND 1440
                        THEN TIMESTAMPDIFF(MINUTE, CONCAT(tgl_permintaan,' ',jam_permintaan), CONCAT(tgl_hasil,' ',jam_hasil))
                        ELSE NULL
                    END
                ) as avg_tat_total
            ")
            ->first();

        $total = (int) ($row->total_permintaan ?? 0);
        $sampel = (int) ($row->sampel_diambil ?? 0);
        $hasil = (int) ($row->hasil_selesai ?? 0);

        return [
            'total_permintaan' => $total,
            'sampel_diambil' => $sampel,
            'hasil_selesai' => $hasil,
            'menunggu_sampel' => max(0, $total - $sampel),
            'menunggu_hasil' => max(0, $sampel - $hasil),
            'persen_sampel' => $total > 0 ? round(($sampel / $total) * 100, 1) : 0,
            'persen_selesai' => $total > 0 ? round(($hasil / $total) * 100, 1) : 0,
            'ralan' => (int) ($row->ralan ?? 0),
            'ranap' => (int) ($row->ranap ?? 0),
            'avg_tat_sampel' => round((float) ($row->avg_tat_sampel ?? 0), 1),
            'avg_tat_hasil' => round((float) ($row->avg_tat_hasil ?? 0), 1),
            'avg_tat_total' => round((float) ($row->avg_tat_total ?? 0), 1),
        ];
    }

    /**
     * Ambil daftar dan ringkasan Nilai Kritis / Hasil Abnormal Laboratorium dari detail_periksa_lab.
     */
    public static function getCriticalValues(
        string $startDate,
        string $endDate,
        int $limit = 25,
        ?string $search = null,
        ?string $status = null,
        ?string $flag = null
    ): array {
        $db = DB::connection('simrs');

        $highFlags = ['h', 'H', 'hh', 'HH', 'high', 'HIGH', 't', 'T', 'tinggi', 'TINGGI'];
        $lowFlags = ['l', 'L', 'll', 'LL', 'low', 'LOW', 'rendah', 'RENDAH'];
        $allAbnormalFlags = array_merge($highFlags, $lowFlags, ['k', 'K', 'kritis', 'KRITIS']);

        $baseQuery = $db->table('detail_periksa_lab as dpl')
            ->join('periksa_lab as pl', function ($join) {
                $join->on('dpl.no_rawat', '=', 'pl.no_rawat')
                    ->on('dpl.kd_jenis_prw', '=', 'pl.kd_jenis_prw')
                    ->on('dpl.tgl_periksa', '=', 'pl.tgl_periksa')
                    ->on('dpl.jam', '=', 'pl.jam');
            })
            ->join('reg_periksa as rp', 'pl.no_rawat', '=', 'rp.no_rawat')
            ->join('pasien as p', 'rp.no_rkm_medis', '=', 'p.no_rkm_medis')
            ->join('jns_perawatan_lab as jpl', 'pl.kd_jenis_prw', '=', 'jpl.kd_jenis_prw')
            ->leftJoin('template_laboratorium as tl', 'dpl.id_template', '=', 'tl.id_template')
            ->leftJoin('dokter as d', 'pl.dokter_perujuk', '=', 'd.kd_dokter')
            ->leftJoin('poliklinik as pol', 'rp.kd_poli', '=', 'pol.kd_poli')
            ->whereBetween('dpl.tgl_periksa', [$startDate, $endDate])
            ->whereIn(DB::raw('TRIM(dpl.keterangan)'), $allAbnormalFlags)
            ->where(function ($q) {
                $q->where('rp.status_lanjut', '!=', 'Ralan')
                    ->orWhereNotIn('rp.stts', ['Batal', 'Belum']);
            });

        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('p.nm_pasien', 'like', "%{$search}%")
                    ->orWhere('rp.no_rkm_medis', 'like', "%{$search}%")
                    ->orWhere('dpl.no_rawat', 'like', "%{$search}%")
                    ->orWhere('tl.Pemeriksaan', 'like', "%{$search}%");
            });
        }

        if ($status && $status !== 'semua') {
            $baseQuery->where('pl.status', $status);
        }

        if ($flag === 'high') {
            $baseQuery->whereIn(DB::raw('TRIM(dpl.keterangan)'), $highFlags);
        } elseif ($flag === 'low') {
            $baseQuery->whereIn(DB::raw('TRIM(dpl.keterangan)'), $lowFlags);
        }

        // Ringkasan KPI
        $summaryRow = (clone $baseQuery)
            ->selectRaw("
                COUNT(*) as total_kritis,
                COUNT(DISTINCT rp.no_rkm_medis) as pasien_unik,
                SUM(CASE WHEN UPPER(TRIM(dpl.keterangan)) IN ('H','HH','HIGH','T','TINGGI') THEN 1 ELSE 0 END) as total_tinggi,
                SUM(CASE WHEN UPPER(TRIM(dpl.keterangan)) IN ('L','LL','LOW','RENDAH') THEN 1 ELSE 0 END) as total_rendah,
                SUM(CASE WHEN pl.status = 'Ralan' AND rp.kd_poli != 'IGDK' THEN 1 ELSE 0 END) as ralan_poli,
                SUM(CASE WHEN pl.status = 'Ralan' AND rp.kd_poli = 'IGDK' THEN 1 ELSE 0 END) as ralan_igd,
                SUM(CASE WHEN pl.status = 'Ranap' THEN 1 ELSE 0 END) as ranap
            ")
            ->first();

        // Top 8 parameter nilai kritis terbanyak
        $topParameters = (clone $baseQuery)
            ->selectRaw("COALESCE(tl.Pemeriksaan, CONCAT('Item #', dpl.id_template)) as parameter, COUNT(*) as total")
            ->groupBy('parameter')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn($r) => ['parameter' => $r->parameter, 'total' => (int) $r->total])
            ->toArray();

        $listQuery = (clone $baseQuery)
            ->select([
                'dpl.no_rawat',
                'dpl.kd_jenis_prw',
                'dpl.tgl_periksa',
                'dpl.jam',
                'dpl.id_template',
                'dpl.nilai',
                'dpl.nilai_rujukan',
                'dpl.keterangan',
                'tl.Pemeriksaan as nama_parameter',
                'tl.satuan',
                'jpl.nm_perawatan as jenis_pemeriksaan',
                'pl.status',
                'pl.kategori',
                'rp.no_rkm_medis',
                'rp.kd_poli',
                'pol.nm_poli',
                'p.nm_pasien',
                'p.jk',
                'd.nm_dokter as dokter_perujuk',
            ])
            ->orderByDesc('dpl.tgl_periksa')
            ->orderByDesc('dpl.jam');

        $records = $limit > 0 ? $listQuery->paginate($limit) : $listQuery->get();
        $collection = $records instanceof LengthAwarePaginator ? $records->getCollection() : $records;

        $collection->transform(function ($r) {
            return [
                'no_rawat' => $r->no_rawat,
                'kd_jenis_prw' => $r->kd_jenis_prw,
                'tgl_periksa_raw' => $r->tgl_periksa,
                'tgl_periksa' => DateHelper::dateFormat($r->tgl_periksa, isTranslated: true, translatedFormat: 'd M Y'),
                'jam' => $r->jam,
                'no_rkm_medis' => $r->no_rkm_medis,
                'nama_pasien' => $r->nm_pasien,
                'jenis_kelamin' => $r->jk === 'L' ? 'Laki-laki' : 'Perempuan',
                'jenis_pemeriksaan' => $r->jenis_pemeriksaan,
                'parameter' => $r->nama_parameter ?: ('Item #' . $r->id_template),
                'nilai' => $r->nilai,
                'satuan' => $r->satuan ?: '-',
                'nilai_rujukan' => $r->nilai_rujukan ?: '-',
                'keterangan' => strtoupper(trim((string) $r->keterangan)),
                'flag' => self::classifyLabFlag((string) $r->keterangan),
                'status' => ucfirst(strtolower($r->status ?? '')),
                'is_igd' => $r->kd_poli === 'IGDK',
                'unit' => $r->nm_poli ?: '-',
                'dokter_perujuk' => $r->dokter_perujuk ?: '-',
            ];
        });

        return [
            'records' => $records,
            'summary' => [
                'total_kritis' => (int) ($summaryRow->total_kritis ?? 0),
                'pasien_unik' => (int) ($summaryRow->pasien_unik ?? 0),
                'total_tinggi' => (int) ($summaryRow->total_tinggi ?? 0),
                'total_rendah' => (int) ($summaryRow->total_rendah ?? 0),
                'ralan_poli' => (int) ($summaryRow->ralan_poli ?? 0),
                'ralan_igd' => (int) ($summaryRow->ralan_igd ?? 0),
                'ranap' => (int) ($summaryRow->ranap ?? 0),
            ],
            'top_parameters' => $topParameters,
        ];
    }
}
