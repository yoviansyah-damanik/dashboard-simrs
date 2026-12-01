<?php

namespace App\Livewire\OperationSchedule;

use App\Repository\OperationAnalyticsRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Recap extends Component
{
    public $startDate;
    public $endDate;
    public $period = 'this_month';

    public $selectedMonth;
    public $selectedYear;

    public $searchPackage = '';
    public $mainView = 'list';

    public function mount()
    {
        $this->selectedMonth = date('n');
        $this->selectedYear = date('Y');
        $this->setPeriod('this_month');
    }

    public function refreshCharts()
    {
        if (in_array($this->mainView, ['chart', 'efficiency'])) {
            $this->dispatch('refresh-recap-charts', charts: $this->chartData);
        }
    }

    public function updatedPeriod($value)
    {
        $this->setPeriod($value);
    }

    public function updatedMainView($value)
    {
        if (in_array($value, ['chart', 'efficiency'])) {
            $this->refreshCharts();
        }
    }

    public function updatedStartDate()
    {
        $this->refreshCharts();
    }

    public function updatedEndDate()
    {
        $this->refreshCharts();
    }

    public function updatedSelectedMonth()
    {
        if ($this->period === 'monthly') {
            $this->setPeriod('monthly');
        }
    }

    public function updatedSelectedYear()
    {
        if ($this->period === 'monthly' || $this->period === 'yearly') {
            $this->setPeriod($this->period);
        }
    }

    public function updatedSearchPackage()
    {
        $this->refreshCharts();
    }

    public function setPeriod($value)
    {
        switch ($value) {
            case 'today':
                $this->startDate = Carbon::today()->format('Y-m-d');
                $this->endDate = Carbon::today()->format('Y-m-d');
                break;
            case 'last_7_days':
                $this->startDate = Carbon::today()->subDays(6)->format('Y-m-d');
                $this->endDate = Carbon::today()->format('Y-m-d');
                break;
            case 'last_30_days':
                $this->startDate = Carbon::today()->subDays(29)->format('Y-m-d');
                $this->endDate = Carbon::today()->format('Y-m-d');
                break;
            case 'this_week':
                $this->startDate = Carbon::now()->startOfWeek()->format('Y-m-d');
                $this->endDate = Carbon::now()->endOfWeek()->format('Y-m-d');
                break;
            case 'this_month':
                $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
                $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
                break;
            case 'monthly':
                $this->startDate = Carbon::createFromDate($this->selectedYear, $this->selectedMonth, 1)->startOfMonth()->format('Y-m-d');
                $this->endDate = Carbon::createFromDate($this->selectedYear, $this->selectedMonth, 1)->endOfMonth()->format('Y-m-d');
                break;
            case 'this_year':
                $this->startDate = Carbon::now()->startOfYear()->format('Y-m-d');
                $this->endDate = Carbon::now()->endOfYear()->format('Y-m-d');
                break;
            case 'yearly':
                $this->startDate = Carbon::createFromDate($this->selectedYear, 1, 1)->startOfYear()->format('Y-m-d');
                $this->endDate = Carbon::createFromDate($this->selectedYear, 1, 1)->endOfYear()->format('Y-m-d');
                break;
        }

        $this->refreshCharts();
    }

    public function getRecapDataProperty()
    {
        return DB::connection('simrs')
            ->table('booking_operasi')
            ->join('paket_operasi', 'booking_operasi.kode_paket', '=', 'paket_operasi.kode_paket')
            ->whereBetween('booking_operasi.tanggal', [$this->startDate, $this->endDate])
            ->when($this->searchPackage, function ($query) {
                $query->where('paket_operasi.nm_perawatan', 'like', '%' . $this->searchPackage . '%');
            })
            ->select(
                'paket_operasi.kode_paket',
                'paket_operasi.nm_perawatan as nama_paket',
                'paket_operasi.kategori',
                DB::raw('count(*) as jumlah_operasi'),
                DB::raw('sum(case when booking_operasi.status = "Selesai" then 1 else 0 end) as jumlah_selesai'),
                DB::raw('sum(case when booking_operasi.status = "Proses Operasi" then 1 else 0 end) as jumlah_proses'),
                DB::raw('sum(case when booking_operasi.status = "Menunggu" then 1 else 0 end) as jumlah_menunggu')
            )
            ->groupBy('paket_operasi.kode_paket', 'paket_operasi.nm_perawatan', 'paket_operasi.kategori')
            ->orderByDesc('jumlah_operasi')
            ->get();
    }

    public function getCategoryDataProperty()
    {
        return DB::connection('simrs')
            ->table('booking_operasi')
            ->join('paket_operasi', 'booking_operasi.kode_paket', '=', 'paket_operasi.kode_paket')
            ->whereBetween('booking_operasi.tanggal', [$this->startDate, $this->endDate])
            ->select('paket_operasi.kategori', DB::raw('count(*) as jumlah'))
            ->groupBy('paket_operasi.kategori')
            ->orderByDesc('jumlah')
            ->get();
    }

    /**
     * Agregasi analitik komprehensif kamar bedah (Tahap 1 & Tahap 2: utilisasi ruang, tren, operator, anestesi, durasi, heatmap, finansial).
     */
    public function getAnalyticsProperty(): array
    {
        return [
            'summary' => OperationAnalyticsRepository::getSummary($this->startDate, $this->endDate),
            'trend' => OperationAnalyticsRepository::getVolumeTrend($this->startDate, $this->endDate),
            'rooms' => OperationAnalyticsRepository::getRoomUtilization($this->startDate, $this->endDate),
            'peakHours' => OperationAnalyticsRepository::getPeakHours($this->startDate, $this->endDate),
            'operators' => OperationAnalyticsRepository::getOperatorPerformance($this->startDate, $this->endDate, 10),
            'anesthesia' => OperationAnalyticsRepository::getAnesthesiaAnalytics($this->startDate, $this->endDate, 8),
            'realizationCategories' => OperationAnalyticsRepository::getRealizationCategoryBreakdown($this->startDate, $this->endDate),
            'durationComparison' => OperationAnalyticsRepository::getDurationComparison($this->startDate, $this->endDate),
            'heatmap' => OperationAnalyticsRepository::getScheduleHeatmap($this->startDate, $this->endDate),
            'financial' => OperationAnalyticsRepository::getFinancialAnalytics($this->startDate, $this->endDate, 10),
        ];
    }

    /**
     * Payload dataset Chart.js untuk seluruh visualisasi pada tab Analitik & Grafik.
     */
    public function getChartDataProperty(): array
    {
        $topPackages = $this->recapData->take(10);
        $analytics = $this->analytics;
        $trend = $analytics['trend'];
        $rooms = collect($analytics['rooms']);
        $peakHours = $analytics['peakHours'];
        $operators = collect($analytics['operators']);
        $anesthesiaTypes = collect($analytics['anesthesia']['types']);

        return [
            'trend' => [
                'granularity' => $trend['granularity'],
                'labels' => $trend['labels'],
                'datasets' => [
                    [
                        'label' => 'Realisasi Operasi',
                        'data' => $trend['realisasi'],
                        'borderColor' => '#10b981',
                        'backgroundColor' => 'rgba(16, 185, 129, 0.15)',
                        'borderWidth' => 2.5,
                        'tension' => 0.35,
                        'fill' => true,
                        'pointRadius' => 3,
                    ],
                    [
                        'label' => 'Booking Terjadwal',
                        'data' => $trend['booking'],
                        'borderColor' => '#6366f1',
                        'backgroundColor' => 'rgba(99, 102, 241, 0.08)',
                        'borderWidth' => 2,
                        'borderDash' => [5, 4],
                        'tension' => 0.35,
                        'fill' => false,
                        'pointRadius' => 2.5,
                    ],
                ],
            ],
            'rooms' => [
                'labels' => $rooms->pluck('nama_ruang')->toArray(),
                'datasets' => [
                    [
                        'label' => 'Jumlah Operasi',
                        'data' => $rooms->pluck('total_operasi')->toArray(),
                        'backgroundColor' => '#0ea5e9',
                        'borderRadius' => 6,
                    ],
                ],
            ],
            'peakHours' => [
                'labels' => $peakHours['labels'],
                'datasets' => [
                    [
                        'label' => 'Jumlah Jadwal Mulai',
                        'data' => $peakHours['values'],
                        'backgroundColor' => '#f59e0b',
                        'borderRadius' => 5,
                    ],
                ],
            ],
            'operators' => [
                'labels' => $operators->pluck('nama_dokter')->toArray(),
                'datasets' => [
                    [
                        'label' => 'Khusus',
                        'data' => $operators->pluck('khusus')->toArray(),
                        'backgroundColor' => '#ef4444',
                        'borderRadius' => 3,
                    ],
                    [
                        'label' => 'Besar',
                        'data' => $operators->pluck('besar')->toArray(),
                        'backgroundColor' => '#6366f1',
                        'borderRadius' => 3,
                    ],
                    [
                        'label' => 'Sedang',
                        'data' => $operators->pluck('sedang')->toArray(),
                        'backgroundColor' => '#10b981',
                        'borderRadius' => 3,
                    ],
                    [
                        'label' => 'Kecil',
                        'data' => $operators->pluck('kecil')->toArray(),
                        'backgroundColor' => '#f59e0b',
                        'borderRadius' => 3,
                    ],
                    [
                        'label' => 'Lainnya',
                        'data' => $operators->pluck('lainnya')->toArray(),
                        'backgroundColor' => '#94a3b8',
                        'borderRadius' => 3,
                    ],
                ],
            ],
            'anesthesiaTypes' => [
                'labels' => $anesthesiaTypes->pluck('jenis')->toArray(),
                'datasets' => [[
                    'data' => $anesthesiaTypes->pluck('total')->toArray(),
                    'backgroundColor' => ['#10b981', '#6366f1', '#f59e0b', '#0ea5e9', '#ec4899', '#94a3b8'],
                    'borderWidth' => 0,
                ]],
            ],
            'packages' => [
                'labels' => $topPackages->pluck('nama_paket')->toArray(),
                'datasets' => [[
                    'label' => 'Jumlah Operasi',
                    'data' => $topPackages->pluck('jumlah_operasi')->toArray(),
                    'backgroundColor' => '#4f46e5',
                    'borderRadius' => 4,
                ]],
            ],
            'category' => [
                'labels' => $this->categoryData->pluck('kategori')->toArray(),
                'datasets' => [[
                    'data' => $this->categoryData->pluck('jumlah')->toArray(),
                    'backgroundColor' => ['#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#0ea5e9', '#8b5cf6', '#db2777'],
                    'borderWidth' => 0,
                ]],
            ],
            // Tahap 2: Durasi Rencana vs Aktual per Kategori
            'durationComparison' => [
                'labels' => collect($analytics['durationComparison']['categories'])->pluck('kategori')->toArray(),
                'datasets' => [
                    [
                        'label' => 'Rata-rata Rencana (mnt)',
                        'data' => collect($analytics['durationComparison']['categories'])->pluck('avg_planned')->toArray(),
                        'backgroundColor' => '#6366f1',
                        'borderRadius' => 5,
                    ],
                    [
                        'label' => 'Rata-rata Aktual (mnt)',
                        'data' => collect($analytics['durationComparison']['categories'])->pluck('avg_actual')->toArray(),
                        'backgroundColor' => '#10b981',
                        'borderRadius' => 5,
                    ],
                ],
            ],
            // Tahap 2: Komposisi Komponen Biaya Operasi
            'costComponents' => [
                'labels' => collect($analytics['financial']['components'])->pluck('label')->toArray(),
                'datasets' => [[
                    'data' => collect($analytics['financial']['components'])->pluck('amount')->toArray(),
                    'backgroundColor' => collect($analytics['financial']['components'])->pluck('color')->toArray(),
                    'borderWidth' => 0,
                ]],
            ],
            // Tahap 2: Tren Pendapatan Kamar Bedah
            'revenueTrend' => [
                'granularity' => $analytics['financial']['revenue_trend']['granularity'],
                'labels' => $analytics['financial']['revenue_trend']['labels'],
                'datasets' => [[
                    'label' => 'Total Pendapatan (Rp)',
                    'data' => $analytics['financial']['revenue_trend']['values'],
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.14)',
                    'borderWidth' => 2.5,
                    'tension' => 0.35,
                    'fill' => true,
                    'pointRadius' => 3,
                ]],
            ],
            // Tahap 2: Pareto Top 10 Paket Penyumbang Pendapatan
            'topRevenuePackages' => [
                'labels' => collect($analytics['financial']['top_packages'])->pluck('nama_paket')->toArray(),
                'revenues' => collect($analytics['financial']['top_packages'])->pluck('total_revenue')->toArray(),
                'cumulative' => collect($analytics['financial']['top_packages'])->pluck('cumulative_share')->toArray(),
            ],
        ];
    }

    /**
     * Ekspor laporan rekapitulasi & analitik operasi resmi dalam format PDF (DomPDF).
     */
    public function exportPdf()
    {
        set_time_limit(0);

        $analytics = $this->analytics;
        $recapData = $this->recapData;

        $pdf = Pdf::loadView('reports.operation-recap-pdf', [
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'searchPackage' => $this->searchPackage,
            'recapData' => $recapData,
            'analytics' => $analytics,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
            'printedBy' => auth()->user()->name ?? 'Petugas SIMRS',
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-analitik-operasi-' . $this->startDate . '-sd-' . $this->endDate . '.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, $filename);
    }

    public function render()
    {
        return view('pages.operation-schedule.recap', [
            'recapData' => $this->recapData,
            'analytics' => $this->analytics,
            'chartData' => $this->chartData,
            'months' => [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember',
            ],
            'years' => range(date('Y'), date('Y') - 5),
        ])->title('Rekap & Analitik Operasi');
    }
}
