<?php

namespace Tests\Feature;

use App\Livewire\RoleAndPermissions\Index as RoleIndex;
use App\Models\SsoRole;
use App\Models\User;
use App\Services\Auth\OAuthRsService;
use App\Services\Auth\SsoRoleCatalogSyncService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SsoRoleCatalogSyncTest extends TestCase
{
    private const SSO_BASE_URL = 'https://sso.test.local';
    private const CLIENT_ID = 'dashboard-simrs-client-id';
    private const CLIENT_SECRET = 'super-secret-client-value';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(OAuthRsService::JWKS_CACHE_KEY);

        config([
            'services.oauth_rs.enabled' => true,
            'services.oauth_rs.url' => self::SSO_BASE_URL,
            'services.oauth_rs.client_id' => self::CLIENT_ID,
            'services.oauth_rs.client_secret' => self::CLIENT_SECRET,
            'services.oauth_rs.verify_ssl' => false,
        ]);
    }

    private function generateRsaKeyPair(): array
    {
        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $privateKey = @openssl_pkey_new($config);
        if ($privateKey === false) {
            // Fallback Windows saat openssl.cnf tidak otomatis terdeteksi
            $tmpCnf = tempnam(sys_get_temp_dir(), 'ossl_');
            file_put_contents($tmpCnf, "[req]\ndistinguished_name = req_dn\n[req_dn]\n");
            $config['config'] = $tmpCnf;
            $privateKey = openssl_pkey_new($config);
            @unlink($tmpCnf);
        }

        $this->assertNotFalse($privateKey, 'Gagal membuat RSA keypair untuk pengujian.');
        $details = openssl_pkey_get_details($privateKey);
        $kid = 'catalog-kid-' . Str::random(8);
        $b64 = fn(string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');

        return [
            'private_key' => $privateKey,
            'kid' => $kid,
            'jwk' => [
                'kty' => 'RSA',
                'alg' => 'RS256',
                'use' => 'sig',
                'kid' => $kid,
                'n' => $b64($details['rsa']['n']),
                'e' => $b64($details['rsa']['e']),
            ],
        ];
    }

    private function signRs256Jwt(array $claims, \OpenSSLAsymmetricKey $privateKey, string $kid): string
    {
        $b64 = fn(string $bin) => rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
        $header = ['typ' => 'JWT', 'alg' => 'RS256', 'kid' => $kid];

        $signingInput = $b64(json_encode($header, JSON_UNESCAPED_SLASHES))
            . '.' . $b64(json_encode($claims, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $signature = '';
        openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        return $signingInput . '.' . $b64($signature);
    }

    /**
     * Memastikan sinkronisasi katalog 3 level dari /oauth/roles (JWT RS256)
     * meng-upsert Lv 1-3 + client_overrides, mengecualikan SUPERADMIN, dan soft-deactivate role lama.
     */
    public function test_role_catalog_sync_upserts_three_levels_and_soft_deactivates_removed_roles(): void
    {
        $keyPair = $this->generateRsaKeyPair();
        $prefix = 'TEST_' . time() . '_';

        $staleRole = SsoRole::create([
            'level' => 3,
            'code' => $prefix . 'STALE',
            'name' => 'Jabatan Lama',
            'is_active' => true,
        ]);

        $now = time();
        $catalogJwt = $this->signRs256Jwt([
            'iss' => self::SSO_BASE_URL,
            'aud' => self::CLIENT_ID,
            'client_id' => self::CLIENT_ID,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 900,
            'jti' => (string) Str::uuid(),
            'levels' => [
                'level_1' => [
                    ['level' => 1, 'code' => $prefix . 'USER', 'name' => 'User Uji'],
                    ['level' => 1, 'code' => 'SUPERADMIN', 'name' => 'Superadmin'],
                ],
                'level_2' => [
                    ['level' => 2, 'code' => $prefix . 'MEDIS', 'name' => 'Tenaga Medis', 'level_1_code' => $prefix . 'USER'],
                ],
                'level_3' => [
                    [
                        'level' => 3,
                        'code' => $prefix . 'DOKTER_IGD',
                        'name' => 'Dokter IGD',
                        'level_1_code' => $prefix . 'USER',
                        'level_2_code' => $prefix . 'MEDIS',
                    ],
                ],
            ],
            'client_overrides' => [
                ['level' => 3, 'code' => $prefix . 'OVERRIDE_KOORD', 'name' => 'Koordinator Override'],
            ],
        ], $keyPair['private_key'], $keyPair['kid']);

        Http::fake([
            self::SSO_BASE_URL . '/oauth/token' => Http::response([
                'token_type' => 'Bearer',
                'access_token' => 'm2m-token-123',
            ], 200),
            self::SSO_BASE_URL . '/oauth/roles*' => Http::response(
                $catalogJwt,
                200,
                ['Content-Type' => 'application/jwt']
            ),
            self::SSO_BASE_URL . '/oauth/keys' => Http::response([
                'keys' => [$keyPair['jwk']],
            ], 200),
        ]);

        try {
            $result = app(SsoRoleCatalogSyncService::class)->sync();

            $this->assertEquals(4, $result['synced']);
            $this->assertEquals(1, $result['levels'][1]);
            $this->assertEquals(1, $result['levels'][2]);
            $this->assertEquals(2, $result['levels'][3]);

            // SUPERADMIN wajib dikecualikan
            $this->assertDatabaseMissing('sso_roles', ['code' => 'SUPERADMIN']);

            // Role Lv 3 beserta induk hierarkinya tersimpan
            $lv3 = SsoRole::where('level', 3)->where('code', $prefix . 'DOKTER_IGD')->first();
            $this->assertNotNull($lv3);
            $this->assertEquals($prefix . 'USER', $lv3->parent_level_1_code);
            $this->assertEquals($prefix . 'MEDIS', $lv3->parent_level_2_code);

            // Override tersimpan dengan is_override = true
            $override = SsoRole::where('level', 3)->where('code', $prefix . 'OVERRIDE_KOORD')->first();
            $this->assertNotNull($override);
            $this->assertTrue($override->is_override);

            // Role lama otomatis soft-deactivate
            $staleRole->refresh();
            $this->assertFalse($staleRole->is_active);
        } finally {
            SsoRole::where('code', 'like', $prefix . '%')->delete();
        }
    }

    /**
     * Memastikan pemetaan role 3 level SSO ke Spatie Role menggunakan prioritas Level 3 -> Level 2 -> Level 1
     * serta menyinkronkan pivot sso_role_user.
     */
    public function test_three_level_role_mapping_prioritizes_level_3_over_level_1_on_login(): void
    {
        $roles = Role::orderBy('name')->take(2)->get();
        $this->assertGreaterThanOrEqual(1, $roles->count(), 'Harus ada minimal 1 Spatie Role di database.');

        $roleA = $roles[0];
        $roleB = $roles[1] ?? $roles[0];
        $prefix = 'MAP_' . time() . '_';

        $lv1 = SsoRole::create([
            'level' => 1,
            'code' => $prefix . 'USER',
            'name' => 'User',
            'spatie_role_id' => $roleA->id,
            'is_active' => true,
        ]);
        $lv3 = SsoRole::create([
            'level' => 3,
            'code' => $prefix . 'KOORD',
            'name' => 'Koordinator SIMRS',
            'parent_level_1_code' => $prefix . 'USER',
            'spatie_role_id' => $roleB->id,
            'is_active' => true,
        ]);

        $username = 'map_user_' . time();
        $user = User::create([
            'sso_id' => 'sso-' . Str::uuid(),
            'username' => $username,
            'name' => 'Pengguna Mapping 3 Level',
            'email' => $username . '@simrs.local',
            'password' => 'Secret123!',
            'as' => 'Koordinator SIMRS',
            'is_active' => true,
        ]);

        try {
            app(OAuthRsService::class)->syncUserThreeLevelRoles($user, [
                ['level' => 1, 'code' => $prefix . 'USER', 'name' => 'User'],
                ['level' => 3, 'code' => $prefix . 'KOORD', 'name' => 'Koordinator SIMRS'],
            ], true);

            $user->refresh();
            $this->assertTrue($user->hasSsoRole(1, $prefix . 'USER'));
            $this->assertTrue($user->hasSsoRole(3, $prefix . 'KOORD'));
            $this->assertTrue($user->hasRole($roleB->name));
        } finally {
            $user->delete();
            SsoRole::whereIn('id', [$lv1->id, $lv3->id])->delete();
        }
    }

    /**
     * Memastikan UI tab Katalog Role 3 Level (SSO) dan aksi pemetaan di /hak-akses berjalan lancar.
     */
    public function test_role_and_permissions_index_supports_sso_catalog_tab_and_mapping(): void
    {
        $admin = User::whereHas('roles.permissions', fn($q) => $q->where('name', 'role_and_permissions'))->first()
            ?? User::first();
        $this->assertNotNull($admin);
        $this->actingAs($admin);

        $spatieRole = Role::first();
        $this->assertNotNull($spatieRole);

        $ssoRole = SsoRole::create([
            'level' => 2,
            'code' => 'UI_TEST_' . time(),
            'name' => 'Profesi Uji UI',
            'is_active' => true,
        ]);

        try {
            Livewire::test(RoleIndex::class)
                ->assertSee('Sync Master Role SSO')
                ->assertSee('Katalog Role 3 Level (SSO)')
                ->call('setTab', 'sso')
                ->assertSet('tab', 'sso')
                ->assertSee('Profesi Uji UI')
                ->call('mapSsoRoleToSpatie', $ssoRole->id, (string) $spatieRole->id);

            $ssoRole->refresh();
            $this->assertEquals($spatieRole->id, $ssoRole->spatie_role_id);
        } finally {
            $ssoRole->delete();
        }
    }
}
