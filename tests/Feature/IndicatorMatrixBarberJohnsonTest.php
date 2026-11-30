<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Livewire\Livewire;
use App\Livewire\IndicatorMatrix\Index;
use Spatie\Permission\Models\Permission;

class IndicatorMatrixBarberJohnsonTest extends TestCase
{
    private function createAuthorizedUser(): User
    {
        $user = User::first();
        if (!$user) {
            $user = User::create([
                'username' => 'test_admin_bj',
                'name' => 'Test Admin BJ',
                'password' => bcrypt('password'),
            ]);
        }

        Permission::firstOrCreate(['name' => 'indicator-matrix show', 'guard_name' => 'web']);
        $user->givePermissionTo('indicator-matrix show');

        return $user;
    }

    public function test_indicator_matrix_page_renders_successfully(): void
    {
        $user = $this->createAuthorizedUser();

        $response = $this->actingAs($user)->get('/laporan-indikator');

        $response->assertStatus(200);
        $response->assertSee('Matriks Indikator Tahunan');
        $response->assertSee('Diagram Barber-Johnson');
        $response->assertSee('Tren Waktu Bulanan');
    }

    public function test_barber_johnson_data_payload_is_prepared(): void
    {
        $user = $this->createAuthorizedUser();

        $component = Livewire::actingAs($user)->test(Index::class);

        $viewData = $component->viewData('barberJohnsonData');

        $this->assertIsArray($viewData);
        $this->assertArrayHasKey('polygon', $viewData);
        $this->assertArrayHasKey('borRatios', $viewData);
        $this->assertArrayHasKey('points', $viewData);
        $this->assertArrayHasKey('yearlyPoint', $viewData);
        $this->assertArrayHasKey('axis', $viewData);
        $this->assertArrayHasKey('summary', $viewData);

        // Validasi struktur titik bulanan
        $this->assertCount(12, $viewData['points']);
        $firstMonth = $viewData['points'][0];
        $this->assertArrayHasKey('month', $firstMonth);
        $this->assertArrayHasKey('x', $firstMonth);
        $this->assertArrayHasKey('y', $firstMonth);
        $this->assertArrayHasKey('bor', $firstMonth);
        $this->assertArrayHasKey('bto', $firstMonth);
        $this->assertArrayHasKey('isIdeal', $firstMonth);
        $this->assertArrayHasKey('status', $firstMonth);

        // Validasi titik tahunan
        $yearly = $viewData['yearlyPoint'];
        $this->assertArrayHasKey('x', $yearly);
        $this->assertArrayHasKey('y', $yearly);
        $this->assertArrayHasKey('bor', $yearly);
        $this->assertArrayHasKey('bto', $yearly);
        $this->assertArrayHasKey('status', $yearly);
    }

    public function test_efficiency_polygon_has_valid_mathematical_bounds(): void
    {
        $user = $this->createAuthorizedUser();

        $component = Livewire::actingAs($user)->test(Index::class);
        $polygon = $component->viewData('barberJohnsonData')['polygon'];

        $this->assertIsArray($polygon);
        $this->assertGreaterThanOrEqual(4, count($polygon));

        // Sudut kiri bawah harus berada pada TOI = 1 dan ALOS = 3 (BOR = 75%)
        $this->assertEquals(1.0, $polygon[0]['x']);
        $this->assertEquals(3.0, $polygon[0]['y']);
    }

    public function test_can_toggle_standard_between_depkes_and_barber_johnson(): void
    {
        $user = $this->createAuthorizedUser();

        Livewire::actingAs($user)
            ->test(Index::class)
            ->set('standard', 'barber_johnson')
            ->assertSet('standard', 'barber_johnson')
            ->call('setStandard', 'depkes')
            ->assertSet('standard', 'depkes');
    }

    public function test_export_pdf_returns_download_response(): void
    {
        $user = $this->createAuthorizedUser();

        $response = Livewire::actingAs($user)
            ->test(Index::class)
            ->call('exportPdf');

        $response->assertFileDownloaded();
    }
}
