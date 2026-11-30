<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Livewire\Livewire;
use App\Livewire\Inpatient\Report;
use App\Repository\InpatientReportRepository;
use Spatie\Permission\Models\Permission;

class InpatientRoomCounterTest extends TestCase
{
    private function createAuthorizedUser(): User
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'username' => 'test_admin',
                'name' => 'Test Admin',
                'password' => bcrypt('password'),
            ]);
        }

        Permission::firstOrCreate(['name' => 'inpatient report', 'guard_name' => 'web']);
        Permission::firstOrCreate(['name' => 'inpatient show', 'guard_name' => 'web']);

        $user->givePermissionTo(['inpatient report', 'inpatient show']);

        return $user;
    }

    public function test_repository_computes_room_usage_counter(): void
    {
        $data = InpatientReportRepository::getRoomUsageCounter([
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-30',
        ]);

        $this->assertIsArray($data);
        $this->assertArrayHasKey('summary', $data);
        $this->assertArrayHasKey('rooms', $data);
        $this->assertArrayHasKey('classes', $data);
        $this->assertArrayHasKey('wards', $data);

        $summary = $data['summary'];
        $this->assertArrayHasKey('total_kamar_aktif', $summary);
        $this->assertArrayHasKey('total_counter', $summary);
        $this->assertArrayHasKey('total_hari_rawat', $summary);
        $this->assertArrayHasKey('alos_kamar', $summary);
        $this->assertArrayHasKey('realtime_terisi', $summary);
        $this->assertArrayHasKey('realtime_kosong', $summary);
    }

    public function test_repository_fetches_room_patient_details(): void
    {
        $counterData = InpatientReportRepository::getRoomUsageCounter([
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-30',
        ]);

        $firstRoom = $counterData['rooms'][0] ?? null;
        if ($firstRoom) {
            $details = InpatientReportRepository::getRoomPatientDetails(
                kdKamar: $firstRoom['kd_kamar'],
                startDate: '2026-11-01',
                endDate: '2026-11-30'
            );

            $this->assertIsArray($details);
            if (!empty($details)) {
                $firstPatient = $details[0];
                $this->assertArrayHasKey('no_rawat', $firstPatient);
                $this->assertArrayHasKey('nm_pasien', $firstPatient);
                $this->assertArrayHasKey('tgl_masuk', $firstPatient);
            }
        } else {
            $this->assertTrue(true);
        }
    }

    public function test_authenticated_user_can_access_inpatient_room_counter_tab(): void
    {
        $user = $this->createAuthorizedUser();

        Livewire::actingAs($user)
            ->test(Report::class)
            ->call('switchTab', 'penggunaan_kamar')
            ->assertSet('activeTab', 'penggunaan_kamar')
            ->assertSee('Penggunaan Kamar (Counter)')
            ->assertSee('Kapasitas Tempat Tidur')
            ->assertSee('Frekuensi Pemakaian')
            ->assertSee('Sebaran Penggunaan Kamar per Kelas Perawatan');
    }

    public function test_modal_drill_down_opens_and_closes(): void
    {
        $user = $this->createAuthorizedUser();

        $counterData = InpatientReportRepository::getRoomUsageCounter([
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-30',
        ]);

        $firstRoom = $counterData['rooms'][0] ?? null;
        if (!$firstRoom) {
            $this->markTestSkipped('No rooms available');
        }

        Livewire::actingAs($user)
            ->test(Report::class)
            ->call('switchTab', 'penggunaan_kamar')
            ->call('openRoomDetail', $firstRoom['kd_kamar'])
            ->assertSet('showRoomDetailModal', true)
            ->assertSet('selectedRoomCode', $firstRoom['kd_kamar'])
            ->assertSee('Riwayat Pasien Kamar:')
            ->call('closeRoomDetail')
            ->assertSet('showRoomDetailModal', false)
            ->assertSet('selectedRoomCode', null);
    }

    public function test_room_counter_pdf_export(): void
    {
        $user = $this->createAuthorizedUser();

        $response = Livewire::actingAs($user)
            ->test(Report::class)
            ->call('switchTab', 'penggunaan_kamar')
            ->call('exportPdf');

        $response->assertFileDownloaded();
    }

    public function test_room_counter_excel_export(): void
    {
        $user = $this->createAuthorizedUser();

        $response = Livewire::actingAs($user)
            ->test(Report::class)
            ->call('switchTab', 'penggunaan_kamar')
            ->call('exportExcel');

        $response->assertFileDownloaded();
    }
}
