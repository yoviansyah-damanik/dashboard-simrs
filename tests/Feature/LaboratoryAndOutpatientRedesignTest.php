<?php

namespace Tests\Feature;

use App\Livewire\Laboratory\CriticalValues;
use App\Models\User;
use App\Repository\LaboratoryRepository;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LaboratoryAndOutpatientRedesignTest extends TestCase
{
    private function createAuthorizedUser(): User
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'username' => 'test_admin_lab_ralan',
                'name' => 'Test Admin Lab',
                'password' => bcrypt('password'),
            ]);
        }

        $permissions = [
            'outpatient show',
            'registered-patient recap',
            'laboratory show',
            'laboratory recap',
        ];
        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_ralan_page_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/ralan');
        $response->assertStatus(200);
        $response->assertSee('Data Pasien Rawat Jalan (Poliklinik)');
        $response->assertSee('Filter Lanjutan');
        $response->assertSee('Cetak PDF Data');
    }

    public function test_pendaftaran_rekap_grafik_mode_renders_redesigned_charts(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/pendaftaran/rekap?mode=grafik');
        $response->assertStatus(200);
        $response->assertSee('Ringkasan Layanan &amp; Demografi', false);
        $response->assertSee('Distribusi Unit, Dokter DPJP, &amp; Penjamin', false);
        $response->assertSee('Analisis Kedinasan TNI &amp; POLRI', false);
    }

    public function test_laboratory_recap_includes_sample_and_tat_analytics(): void
    {
        $user = $this->createAuthorizedUser();

        $sampleStats = LaboratoryRepository::getSampleAnalytics('2026-01-01', '2026-12-31');
        $this->assertArrayHasKey('total_permintaan', $sampleStats);
        $this->assertArrayHasKey('sampel_diambil', $sampleStats);
        $this->assertArrayHasKey('hasil_selesai', $sampleStats);
        $this->assertArrayHasKey('avg_tat_sampel', $sampleStats);
        $this->assertArrayHasKey('avg_tat_hasil', $sampleStats);
        $this->assertArrayHasKey('avg_tat_total', $sampleStats);

        $response = $this->actingAs($user)->get('/laboratorium/rekap');
        $response->assertStatus(200);
        $response->assertSee('Rekapitulasi Data Sampel &amp; Turnaround Time (TAT)', false);
        $response->assertSee('Buka Nilai Kritis');
    }

    public function test_lab_flag_classification(): void
    {
        $this->assertEquals('high', LaboratoryRepository::classifyLabFlag('h'));
        $this->assertEquals('high', LaboratoryRepository::classifyLabFlag('HH'));
        $this->assertEquals('high', LaboratoryRepository::classifyLabFlag('t'));
        $this->assertEquals('low', LaboratoryRepository::classifyLabFlag('l'));
        $this->assertEquals('low', LaboratoryRepository::classifyLabFlag('low'));
        $this->assertEquals('normal', LaboratoryRepository::classifyLabFlag(''));
    }

    public function test_laboratory_critical_values_page_and_pdf_export(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/laboratorium/nilai-kritis');
        $response->assertStatus(200);
        $response->assertSee('Monitoring Nilai Kritis &amp; Hasil Abnormal Laboratorium', false);
        $response->assertSee('Nilai Tinggi (H / HH / T)');
        $response->assertSee('Nilai Rendah (L / LL)');

        Livewire::actingAs($user)
            ->test(CriticalValues::class)
            ->set('search', 'ZZZZ_NO_MATCH')
            ->call('exportPdf')
            ->assertFileDownloaded();
    }
}
