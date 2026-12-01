<?php

namespace App\Livewire\Patient;

use App\Helpers\FilterHelper;
use App\Models\Patient;
use App\Repository\PatientRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public array $ageCategories;
    public array $genders;
    public array $types;
    public array $payTypes;
    public array $tniGroups;
    public array $tniUnits;
    public array $limits;

    #[Url]
    public string $search = '';

    #[Url]
    public string $ageCategory = '';

    #[Url]
    public string $gender = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $payType = '';

    #[Url]
    public string $tniGroup = '';

    #[Url]
    public string $tniUnit = '';

    #[Url]
    public string $limit = '25';

    #[Url]
    public string $sortBy = Patient::NO_REKAM_MEDIS;

    #[Url]
    public string $sortDir = 'asc';

    public bool $maskPrivacy = false;
    public bool $showFilters = false;

    public function mount()
    {
        $this->ageCategories = FilterHelper::getAgeCategories();
        $this->ageCategory = $this->ageCategory ?: $this->ageCategories[0]['value'];

        $this->genders = FilterHelper::getGenders();
        $this->gender = $this->gender ?: $this->genders[0]['value'];

        $this->types = FilterHelper::getTypes();
        $this->type = $this->type ?: $this->types[0]['value'];

        $this->payTypes = FilterHelper::getPayTypes();
        $this->payType = $this->payType ?: $this->payTypes[0]['value'];

        $this->tniGroups = FilterHelper::getTniGroups();
        $this->tniGroup = $this->tniGroup ?: $this->tniGroups[0]['value'];

        $this->tniUnits = FilterHelper::getTniUnits();
        $this->tniUnit = $this->tniUnit ?: $this->tniUnits[0]['value'];

        $this->limits = FilterHelper::getPerPageList();
        $this->limit = $this->limit ?: (string) $this->limits[0];

        if ($this->getActiveFilterCountProperty() > 0) {
            $this->showFilters = true;
        }
    }

    public function updatingSearch(): void { $this->resetPage(); }
    public function updatingAgeCategory(): void { $this->resetPage(); }
    public function updatingGender(): void { $this->resetPage(); }
    public function updatingPayType(): void { $this->resetPage(); }
    public function updatingTniGroup(): void { $this->resetPage(); }
    public function updatingTniUnit(): void { $this->resetPage(); }
    public function updatingLimit(): void { $this->resetPage(); }

    public function updatingType($value): void
    {
        if ($value !== 'tni') {
            $this->tniGroup = $this->tniGroups[0]['value'] ?? 'semua';
            $this->tniUnit = $this->tniUnits[0]['value'] ?? 'semua';
        }
        $this->resetPage();
    }

    public function setSort(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
        $this->resetPage();
    }

    public function togglePrivacy(): void
    {
        $this->maskPrivacy = !$this->maskPrivacy;
    }

    public function clearFilter(string $field): void
    {
        match ($field) {
            'search' => $this->search = '',
            'gender' => $this->gender = $this->genders[0]['value'] ?? 'semua',
            'ageCategory' => $this->ageCategory = $this->ageCategories[0]['value'] ?? 'semua',
            'type' => [
                $this->type = $this->types[0]['value'] ?? 'semua',
                $this->tniGroup = $this->tniGroups[0]['value'] ?? 'semua',
                $this->tniUnit = $this->tniUnits[0]['value'] ?? 'semua',
            ],
            'payType' => $this->payType = $this->payTypes[0]['value'] ?? 'semua',
            'tniGroup' => $this->tniGroup = $this->tniGroups[0]['value'] ?? 'semua',
            'tniUnit' => $this->tniUnit = $this->tniUnits[0]['value'] ?? 'semua',
            default => null,
        };
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->ageCategory = $this->ageCategories[0]['value'] ?? 'semua';
        $this->gender = $this->genders[0]['value'] ?? 'semua';
        $this->type = $this->types[0]['value'] ?? 'semua';
        $this->payType = $this->payTypes[0]['value'] ?? 'semua';
        $this->tniGroup = $this->tniGroups[0]['value'] ?? 'semua';
        $this->tniUnit = $this->tniUnits[0]['value'] ?? 'semua';
        $this->sortBy = Patient::NO_REKAM_MEDIS;
        $this->sortDir = 'asc';
        $this->resetPage();
    }

    /**
     * Daftar chip filter aktif untuk ditampilkan di bawah bilah pencarian.
     */
    public function getActiveFiltersProperty(): array
    {
        $chips = [];

        $findLabel = function (array $list, string $val): string {
            foreach ($list as $item) {
                if ((string) ($item['value'] ?? '') === $val) {
                    return (string) ($item['text'] ?? $item['label'] ?? $val);
                }
            }
            return $val;
        };

        $defaultGender = $this->genders[0]['value'] ?? 'semua';
        if ($this->gender && $this->gender !== $defaultGender) {
            $chips[] = ['field' => 'gender', 'label' => 'Gender: ' . $findLabel($this->genders, $this->gender)];
        }

        $defaultAge = $this->ageCategories[0]['value'] ?? 'semua';
        if ($this->ageCategory && $this->ageCategory !== $defaultAge) {
            $chips[] = ['field' => 'ageCategory', 'label' => 'Umur: ' . $findLabel($this->ageCategories, $this->ageCategory)];
        }

        $defaultType = $this->types[0]['value'] ?? 'semua';
        if ($this->type && $this->type !== $defaultType) {
            $chips[] = ['field' => 'type', 'label' => 'Pasien: ' . $findLabel($this->types, $this->type)];
        }

        $defaultPay = $this->payTypes[0]['value'] ?? 'semua';
        if ($this->payType && $this->payType !== $defaultPay) {
            $chips[] = ['field' => 'payType', 'label' => 'Penjamin: ' . $findLabel($this->payTypes, $this->payType)];
        }

        $defaultTniGroup = $this->tniGroups[0]['value'] ?? 'semua';
        if ($this->tniGroup && $this->tniGroup !== $defaultTniGroup) {
            $chips[] = ['field' => 'tniGroup', 'label' => 'Gol. TNI: ' . $findLabel($this->tniGroups, $this->tniGroup)];
        }

        $defaultTniUnit = $this->tniUnits[0]['value'] ?? 'semua';
        if ($this->tniUnit && $this->tniUnit !== $defaultTniUnit) {
            $chips[] = ['field' => 'tniUnit', 'label' => 'Satuan TNI: ' . $findLabel($this->tniUnits, $this->tniUnit)];
        }

        return $chips;
    }

    public function getActiveFilterCountProperty(): int
    {
        return count($this->activeFilters);
    }

    /**
     * Helper sensor privasi nama, No. RM, dan NIK.
     */
    public static function maskText(?string $value, string $mode = 'name'): string
    {
        $str = trim((string) $value);
        if ($str === '' || $str === '-') {
            return '-';
        }

        if ($mode === 'rm') {
            $len = mb_strlen($str);
            return $len <= 3 ? str_repeat('*', $len) : mb_substr($str, 0, $len - 3) . '***';
        }

        if ($mode === 'nik') {
            $len = mb_strlen($str);
            return $len <= 6 ? str_repeat('*', $len) : mb_substr($str, 0, 4) . str_repeat('*', max(2, $len - 8)) . mb_substr($str, -4);
        }

        // Mode nama: samarkan huruf tengah tiap kata
        $words = preg_split('/\s+/', $str);
        return implode(' ', array_map(function ($w) {
            $len = mb_strlen($w);
            if ($len <= 2) {
                return mb_substr($w, 0, 1) . '*';
            }
            return mb_substr($w, 0, 1) . str_repeat('*', $len - 2) . mb_substr($w, -1);
        }, $words));
    }

    public function render()
    {
        $patients = PatientRepository::getAll(
            limit: (int) $this->limit,
            ageCategory: $this->ageCategory,
            search: $this->search,
            gender: $this->gender,
            type: $this->type,
            payType: $this->payType,
            tniGroup: $this->tniGroup,
            tniUnit: $this->tniUnit,
            sortBy: $this->sortBy,
            sortDir: $this->sortDir
        );

        return view('pages.patient.index', [
            'patients' => $patients,
            'summaryStats' => PatientRepository::getSummaryStats(),
            'activeFilters' => $this->activeFilters,
            'activeFilterCount' => $this->activeFilterCount,
        ])->title('Data Master Pasien');
    }

    public function exportCsv()
    {
        set_time_limit(0);
        $patients = PatientRepository::getAll(
            limit: 0,
            ageCategory: $this->ageCategory,
            search: $this->search,
            gender: $this->gender,
            type: $this->type,
            payType: $this->payType,
            tniGroup: $this->tniGroup,
            tniUnit: $this->tniUnit,
            sortBy: $this->sortBy,
            sortDir: $this->sortDir
        );

        $mask = $this->maskPrivacy;
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data-pasien-' . now()->format('Y-m-d-His') . '.csv"',
        ];

        $callback = function () use ($patients, $mask) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'No Rekam Medis', 'NIK', 'Nama Pasien', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Umur', 'Jenis Bayar', 'Jenis Pasien', 'Tgl Daftar']);

            foreach ($patients as $index => $patient) {
                fputcsv($file, [
                    $index + 1,
                    $mask ? self::maskText($patient['data']['no_rekam_medis'], 'rm') : $patient['data']['no_rekam_medis'],
                    $mask ? self::maskText($patient['data']['nik'], 'nik') : $patient['data']['nik'],
                    $mask ? self::maskText($patient['data']['nama'], 'name') : $patient['data']['nama'],
                    $patient['data']['jenis_kelamin'],
                    $patient['data']['tempat_lahir'],
                    $patient['data']['tanggal_lahir'],
                    $patient['data']['umur'],
                    $patient['data']['jenis_bayar'],
                    $patient['data']['jenis_pasien'],
                    $patient['tgl_daftar'],
                ]);
            }
            fputcsv($file, []);
            fputcsv($file, ['Data diperoleh melalui ' . config('app.name') . ' milik ' . config('app.hospital_name') . ' pada ' . now()->format('d/m/Y H:i:s')]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportPdf()
    {
        set_time_limit(0);
        // Batasi maksimal 500 baris pada ekspor PDF agar DomPDF tetap cepat dan tidak kehabisan memori
        $maxPdfRows = 500;
        $paginated = PatientRepository::getAll(
            limit: $maxPdfRows,
            ageCategory: $this->ageCategory,
            search: $this->search,
            gender: $this->gender,
            type: $this->type,
            payType: $this->payType,
            tniGroup: $this->tniGroup,
            tniUnit: $this->tniUnit,
            sortBy: $this->sortBy,
            sortDir: $this->sortDir
        );

        $patients = $paginated instanceof \Illuminate\Pagination\LengthAwarePaginator
            ? $paginated->getCollection()
            : $paginated;
        $totalMatched = $paginated instanceof \Illuminate\Pagination\LengthAwarePaginator
            ? $paginated->total()
            : count($patients);

        $pdf = Pdf::loadView('reports.patient-pdf', [
            'patients' => $patients,
            'totalMatched' => $totalMatched,
            'isTruncated' => $totalMatched > $maxPdfRows,
            'maxPdfRows' => $maxPdfRows,
            'maskPrivacy' => $this->maskPrivacy,
            'activeFilters' => $this->activeFilters,
            'search' => $this->search,
            'printedAt' => now()->translatedFormat('d F Y H:i'),
            'printedBy' => auth()->user()->name ?? 'Petugas SIMRS',
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, 'data-pasien-' . now()->format('Y-m-d-His') . '.pdf');
    }
}
