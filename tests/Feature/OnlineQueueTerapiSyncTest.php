<?php

namespace Tests\Feature;

use App\Livewire\OnlineQueue\Tabs\RegistrationWithoutQueueTab;
use App\Models\User;
use App\Repository\OnlineQueueComplianceRepository;
use App\Services\Bpjs\TerapiAntreanApiClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class OnlineQueueTerapiSyncTest extends TestCase
{
    private const MONTH = '2026-12';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::put('terapi_api_bearer_token', 'fake-terapi-token', now()->addHour());
        app(TerapiAntreanApiClient::class)->clearMonthCache(self::MONTH);
        app(TerapiAntreanApiClient::class)->clearMonthCache('2026-11');
    }

    /**
     * Memastikan getSummary membaca struktur baru `registration_coverage` & `processing_time` dari API Terapi.
     */
    public function test_summary_maps_registration_coverage_and_processing_time(): void
    {
        Http::fake([
            '*/api/v1/bpjs/antrean/report/daily*' => Http::response(['success' => true, 'data' => []], 200),
            '*/api/v1/bpjs/antrean/report?*' => Http::response([
                'success' => true,
                'data' => [
                    'month' => self::MONTH,
                    'empty' => false,
                    'data_coverage' => ['dates_with_data' => 10, 'dates_in_month' => 31],
                    'totals' => [
                        'queues' => 100,
                        'compliant' => 92,
                        'non_compliant' => 8,
                        'with_sep' => 85,
                        'sep_validity_percent' => 85.0,
                    ],
                    'registration_coverage' => [
                        'total_registrations' => 120,
                        'with_queue' => 108,
                        'without_queue' => 12,
                        'with_queue_percent' => 90.0,
                        'without_queue_percent' => 10.0,
                    ],
                    'channels' => [
                        'jkn' => ['count' => 70, 'percent' => 70.0],
                        'onsite_counter' => ['count' => 20, 'percent' => 20.0],
                        'onsite_apm' => ['count' => 10, 'percent' => 10.0],
                        'other' => ['count' => 0, 'percent' => 0.0],
                    ],
                    'processing_time' => [
                        'unit' => 'minutes',
                        'total_avg' => 42.5,
                        'stages' => [],
                    ],
                ],
            ], 200),
        ]);

        $summary = OnlineQueueComplianceRepository::getSummary(2026, 12);

        $this->assertEquals(100, $summary['total_ralan']);
        $this->assertEquals(70.0, $summary['pct_jkn']);
        $this->assertEquals(90.0, $summary['utilization_pct']);
        $this->assertEquals(120, $summary['registration_coverage']['total_registrations']);
        $this->assertEquals(108, $summary['registration_coverage']['with_queue']);
        $this->assertEquals(12, $summary['registration_coverage']['without_queue']);
        $this->assertEquals(42.5, $summary['processing_time']['total_avg']);
    }

    /**
     * Memastikan breakdown poliklinik & dokter memetakan peserta JKN, Non JKN, status Batal,
     * serta fallback kode BPJS bila nama lokal null.
     */
    public function test_polyclinic_doctor_breakdown_maps_non_jkn_and_cancelled_fields(): void
    {
        Http::fake([
            '*/api/v1/bpjs/antrean/report/poly-doctor*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'polyclinic' => ['bpjs_code' => 'INT', 'name' => 'Poli Penyakit Dalam'],
                        'doctor' => ['bpjs_code' => 'DR01', 'name' => null],
                        'channels' => ['jkn' => 30, 'onsite_counter' => 10, 'onsite_apm' => 10, 'other' => 0],
                        'participants' => 42,
                        'participant_percent' => 84.0,
                        'statuses' => ['active' => 2, 'done' => 45, 'cancelled' => 3, 'other' => 0],
                        'compliant' => 48,
                        'non_compliant' => 2,
                        'total' => 50,
                    ],
                ],
            ], 200),
        ]);

        $rows = OnlineQueueComplianceRepository::getPolyclinicDoctorBreakdown(2026, 12);

        $this->assertCount(1, $rows);
        $this->assertEquals('Poli Penyakit Dalam', $rows[0]['nm_poli']);
        $this->assertEquals('DR01', $rows[0]['nm_dokter']);
        $this->assertEquals(42, $rows[0]['participants']);
        $this->assertEquals(8, $rows[0]['non_jkn']);
        $this->assertEquals(3, $rows[0]['cancelled']);
    }

    /**
     * Memastikan endpoint baru /registration-without-queue dan komponen tab Livewire berjalan dengan baik.
     */
    public function test_registration_without_queue_endpoint_and_tab_component(): void
    {
        Http::fake([
            '*/api/v1/bpjs/antrean/report/registration-without-queue*' => Http::response([
                'success' => true,
                'data' => [
                    [
                        'no_rawat' => '2026/12/03/000001',
                        'registration_date' => '2026-12-03',
                        'registration_time' => '08:15:00',
                        'polyclinic_name' => 'Poli Bedah',
                        'doctor_name' => 'dr. Uji Bedah, Sp.B',
                        'patient_type' => 'non_jkn',
                        'channel' => 'onsite_counter',
                        'has_sep' => false,
                        'reason' => 'no_schedule',
                        'reason_label' => 'Di luar jadwal praktik dokter',
                    ],
                ],
                'meta' => ['month' => self::MONTH, 'current_page' => 1, 'per_page' => 20, 'total' => 1, 'last_page' => 1],
                'summary_by_polyclinic' => [
                    ['polyclinic_name' => 'Poli Bedah', 'count' => 1],
                ],
                'summary_by_reason' => [
                    ['reason' => 'no_schedule', 'label' => 'Di luar jadwal praktik dokter', 'count' => 1],
                ],
            ], 200),
            '*/api/v1/bpjs/antrean/report?*' => Http::response([
                'success' => true,
                'data' => [
                    'month' => self::MONTH,
                    'totals' => ['queues' => 10, 'compliant' => 10, 'non_compliant' => 0, 'with_sep' => 8, 'sep_validity_percent' => 80.0],
                    'registration_coverage' => [
                        'total_registrations' => 11,
                        'with_queue' => 10,
                        'without_queue' => 1,
                        'with_queue_percent' => 90.9,
                        'without_queue_percent' => 9.1,
                    ],
                    'channels' => ['jkn' => ['count' => 7], 'onsite_counter' => ['count' => 2], 'onsite_apm' => ['count' => 1], 'other' => ['count' => 0]],
                ],
            ], 200),
        ]);

        $user = User::first();
        if ($user) {
            $this->actingAs($user);
        }

        Livewire::withoutLazyLoading()
            ->test(RegistrationWithoutQueueTab::class, ['year' => 2026, 'month' => 12])
            ->assertSee('Registrasi Rawat Jalan Tanpa Antrean Online')
            ->assertSee('2026/12/03/000001')
            ->assertSee('Poli Bedah')
            ->assertSee('Di luar jadwal praktik dokter')
            ->call('setReason', 'no_schedule')
            ->assertSet('reasonFilter', 'no_schedule');
    }

    /**
     * Memastikan pada bulan berjalan, data tanggal masa depan (setelah hari ini) TIDAK dihitung
     * baik pada ringkasan KPI, tren harian, mismatches, maupun bulan masa depan.
     */
    public function test_current_month_caps_calculations_to_today_and_excludes_future_dates(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0));

        try {
            app(TerapiAntreanApiClient::class)->clearMonthCache('2026-12');

            Http::fake([
                '*/api/v1/bpjs/antrean/report/daily*' => Http::response([
                    'success' => true,
                    'data' => [
                        ['date' => '2026-12-01', 'compliant' => 9, 'non_compliant' => 1, 'channels' => ['jkn' => 7, 'onsite_counter' => 2, 'onsite_apm' => 1, 'other' => 0]],
                        ['date' => '2026-12-03', 'compliant' => 10, 'non_compliant' => 0, 'channels' => ['jkn' => 8, 'onsite_counter' => 1, 'onsite_apm' => 1, 'other' => 0]],
                        // Tanggal masa depan (4 Des & 10 Des) harus diabaikan!
                        ['date' => '2026-12-04', 'compliant' => 0, 'non_compliant' => 50, 'channels' => ['jkn' => 50, 'onsite_counter' => 0, 'onsite_apm' => 0, 'other' => 0]],
                        ['date' => '2026-12-10', 'compliant' => 0, 'non_compliant' => 30, 'channels' => ['jkn' => 30, 'onsite_counter' => 0, 'onsite_apm' => 0, 'other' => 0]],
                    ],
                ], 200),
                '*/api/v1/bpjs/antrean/report/mismatches*' => Http::response([
                    'success' => true,
                    'data' => [
                        ['booking_code' => 'B001', 'date' => '2026-12-02', 'polyclinic_bpjs_code' => 'INT', 'reasons' => ['Belum SEP'], 'visit_purpose' => 'Kontrol', 'reference_no' => '-', 'sep_no' => '-', 'referral_no' => '-', 'skdp_no' => '-'],
                        ['booking_code' => 'B999', 'date' => '2026-12-08', 'polyclinic_bpjs_code' => 'INT', 'reasons' => ['Booking masa depan'], 'visit_purpose' => 'Kontrol', 'reference_no' => '-', 'sep_no' => '-', 'referral_no' => '-', 'skdp_no' => '-'],
                    ],
                    'meta' => ['total' => 2],
                ], 200),
                '*/api/v1/bpjs/antrean/report?*' => Http::response([
                    'success' => true,
                    'data' => [
                        'month' => '2026-12',
                        'data_coverage' => ['dates_with_data' => 4, 'dates_in_month' => 31],
                        'totals' => ['queues' => 100, 'compliant' => 19, 'non_compliant' => 81, 'with_sep' => 18, 'sep_validity_percent' => 18.0],
                        'registration_coverage' => ['total_registrations' => 20, 'with_queue' => 20, 'without_queue' => 0, 'with_queue_percent' => 100.0, 'without_queue_percent' => 0.0],
                        'channels' => ['jkn' => ['count' => 95], 'onsite_counter' => ['count' => 3], 'onsite_apm' => ['count' => 2], 'other' => ['count' => 0]],
                    ],
                ], 200),
            ]);

            // 1. Summary bulan berjalan hanya menghitung 1 Des + 3 Des = 20 antrean (bukan 100!)
            $summary = OnlineQueueComplianceRepository::getSummary(2026, 12);
            $this->assertEquals('2026-12-03', $summary['cutoff_date']);
            $this->assertEquals(20, $summary['total_ralan']);
            $this->assertEquals(15, $summary['total_jkn']);
            $this->assertEquals(19, $summary['compliant']);
            $this->assertEquals(1, $summary['non_compliant']);

            // 2. Tren harian bulan berjalan hanya 3 hari (1, 2, 3 Desember), tidak sampai 31 Desember
            $daily = OnlineQueueComplianceRepository::getDailyTrend(2026, 12);
            $this->assertCount(3, $daily);
            $this->assertEquals('2026-12-03', $daily[2]['date']);

            // 3. Mismatches memfilter keluar booking masa depan (2026-12-08)
            $mismatches = OnlineQueueComplianceRepository::getJknConformityDetails(2026, 12);
            $this->assertCount(1, $mismatches['rows']);
            $this->assertEquals('B001', $mismatches['rows'][0]['no_rawat']);

            // 4. Bulan masa depan (Januari 2027) harus 0 & kosong
            $futureSummary = OnlineQueueComplianceRepository::getSummary(2027, 1);
            $this->assertEquals(0, $futureSummary['total_ralan']);
            $this->assertEmpty(OnlineQueueComplianceRepository::getDailyTrend(2027, 1));
        } finally {
            Carbon::setTestNow();
        }
    }
}
