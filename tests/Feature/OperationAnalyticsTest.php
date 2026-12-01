<?php

namespace Tests\Feature;

use App\Livewire\OperationSchedule\Recap;
use App\Models\User;
use App\Repository\OperationAnalyticsRepository;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class OperationAnalyticsTest extends TestCase
{
    private function createAuthorizedUser(): User
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'username' => 'test_admin_ops',
                'name' => 'Test Admin Ops',
                'password' => bcrypt('password'),
            ]);
        }

        Permission::firstOrCreate(['name' => 'operation-schedule recap', 'guard_name' => 'web']);
        $user->givePermissionTo('operation-schedule recap');

        return $user;
    }

    public function test_anesthesia_type_normalization(): void
    {
        $this->assertEquals('Spinal / Regional', OperationAnalyticsRepository::normalizeAnesthesiaType('spinal'));
        $this->assertEquals('Spinal / Regional', OperationAnalyticsRepository::normalizeAnesthesiaType('SOINAL'));
        $this->assertEquals('Spinal / Regional', OperationAnalyticsRepository::normalizeAnesthesiaType('SPNAL'));
        $this->assertEquals('Umum (GA)', OperationAnalyticsRepository::normalizeAnesthesiaType('UMUM'));
        $this->assertEquals('Umum (GA)', OperationAnalyticsRepository::normalizeAnesthesiaType('GA TIVA'));
        $this->assertEquals('Lokal', OperationAnalyticsRepository::normalizeAnesthesiaType('lokal'));
        $this->assertEquals('Tidak Tercatat', OperationAnalyticsRepository::normalizeAnesthesiaType('-'));
        $this->assertEquals('Tidak Tercatat', OperationAnalyticsRepository::normalizeAnesthesiaType(''));
    }

    public function test_repository_returns_complete_analytics_structures(): void
    {
        $start = '2026-01-01';
        $end = '2026-12-31';

        $summary = OperationAnalyticsRepository::getSummary($start, $end);
        $this->assertArrayHasKey('total_realisasi', $summary);
        $this->assertArrayHasKey('total_ranap', $summary);
        $this->assertArrayHasKey('total_ralan_poli', $summary);
        $this->assertArrayHasKey('total_ralan_igd', $summary);
        $this->assertArrayHasKey('total_booking', $summary);
        $this->assertArrayHasKey('total_laporan', $summary);
        $this->assertArrayHasKey('report_compliance_rate', $summary);
        $this->assertArrayHasKey('permintaan_pa_ya', $summary);
        $this->assertArrayHasKey('avg_actual_minutes', $summary);

        $trend = OperationAnalyticsRepository::getVolumeTrend($start, $end);
        $this->assertEquals('monthly', $trend['granularity']);
        $this->assertCount(12, $trend['labels']);

        $dailyTrend = OperationAnalyticsRepository::getVolumeTrend('2026-11-01', '2026-11-15');
        $this->assertEquals('daily', $dailyTrend['granularity']);
        $this->assertCount(15, $dailyTrend['labels']);

        $rooms = OperationAnalyticsRepository::getRoomUtilization($start, $end);
        $this->assertIsArray($rooms);

        $peakHours = OperationAnalyticsRepository::getPeakHours($start, $end);
        $this->assertCount(16, $peakHours['labels']); // 07:00 s/d 22:00
        $this->assertArrayHasKey('peak_hour', $peakHours);

        $operators = OperationAnalyticsRepository::getOperatorPerformance($start, $end);
        $this->assertIsArray($operators);

        $anesthesia = OperationAnalyticsRepository::getAnesthesiaAnalytics($start, $end);
        $this->assertArrayHasKey('doctors', $anesthesia);
        $this->assertArrayHasKey('types', $anesthesia);
    }

    public function test_operation_recap_page_renders_and_switches_to_analytics_chart_view(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/jadwal-operasi/rekap');
        $response->assertStatus(200);
        $response->assertSee('Analitik & Grafik', false);
        $response->assertSee('Cetak PDF Data', false);

        Livewire::actingAs($user)
            ->test(Recap::class)
            ->set('period', 'this_year')
            ->set('mainView', 'chart')
            ->assertSee('Tren Volume Operasi (Realisasi vs Booking)')
            ->assertSee('Utilisasi Ruang Kamar Bedah (OK)')
            ->assertSee('Kinerja Top 10 Dokter Operator')
            ->assertSee('Jenis & Dokter Anestesi', false);
    }

    public function test_operation_recap_export_pdf_downloads_file(): void
    {
        $user = $this->createAuthorizedUser();

        Livewire::actingAs($user)
            ->test(Recap::class)
            ->call('exportPdf')
            ->assertFileDownloaded();
    }
}
