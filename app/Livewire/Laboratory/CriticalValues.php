<?php

namespace App\Livewire\Laboratory;

use App\Helpers\FilterHelper;
use App\Repository\LaboratoryRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class CriticalValues extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $startDate;

    #[Url]
    public string $endDate;

    #[Url]
    public string $status = 'semua';

    #[Url]
    public string $flag = 'semua'; // semua | high | low

    #[Url]
    public string $limit = '25';

    public array $statuses;
    public array $limits;

    public bool $showDetailModal = false;
    public ?array $selectedDetail = null;

    public function mount(): void
    {
        if (!isset($this->startDate)) {
            $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        }
        if (!isset($this->endDate)) {
            $this->endDate = Carbon::now()->format('Y-m-d');
        }

        $this->statuses = LaboratoryRepository::getLabStatuses();
        $this->limits = FilterHelper::getPerPageList();
    }

    public function updated($attribute): void
    {
        if (!in_array($attribute, ['showDetailModal', 'selectedDetail'])) {
            $this->resetPage();
        }
    }

    public function setQuickDate(string $preset): void
    {
        match ($preset) {
            'today' => [$this->startDate = Carbon::today()->format('Y-m-d'), $this->endDate = Carbon::today()->format('Y-m-d')],
            '7_days' => [$this->startDate = Carbon::today()->subDays(6)->format('Y-m-d'), $this->endDate = Carbon::today()->format('Y-m-d')],
            '30_days' => [$this->startDate = Carbon::today()->subDays(29)->format('Y-m-d'), $this->endDate = Carbon::today()->format('Y-m-d')],
            'this_month' => [$this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d'), $this->endDate = Carbon::today()->format('Y-m-d')],
            default => null,
        };
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
        $this->status = 'semua';
        $this->flag = 'semua';
        $this->resetPage();
    }

    public function openDetail(string $noRawat, string $kdJenisPrw, string $tglPeriksa, string $jam): void
    {
        $this->selectedDetail = LaboratoryRepository::getExamDetail($noRawat, $kdJenisPrw, $tglPeriksa, $jam);
        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedDetail = null;
    }

    public function exportPdf()
    {
        set_time_limit(0);
        $maxRows = 500;

        $data = LaboratoryRepository::getCriticalValues(
            startDate: $this->startDate,
            endDate: $this->endDate,
            limit: $maxRows,
            search: $this->search,
            status: $this->status,
            flag: $this->flag
        );

        $records = $data['records'] instanceof \Illuminate\Pagination\LengthAwarePaginator
            ? $data['records']->getCollection()
            : $data['records'];

        $pdf = Pdf::loadView('reports.laboratory-critical-pdf', [
            'records' => $records,
            'summary' => $data['summary'],
            'topParameters' => $data['top_parameters'],
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'status' => $this->status,
            'flag' => $this->flag,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
            'printedBy' => auth()->user()->name ?? 'Petugas SIMRS',
        ])->setPaper('a4', 'landscape');

        $filename = 'laporan-nilai-kritis-lab-' . $this->startDate . '-sd-' . $this->endDate . '.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, $filename);
    }

    public function render()
    {
        $data = LaboratoryRepository::getCriticalValues(
            startDate: $this->startDate,
            endDate: $this->endDate,
            limit: (int) $this->limit,
            search: $this->search,
            status: $this->status,
            flag: $this->flag
        );

        return view('pages.laboratory.critical-values', [
            'records' => $data['records'],
            'summary' => $data['summary'],
            'topParameters' => $data['top_parameters'],
        ])->title('Nilai Kritis Laboratorium');
    }
}
