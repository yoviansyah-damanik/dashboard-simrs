<?php

namespace App\Repository;

use App\Models\Tni;
use App\Models\Polri;
use App\Models\Ethnic;
use App\Models\Company;
use App\Models\Patient;
use App\Models\Regency;
use App\Models\TniUnit;
use App\Models\Village;
use App\Models\District;
use App\Models\Language;
use App\Models\Province;
use App\Models\TniGroup;
use App\Models\Disability;
use App\Models\PolriGroup;
use App\Helpers\DateHelper;
use App\Helpers\SirsHelper;
use App\Models\PersonResponsibility;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

interface PatientInterface
{
    public static function getPatient(Patient $patient): array;
    public static function getAll(
        int $limit,
        ?string $ageCategory = null,
        ?string $search = null,
        ?string $gender = null
    ): LengthAwarePaginator | \Illuminate\Support\Collection | array;
    public static function getMapping(Patient $patient): array;
    public static function getRelations();
}

class PatientRepository implements PatientInterface
{
    private static $personResponsibilityData;

    const LIMIT_DEFAULT = 25; // JUMLAH DATA PER HALAMAN DITAMPILKAN DEFAULT

    /**
     * Fungsi untuk menentukan relasi tabel.
     * Seluruh relasi didenefisikan pada fungsi ini untuk menghindari N+1.
     * Key dari setiap relasi merupakan relasi yang telah diimplementasi pada model Patient.
     * Null untuk menampilkan seluruh kolom atau array berisi nama-nama kolom.
     * @return array
     */
    private function relations(): array
    {
        return [
            'kelurahan' => [
                'table_name' => Village::getTableName(),
                'column_added' => [Village::NAMA_KELURAHAN]
            ],
            'kecamatan' => [
                'table_name' => District::getTableName(),
                'column_added' => [District::NAMA_KECAMATAN]
            ],
            'kabupaten' => [
                'table_name' => Regency::getTableName(),
                'column_added' => [Regency::NAMA_KABUPATEN]
            ],
            'propinsi' => [
                'table_name' => Province::getTableName(),
                'column_added' => [Province::NAMA_PROPINSI]
            ],
            'suku' => [
                'table_name' => Ethnic::getTableName(),
                'column_added' => [Ethnic::NAMA_SUKU_BANGSA]
            ],
            'cacat' => [
                'table_name' => Disability::getTableName(),
                'column_added' => [Disability::NAMA_CACAT]
            ],
            'bahasa' => [
                'table_name' => Language::getTableName(),
                'column_added' => [Language::NAMA_BAHASA]
            ],
            'penanggungjawab' => [
                'table_name' => PersonResponsibility::getTableName(),
                'column_added' => [PersonResponsibility::PENANGGUNGJAWAB, PersonResponsibility::NAMA, PersonResponsibility::ALAMAT]
            ],
            'perusahaan_pasien' => [
                'table_name' => Company::getTableName(),
                'column_added' => [Company::NAMA_PERUSAHAAN]
            ],
            'tni' => [
                'table_name' => Tni::getTableName(),
                'column_added' => [
                    Tni::GOLONGAN,
                    Tni::PANGKAT,
                    Tni::SATUAN,
                    Tni::JABATAN
                ]
            ],
            'polri' => [
                'table_name' => Polri::getTableName(),
                'column_added' => [
                    Polri::GOLONGAN,
                    Polri::PANGKAT,
                    Polri::SATUAN,
                    Polri::JABATAN
                ]
            ],
            'tni.golongan' => [
                'table_name' => TniGroup::getTableName(),
                'column_added' => []
            ],
            'tni.satuan' => [
                'table_name' => TniUnit::getTableName(),
                'column_added' => []
            ],
            'polri.golongan' => [
                'table_name' => PolriGroup::getTableName(),
                'column_added' => []
            ],
            'polri.satuan' => [
                'table_name' => PolriGroup::getTableName(),
                'column_added' => []
            ]
        ];
    }

    /**
     * Fungsi ini digunakan untuk menstrukturisasi ulang struktur data pasien
     * menjadi satu metadata yang utuh.
     * Perhatikan setiap key harus berbeda. Jika terdapat key yang sama, mapping ulang key tersebut.
     * @return array
     */
    private function reconstruction(Patient $patient): array
    {
        // Menghilangkan variabel ganda
        $exceptPatientData = [
            ...collect($this->relations())->map(fn($item, $key) => $key)
        ];

        $exceptData = []; // Tambahkan jika ada data yang tidak ingin dimapping ulang

        $result = collect([
            ...collect($patient)
                ->except($exceptPatientData)
                ->toArray(),
            ...collect((new static)->relations())->map(
                function ($item, $key) use ($patient) {
                    if (!empty($item['column_added']) && is_array($item['column_added']))
                        return collect($patient->{$key})
                            ->only($item['column_added'])
                            ->toArray();

                    return $patient->{$key}?->toArray();
                },
            )->collapse(),
            ...collect($patient->tni ? $patient->tni->golongan->toArray() : []),
            ...collect($patient->tni ? $patient->tni->satuan->toArray() : []),
            ...collect($patient->polri ? $patient->polri->golongan->toArray() : []),
        ])->except($exceptData)
            ->toArray();

        return $result;
    }

    /**
     * Fungsi ini bersifat final. Merubah mapping berakibat pada struktur data yang ditampilkan.
     * Jika ingin merubah isi data, ubahlah pada fungsi reconstruction().
     * @param $patient array
     * @return array
     */
    private function mapping(array $data): array
    {
        return [
            'data' => [
                'no_rekam_medis' => $data[Patient::NO_REKAM_MEDIS],
                'nik' => $data[Patient::NIK],
                'nama' => $data[Patient::NAMA_PASIEN],
                'tanggal_lahir' => DateHelper::dateFormat($data[Patient::TANGGAL_LAHIR], isTranslated: true),
                'tempat_lahir' => $data[Patient::TEMPAT_LAHIR],
                'umur' => DateHelper::getAge($data[Patient::TANGGAL_LAHIR], true, true),
                'jenis_kelamin' => $data[Patient::JENIS_KELAMIN] == 'L' ? 'Laki-laki' : 'Perempuan',
                'nama_ibu' => $data[Patient::NAMA_IBU],
                'gol_darah' => $data[Patient::GOL_DARAH],
                'pekerjaan' => $data[Patient::PEKERJAAN],
                'status_nikah' => $data[Patient::STATUS_NIKAH],
                'agama' => $data[Patient::AGAMA],
                'no_telp' => $data[Patient::NO_TELP],
                'pendidikan' => $data[Patient::PENDIDIKAN],
                'alamat' => $data[Patient::ALAMAT] . ', ' . $data[Patient::KELURAHAN] . ', ' . $data[Patient::KECAMATAN] . ', ' . $data[Patient::KABUPATEN] . ', ' . $data[Patient::PROPINSI],
                'suku_bangsa' => $data[Ethnic::NAMA_SUKU_BANGSA],
                'bahasa' => $data[Patient::BAHASA],
                'email' => $data[Patient::EMAIL],
                'nip' => $data[Patient::NIP],
                'perusahaan' => $data[Company::NAMA_PERUSAHAAN],
                'cacat_fisik' => $data[Disability::NAMA_CACAT],
                'no_peserta' => $data[Patient::NOKA],
                'jenis_bayar' => $data[PersonResponsibility::PENANGGUNGJAWAB],
                'jenis_pasien' => empty($data[Polri::PANGKAT]) && empty($data[Tni::PANGKAT]) ? 'Umum' : (!empty($data[Polri::PANGKAT]) ? 'Polri' : 'TNI - ' . $data[TniGroup::NAMA_GOLONGAN] . ' - ' . $data[TniUnit::NAMA_SATUAN]),
            ],
            'penanggungjawab' => [
                'nama' => $data[Patient::NAMA_PJ],
                'status' => $data[Patient::STATUS_PJ],
                'pekerjaan' => $data[Patient::PEKERJAAN_PJ],
                'alamat' => $data[Patient::ALAMAT_PJ],
                'kelurahan' => $data[Patient::KELURAHAN_PJ],
                'kecamatan' => $data[Patient::KECAMATAN_PJ],
                'kabupaten' => $data[Patient::KABUPATEN_PJ],
                'propinsi' => $data[Patient::PROPINSI_PJ],
            ],
            'tgl_daftar' => DateHelper::dateFormat($data[Patient::TGL_DAFTAR]),
        ];
    }

    /**
     * Fungsi ini untuk mapping data pasien dari luar repo.
     * Data yang diberikan berupa Data Pasien atau Nomor Rekam Medis Pasien
     * @return array
     */
    public static function getMapping(Patient | int $patient): array
    {
        if (is_integer($patient)) {
            $patient = Patient::where(Patient::NO_REKAM_MEDIS, $patient)
                ->first();
        }

        return (new self)
            ->mapping((new self)->reconstruction($patient));
    }

    /**
     * Fungsi ini digunakan untuk memberikan variabel relasi ketika dipanggil dari class lain.
     * @return void
     */
    public static function getRelations()
    {
        return (new static)->relations();
    }

    /**
     * Fungsi ini untuk memanggil data per pasien.
     * @param $patient Patient
     * @return array
     */
    public static function getPatient(Patient $patient): array
    {
        return (new self)
            ->mapping((new self)->reconstruction($patient->load(collect((new static)->relations())->keys()->toArray())));
    }

    /**
     * Fungsi ini untuk memanggil data pasien
     * @param string $ageCategory null, kode kelompok umur dari simrs.kelompok_umur (NEO|BAY|BAL|ANK|RMJ|DWS|PRL|LNS)
     * @param string $gender Hanya 'L' | 'P' atau kosongkan jika semua
     * @return array
     */
    public static function getAll(
        int $limit = self::LIMIT_DEFAULT,
        ?string $ageCategory = null,
        ?string $search = null,
        ?string $gender = null,
        ?string $type = null,
        ?string $payType = null,
        ?string $tniGroup = null,
        ?string $tniUnit = null,
        ?string $polriGroup = null,
        string $sortBy = Patient::NO_REKAM_MEDIS,
        string $sortDir = 'asc'
    ): LengthAwarePaginator | \Illuminate\Support\Collection | array {
        $allowedSorts = [
            Patient::NO_REKAM_MEDIS,
            Patient::NAMA_PASIEN,
            Patient::TANGGAL_LAHIR,
            Patient::TGL_DAFTAR,
        ];
        $orderCol = in_array($sortBy, $allowedSorts, true) ? $sortBy : Patient::NO_REKAM_MEDIS;
        $orderDir = strtolower($sortDir) === 'desc' ? 'desc' : 'asc';
        $trimmedSearch = trim((string) $search);

        $result = Patient::with([
            ...collect((new static)->relations())->keys()->toArray()
        ])
            ->when(
                $ageCategory && array_key_exists($ageCategory, SirsHelper::getAgeGroupCategories()),
                fn($q) => $q->whereRaw(SirsHelper::ageGroupCategoryWhereRaw($ageCategory, Patient::TANGGAL_LAHIR))
            )

            ->when(
                in_array($gender, collect(Patient::KELOMPOK_JENIS_KELAMIN)->keys()->toArray()),
                fn($q) => $q->where(Patient::JENIS_KELAMIN, $gender)
            )

            ->when(
                in_array($type, collect(Patient::KELOMPOK_PASIEN)->keys()->toArray()),
                fn($q) => $q
                    // Sesuaikan dengan KELOMPOK PASIEN
                    ->when($type == 'umum', fn($r) => $r->doesntHave('polri')
                        ->doesntHave('tni'))
                    ->when($type == 'polri', fn($r) => $r->has('polri'))
                    ->when(
                        $type == 'tni',
                        fn($r) => $r->whereHas('tni')
                            ->when(
                                !is_null($tniGroup) && $tniGroup != 'semua',
                                fn($s) => $s->whereHas('tni', fn($s) => $s->where(Tni::GOLONGAN, $tniGroup))
                            )
                            ->when(
                                !is_null($tniUnit) && $tniUnit != 'semua',
                                fn($s) => $s->whereHas('tni', fn($s) => $s->where(Tni::SATUAN, $tniUnit))
                            )
                            ->when(
                                !is_null($polriGroup) && $polriGroup != 'semua',
                                fn($s) => $s->whereHas('polri', fn($s) => $s->where(Polri::GOLONGAN, $polriGroup))
                            )
                    )
            )
            ->when(
                in_array($payType, collect(PersonResponsibilityRepository::getAll())->pluck('kode_penanggungjawab')->toArray()),
                fn($q) =>
                $q->where(Patient::PENANGGUNGJAWAB, $payType)
            )
            ->when(
                !is_null($tniGroup) && $tniGroup != 'semua',
                fn($q) =>
                $q->whereHas('tni', fn($q) => $q->where(Tni::GOLONGAN, $tniGroup))
            )
            ->when(
                !is_null($polriGroup) && $polriGroup != 'semua',
                fn($q) =>
                $q->whereHas('polri', fn($q) => $q->where(Polri::GOLONGAN, $polriGroup))
            )
            ->when($trimmedSearch !== '', function ($q) use ($trimmedSearch) {
                $pattern = mb_strlen($trimmedSearch) >= 3 ? '%' . $trimmedSearch . '%' : $trimmedSearch . '%';
                $q->whereAny([Patient::NO_REKAM_MEDIS, Patient::NAMA_PASIEN, Patient::NIK, Patient::NOKA], 'like', $pattern);
            })
            ->orderBy($orderCol, $orderDir)
            ->when($orderCol !== Patient::NO_REKAM_MEDIS, fn($q) => $q->orderBy(Patient::NO_REKAM_MEDIS, 'asc'))
            ->when($limit > 0, fn($q) => $q->paginate($limit), fn($q) => $q->get());


        $collection = $result instanceof LengthAwarePaginator ? $result->getCollection() : $result;

        $collection->transform(function ($value) {
            return (new self)->mapping((new self)->reconstruction($value));
        });

        return $result;

    }

    /**
     * Fungsi ini untuk memanggil data pasien terdaftar
     * @param string $startDate Variabel untuk menentukan tanggal mulai
     * @param string $endDate Variabel untuk menentukan tanggal akhir
     * @return void
     */
    public static function getRecap(
        ?string $type = null,
    ) {
        return Patient::when(
            !static::$personResponsibilityData,
            fn($q) => $q->whereIn(
                Patient::getTableName() . '.' . Patient::KODE_PERUSAHAAN,
                collect(PersonResponsibilityRepository::getAll(limit: 0))->pluck('kode_penanggungjawab')->toArray()
            )
                ->when(
                    $type,
                    fn($q) => $q->when($type == 'ageGroup', function ($r) {
                        $selects = collect(SirsHelper::getAgeGroupCategories())
                            ->map(fn($group, $kode) => 'IFNULL(SUM(CASE WHEN ' . SirsHelper::ageGroupCategoryWhereRaw($kode, Patient::TANGGAL_LAHIR) . ' THEN 1 ELSE 0 END),0) AS \'' . $kode . '\'')
                            ->implode(',');

                        $r->selectRaw($selects);
                    })->when($type == 'genderGroup', function ($r) {
                        $condition = '';

                        foreach (Patient::KELOMPOK_JENIS_KELAMIN as $key => $jenisKelamin) {
                            $condition .= 'IFNULL(SUM(CASE WHEN ' . Patient::getTableName() . '.' . Patient::JENIS_KELAMIN . ' = \'' . $key . '\' THEN 1 ELSE 0 END),0) AS \'' . $key . '\'';

                            if (array_search($key, array_values(array_keys(Patient::KELOMPOK_JENIS_KELAMIN))) < count(Patient::KELOMPOK_JENIS_KELAMIN) - 1)
                                $condition .= ',';
                        }

                        $r->join(Patient::getTableName(), Patient::getTableName() . '.' . Patient::NO_REKAM_MEDIS, '=', Patient::getTableName() . '.' . Patient::NO_REKAM_MEDIS)
                            ->selectRaw($condition);
                    })->when($type == 'typeGroup', function ($r) {
                        $r->selectRaw(
                            'IFNULL(SUM(CASE WHEN ' . Polri::PANGKAT . ' IS NOT NULL THEN 1 ELSE 0 END), 0) as \'polri\','
                                . 'IFNULL(SUM(CASE WHEN ' . Tni::PANGKAT . ' IS NOT NULL THEN 1 ELSE 0 END), 0) as \'tni\','
                                . 'IFNULL(SUM(CASE WHEN ' . Tni::PANGKAT . ' IS NULL AND ' . Polri::PANGKAT . ' IS NULL THEN 1 ELSE 0 END), 0) as \'umum\''
                        )
                            ->join(Tni::getTableName(), Patient::getTableName() . '.' . Patient::NO_REKAM_MEDIS, '=', Tni::getTableName() . '.' . Tni::NO_REKAM_MEDIS, 'left')
                            ->join(Polri::getTableName(), Patient::getTableName() . '.' . Patient::NO_REKAM_MEDIS, '=', Polri::getTableName() . '.' . Polri::NO_REKAM_MEDIS, 'left');
                    })->when($type == 'tniGroup', function ($r) {
                        $condition = '';
                        $tniData = TniGroupRepository::getAll(limit: 0);
                        foreach ($tniData as $idx => $item) {
                            $condition .= 'IFNULL(SUM(CASE WHEN ' . Tni::getTableName() . '.' . Tni::GOLONGAN . ' = \'' . $item['kode_golongan'] . '\' THEN 1 ELSE 0 END),0) AS \'' . $item['nama_golongan'] . '\'';

                            if ($idx < count($tniData) - 1)
                                $condition .= ',';
                        }

                        $r->join(Tni::getTableName(), Patient::getTableName() . '.' . Patient::NO_REKAM_MEDIS, '=', Tni::getTableName() . '.' . Tni::NO_REKAM_MEDIS)
                            ->selectRaw($condition);
                    })->when($type == 'polriGroup', function ($r) {
                        $condition = '';
                        $polriData = PolriGroupRepository::getAll(limit: 0);
                        foreach ($polriData as $idx => $item) {
                            $condition .= 'IFNULL(SUM(CASE WHEN ' . Polri::getTableName() . '.' . Polri::GOLONGAN . ' = \'' . $item['kode_golongan'] . '\' THEN 1 ELSE 0 END),0) AS \'' . $item['nama_golongan'] . '\'';

                            if ($idx < count($polriData) - 1)
                                $condition .= ',';
                        }

                        $r->join(Polri::getTableName(), Patient::getTableName() . '.' . Patient::NO_REKAM_MEDIS, '=', Polri::getTableName() . '.' . Polri::NO_REKAM_MEDIS)
                            ->selectRaw($condition);
                    })->first()
                        ->toArray(),
                    fn($q) => $q->selectRaw('IFNULL(count(' . Patient::NO_REKAM_MEDIS . '),0) as count')
                        ->first()['count']
                )
        );
    }

    /**
     * Ringkasan KPI eksekutif master data pasien (di-cache 5 menit agar akses halaman cepat).
     */
    public static function getSummaryStats(): array
    {
        return Cache::remember('patient_master_summary_stats', 300, function () {
            $db = DB::connection('simrs');
            $monthStart = now()->startOfMonth()->format('Y-m-d');
            $monthEnd = now()->endOfMonth()->format('Y-m-d');

            $base = $db->table('pasien')
                ->selectRaw("
                    COUNT(*) as total,
                    SUM(CASE WHEN jk = 'L' THEN 1 ELSE 0 END) as laki_laki,
                    SUM(CASE WHEN jk = 'P' THEN 1 ELSE 0 END) as perempuan,
                    SUM(CASE WHEN tgl_daftar BETWEEN ? AND ? THEN 1 ELSE 0 END) as baru_bulan_ini,
                    SUM(CASE WHEN no_peserta IS NOT NULL AND TRIM(no_peserta) NOT IN ('', '-', '0') THEN 1 ELSE 0 END) as dengan_bpjs
                ", [$monthStart, $monthEnd])
                ->first();

            $totalTni = (int) $db->table('pasien_tni')->count();
            $totalPolri = (int) $db->table('pasien_polri')->count();

            $total = (int) ($base->total ?? 0);
            $laki = (int) ($base->laki_laki ?? 0);
            $perempuan = (int) ($base->perempuan ?? 0);
            $denganBpjs = (int) ($base->dengan_bpjs ?? 0);
            $totalUmum = max(0, $total - $totalTni - $totalPolri);

            return [
                'total' => $total,
                'laki_laki' => $laki,
                'perempuan' => $perempuan,
                'pct_laki' => $total > 0 ? round(($laki / $total) * 100, 1) : 0,
                'pct_perempuan' => $total > 0 ? round(($perempuan / $total) * 100, 1) : 0,
                'baru_bulan_ini' => (int) ($base->baru_bulan_ini ?? 0),
                'total_tni' => $totalTni,
                'total_polri' => $totalPolri,
                'total_umum' => $totalUmum,
                'dengan_bpjs' => $denganBpjs,
                'pct_bpjs' => $total > 0 ? round(($denganBpjs / $total) * 100, 1) : 0,
            ];
        });
    }
}
