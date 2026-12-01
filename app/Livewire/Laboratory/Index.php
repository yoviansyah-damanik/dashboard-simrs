<?php

namespace App\Livewire\Laboratory;

use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use App\Helpers\FilterHelper;
use App\Repository\LaboratoryRepository;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $startDate;

    #[Url]
    public string $endDate;

    #[Url]
    public string $status;

    #[Url]
    public string $kategori;

    #[Url]
    public string $gender;

    #[Url]
    public string $limit;

    public array $genders;
    public array $statuses;
    public array $kategoriList;
    public array $limits;

    public bool $showDetailModal = false;
    public ?array $selectedDetail = null;

    public function mount(): void
    {
        if (!isset($this->startDate))
            $this->startDate = Carbon::now()->format('Y-m-d');

        if (!isset($this->endDate))
            $this->endDate = Carbon::now()->format('Y-m-d');

        $this->genders = FilterHelper::getGenders();
        $this->gender = $this->genders[0]['value'];

        $this->statuses = LaboratoryRepository::getLabStatuses();
        $this->status = $this->statuses[0]['value'];

        $this->kategoriList = LaboratoryRepository::getLabKategori();
        $this->kategori = $this->kategoriList[0]['value'];

        $this->limits = FilterHelper::getPerPageList();
        $this->limit = $this->limits[0];
    }

    public function render()
    {
        $records = LaboratoryRepository::getAll(
            startDate: $this->startDate,
            endDate: $this->endDate,
            limit: (int) $this->limit,
            search: $this->search,
            status: $this->status,
            kategori: $this->kategori,
            gender: $this->gender
        );

        return view('pages.laboratory.index', compact('records'));
    }

    public function updated($attribute): void
    {
        if (!in_array($attribute, ['showDetailModal', 'selectedDetail'])) {
            $this->resetPage();
        }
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
        $this->startDate = Carbon::now()->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
        $this->status = $this->statuses[0]['value'];
        $this->kategori = $this->kategoriList[0]['value'];
        $this->gender = $this->genders[0]['value'];
        $this->resetPage();
    }
}
