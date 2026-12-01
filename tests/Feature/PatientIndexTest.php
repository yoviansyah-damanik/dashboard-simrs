<?php

namespace Tests\Feature;

use App\Livewire\Patient\Index;
use App\Models\User;
use App\Repository\PatientRepository;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PatientIndexTest extends TestCase
{
    private function createAuthorizedUser(): User
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'username' => 'test_admin_patient',
                'name' => 'Test Admin Patient',
                'password' => bcrypt('password'),
            ]);
        }

        Permission::firstOrCreate(['name' => 'patient show', 'guard_name' => 'web']);
        $user->givePermissionTo('patient show');

        return $user;
    }

    public function test_patient_page_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/pasien');
        $response->assertStatus(200);
        $response->assertSee('Data Master Pasien SIMRS');
        $response->assertSee('Total Master Pasien');
        $response->assertSee('Pasien Baru Bulan Ini');
        $response->assertSee('Komposisi Gender');
        $response->assertSee('Kedinasan & BPJS', false);
        $response->assertSee('Filter Lanjutan');
        $response->assertSee('Sensor Privasi');
        $response->assertSee('Cetak PDF Data');
    }

    public function test_patient_summary_stats_structure(): void
    {
        $stats = PatientRepository::getSummaryStats();

        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('laki_laki', $stats);
        $this->assertArrayHasKey('perempuan', $stats);
        $this->assertArrayHasKey('baru_bulan_ini', $stats);
        $this->assertArrayHasKey('total_tni', $stats);
        $this->assertArrayHasKey('total_polri', $stats);
        $this->assertArrayHasKey('total_umum', $stats);
        $this->assertArrayHasKey('dengan_bpjs', $stats);
        $this->assertArrayHasKey('pct_bpjs', $stats);
    }

    public function test_privacy_masking_helper_works_correctly(): void
    {
        $this->assertEquals('054***', Index::maskText('054123', 'rm'));
        $this->assertEquals('1271********0001', Index::maskText('1271010101900001', 'nik'));
        $this->assertEquals('B**i S*****o', Index::maskText('Budi Santoso', 'name'));
        $this->assertEquals('-', Index::maskText('', 'name'));
    }

    public function test_livewire_sorting_filtering_and_privacy_toggle(): void
    {
        $user = $this->createAuthorizedUser();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->call('togglePrivacy')
            ->assertSet('maskPrivacy', true)
            ->call('setSort', 'nm_pasien')
            ->assertSet('sortBy', 'nm_pasien')
            ->assertSet('sortDir', 'asc')
            ->call('setSort', 'nm_pasien')
            ->assertSet('sortDir', 'desc')
            ->set('gender', 'L')
            ->assertSee('Filter Aktif:')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('sortBy', 'no_rkm_medis')
            ->assertSet('sortDir', 'asc');
    }

    public function test_patient_export_pdf_with_search_filter(): void
    {
        $user = $this->createAuthorizedUser();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('search', 'ZZZZZZ_NO_MATCH_PDF_TEST')
            ->call('exportPdf')
            ->assertFileDownloaded();
    }
}
