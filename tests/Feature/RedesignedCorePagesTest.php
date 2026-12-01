<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RedesignedCorePagesTest extends TestCase
{
    private function createAuthorizedUser(): User
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'username' => 'test_admin_ui',
                'name' => 'Test Admin UI',
                'password' => bcrypt('password'),
            ]);
        }

        $permissions = [
            'patient recap',
            'registered-patient show',
            'registered-patient recap',
            'inpatient show',
            'laboratory show',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }
        $user->givePermissionTo($permissions);

        return $user;
    }

    public function test_patient_recap_page_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/pasien/rekap');
        $response->assertStatus(200);
        $response->assertSee('Rekapitulasi &amp; Demografi Pasien', false);
        $response->assertSee('Rincian Kelompok Usia &amp; Gender', false);
    }

    public function test_registered_patient_index_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/pendaftaran');
        $response->assertStatus(200);
        $response->assertSee('Data Pendaftaran &amp; Registrasi Pasien', false);
        $response->assertSee('Filter Lanjutan');
    }

    public function test_registered_patient_recap_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/pendaftaran/rekap');
        $response->assertStatus(200);
        $response->assertSee('Rekapitulasi Kunjungan &amp; Pendaftaran', false);
        $response->assertSee('Pasien Hari Ini');
        $response->assertSee('Rentang Kustom');
    }

    public function test_inpatient_index_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/ranap');
        $response->assertStatus(200);
        $response->assertSee('Data Pasien Rawat Inap');
        $response->assertSee('Cetak PDF Data');
        $response->assertSee('Filter Lanjutan');
    }

    public function test_laboratory_index_renders_redesigned_ui(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/laboratorium');
        $response->assertStatus(200);
        $response->assertSee('Data Pemeriksaan Laboratorium');
        $response->assertSee('Kategori Lab');
    }
}
