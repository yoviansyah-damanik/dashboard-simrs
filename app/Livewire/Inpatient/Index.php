<?php

namespace App\Livewire\Inpatient;

use App\Helpers\FilterHelper;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use App\Repository\InpatientsRepository;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public array $ageCategories;
    public array $genders;
    public array $statusGroup;
    public array $polyclinics;
    public array $types;
    public array $payTypes;
    public array $limits;
    public array $rooms;
    public array $wards;
    public array $doctors;
    public array $tniGroups;
    public array $inpatientStatuses;

    public string $ageCategory;
    public string $gender;
    public string $startDate;
    public string $endDate;
    public string $status;
    public string $polyclinic;
    public string $type;
    public string $room;
    public string $ward;
    public string $payType;
    public string $education;
    public string $limit;
    public string $doctor;
    public string $tniGroup;
    public string $inpatientStatus;
    public bool $showFilters = false;

    public function mount()
    {
        $this->ageCategories = FilterHelper::getAgeCategories();
        $this->ageCategory = $this->ageCategories[0]['value'];

        $this->genders = FilterHelper::getGenders();
        $this->gender = $this->genders[0]['value'];

        if (!isset($this->startDate))
            $this->startDate = Carbon::now()->format('Y-m-d');
        if (!isset($this->endDate))
            $this->endDate = Carbon::now()->format('Y-m-d');

        $this->statusGroup = FilterHelper::getStatuses();
        $this->status = $this->statusGroup[0]['value'];

        $this->payTypes = FilterHelper::getPayTypes();
        $this->payType = $this->payTypes[0]['value'];

        $this->types = FilterHelper::getTypes();
        $this->type = $this->types[0]['value'];

        $this->doctors = FilterHelper::getDoctors();
        $this->doctor = $this->doctors[0]['value'];

        $this->rooms = FilterHelper::getRooms();
        $this->room = $this->rooms[0]['value'];

        $this->wards = FilterHelper::getWards();
        $this->ward = $this->wards[0]['value'];

        $this->tniGroups = FilterHelper::getTniGroups();
        $this->tniGroup = $this->tniGroups[0]['value'];

        $this->limits =  FilterHelper::getPerPageList();
        $this->limit = $this->limits[0];

        $this->inpatientStatuses =  FilterHelper::getInpatientStatuses();
        $this->inpatientStatus = 'masih_perawatan';
    }

    public function render()
    {
        $patients = InpatientsRepository::getAll(
            startDate: $this->startDate,
            endDate: $this->endDate,
            ageCategory: $this->ageCategory,
            gender: $this->gender,
            search: $this->search,
            type: $this->type,
            payType: $this->payType,
            limit: $this->limit,
            ward: $this->ward,
            room: $this->room,
            doctor: $this->doctor,
            tniGroup: $this->tniGroup,
            inpatientStatus: $this->inpatientStatus
        );

        return view('pages.inpatient.index', compact('patients'));
    }

    public function exportCsv()
    {
        set_time_limit(0);
        $patients = InpatientsRepository::getAll(
            startDate: $this->startDate,
            endDate: $this->endDate,
            ageCategory: $this->ageCategory,
            gender: $this->gender,
            search: $this->search,
            type: $this->type,
            payType: $this->payType,
            limit: 0,
            ward: $this->ward,
            room: $this->room,
            doctor: $this->doctor,
            tniGroup: $this->tniGroup,
            inpatientStatus: $this->inpatientStatus
        );

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data-rawat-inap-' . now()->format('Y-m-d-His') . '.csv"',
        ];

        $callback = function () use ($patients) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Waktu Masuk', 'Waktu Keluar', 'No Rawat', 'No RM', 'Nama Pasien', 'Jenis Pasien', 'Kamar', 'Bangsal', 'Dokter', 'Jenis Bayar']);

            foreach ($patients as $index => $patient) {
                fputcsv($file, [
                    $index + 1,
                    $patient['ranap']['waktu_masuk'],
                    $patient['ranap']['waktu_keluar'],
                    $patient['pendaftaran']['no_rawat'],
                    $patient['pendaftaran']['no_rekam_medis'],
                    $patient['pasien']['data']['nama'],
                    $patient['pasien']['data']['jenis_pasien'],
                    $patient['ranap']['kamar']['kode_kamar'],
                    $patient['ranap']['kamar']['bangsal']['nama_bangsal'],
                    $patient['dokter']['nama_dokter'],
                    $patient['pendaftaran']['jenis_bayar'],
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
        $patients = InpatientsRepository::getAll(
            startDate: $this->startDate,
            endDate: $this->endDate,
            ageCategory: $this->ageCategory,
            gender: $this->gender,
            search: $this->search,
            type: $this->type,
            payType: $this->payType,
            limit: 0,
            ward: $this->ward,
            room: $this->room,
            doctor: $this->doctor,
            tniGroup: $this->tniGroup,
            inpatientStatus: $this->inpatientStatus
        );

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.inpatient-pdf', [
            'patients' => $patients,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->stream();
        }, 'data-rawat-inap-' . now()->format('Y-m-d-His') . '.pdf');
    }

    public function updated($attribute)
    {
        if ($attribute !== 'showFilters') {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->startDate = Carbon::now()->format('Y-m-d');
        $this->endDate = Carbon::now()->format('Y-m-d');
        $this->inpatientStatus = 'masih_perawatan';
        $this->status = $this->statusGroup[0]['value'];
        $this->gender = $this->genders[0]['value'];
        $this->ageCategory = $this->ageCategories[0]['value'];
        $this->type = $this->types[0]['value'];
        $this->tniGroup = $this->tniGroups[0]['value'];
        $this->payType = $this->payTypes[0]['value'];
        $this->doctor = $this->doctors[0]['value'];
        $this->ward = $this->wards[0]['value'];
        $this->room = $this->rooms[0]['value'];
        $this->resetPage();
    }

    public function getActiveFilterCountProperty(): int
    {
        $checks = [
            [$this->status, $this->statusGroup[0]['value'] ?? 'semua'],
            [$this->gender, $this->genders[0]['value'] ?? 'semua'],
            [$this->ageCategory, $this->ageCategories[0]['value'] ?? 'semua'],
            [$this->type, $this->types[0]['value'] ?? 'semua'],
            [$this->tniGroup, $this->tniGroups[0]['value'] ?? 'semua'],
            [$this->payType, $this->payTypes[0]['value'] ?? 'semua'],
            [$this->doctor, $this->doctors[0]['value'] ?? 'semua'],
            [$this->ward, $this->wards[0]['value'] ?? 'semua'],
            [$this->room, $this->rooms[0]['value'] ?? 'semua'],
        ];

        return collect($checks)->filter(fn($c) => $c[0] && $c[0] !== $c[1])->count();
    }
}
