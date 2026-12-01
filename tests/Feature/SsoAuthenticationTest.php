<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\OAuthRsService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SsoAuthenticationTest extends TestCase
{
    private const SSO_BASE_URL = 'https://sso.test.local';
    private const CLIENT_ID = 'dashboard-simrs-client-id';
    private const CLIENT_SECRET = 'super-secret-client-value';
    private const REDIRECT_URI = 'http://localhost/auth/sso/callback';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget(OAuthRsService::JWKS_CACHE_KEY);

        config([
            'services.oauth_rs.enabled' => true,
            'services.oauth_rs.url' => self::SSO_BASE_URL,
            'services.oauth_rs.client_id' => self::CLIENT_ID,
            'services.oauth_rs.client_secret' => self::CLIENT_SECRET,
            'services.oauth_rs.redirect_uri' => self::REDIRECT_URI,
            'services.oauth_rs.scopes' => 'openid profile email role',
            'services.oauth_rs.auto_provision' => true,
            'services.oauth_rs.default_role' => 'Staf Rumah Sakit',
            'services.oauth_rs.verify_ssl' => false,
        ]);
    }

    /**
     * Membuat pasangan kunci RSA sementara (private key + JWK publik) untuk pengujian RS256 nyata.
     *
     * @return array{private_key: \OpenSSLAsymmetricKey, jwk: array<string, mixed>, kid: string}
     */
    private function generateRsaKeyPair(): array
    {
        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $privateKey = @openssl_pkey_new($config);
        $tempConf = null;

        // Pada Windows (Herd/XAMPP), openssl_pkey_new memerlukan berkas konfigurasi openssl.cnf eksplisit
        if ($privateKey === false) {
            $tempConf = tempnam(sys_get_temp_dir(), 'openssl_test_');
            file_put_contents($tempConf, "[req]\ndistinguished_name = req_dn\n[req_dn]\n");
            $config['config'] = $tempConf;
            $privateKey = openssl_pkey_new($config);
        }

        if ($tempConf && file_exists($tempConf)) {
            @unlink($tempConf);
        }

        $this->assertNotFalse($privateKey, 'Gagal membuat RSA keypair untuk pengujian.');
        $details = openssl_pkey_get_details($privateKey);
        $kid = 'test-kid-' . Str::random(8);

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

    /**
     * Menandatangani payload claims menjadi JWT RS256 sesuai format JwsSigner pada oauth-rs.
     *
     * @param  array<string, mixed>  $claims
     */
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
     * Memastikan tombol login SSO tampil pada halaman /login.
     */
    public function test_login_page_displays_sso_button(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk dengan SSO', false);
        $response->assertSee(route('sso.redirect'), false);
    }

    /**
     * Memastikan /auth/sso/redirect mengarahkan ke oauth-rs dengan parameter state & PKCE S256.
     */
    public function test_sso_redirect_builds_valid_pkce_authorization_url(): void
    {
        $response = $this->get(route('sso.redirect'));
        $response->assertStatus(302);

        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith(self::SSO_BASE_URL . '/oauth/authorize?', $location);
        $this->assertStringContainsString('client_id=' . self::CLIENT_ID, $location);
        $this->assertStringContainsString('response_type=code', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertStringContainsString('code_challenge=', $location);
        $this->assertNotEmpty(session('sso_state'));
        $this->assertNotEmpty(session('sso_code_verifier'));
    }

    /**
     * Memastikan /auth/sso/redirect menangani konfigurasi yang belum lengkap secara aman.
     */
    public function test_sso_redirect_fails_gracefully_when_unconfigured(): void
    {
        config(['services.oauth_rs.client_id' => '']);

        $response = $this->get(route('sso.redirect'));
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('sso_error');
    }

    /**
     * Memastikan callback menolak state yang tidak cocok (proteksi CSRF).
     */
    public function test_sso_callback_rejects_invalid_state(): void
    {
        $response = $this->withSession([
            'sso_state' => 'expected-state-value',
            'sso_code_verifier' => 'verifier-123',
        ])->get(route('sso.callback', [
            'state' => 'tampered-state',
            'code' => 'auth-code-xyz',
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('sso_error');
        $this->assertGuest();
    }

    /**
     * Memastikan alur callback penuh dengan JWT UserInfo RS256 (format standar oauth-rs)
     * berhasil memverifikasi tanda tangan JWKS, membuat akun lokal, dan login pengguna.
     */
    public function test_sso_callback_verifies_rs256_userinfo_jwt_and_logs_in_user(): void
    {
        $keyPair = $this->generateRsaKeyPair();
        $ssoSub = 'sso-sub-' . Str::uuid();
        $uniqueUsername = 'sso_test_' . time();
        $uniqueEmail = $uniqueUsername . '@simrs.local';

        $now = time();
        $userInfoJwt = $this->signRs256Jwt([
            'iss' => self::SSO_BASE_URL,
            'sub' => $ssoSub,
            'aud' => self::CLIENT_ID,
            'client_id' => self::CLIENT_ID,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 900,
            'jti' => (string) Str::uuid(),
            'account' => [
                'id' => $ssoSub,
                'employee_id' => 'PEG-998877',
                'username' => $uniqueUsername,
                'name' => 'Dr. Uji SSO OAuth',
                'avatar' => 'https://example.com/avatar.png',
                'is_active' => true,
            ],
            'roles' => [
                ['level' => 1, 'code' => 'USER', 'name' => 'User'],
                ['level' => 2, 'code' => 'DOKTER', 'name' => 'Dokter'],
                ['level' => 3, 'code' => 'DOKTER_UMUM', 'name' => 'Dokter Umum'],
            ],
            'job' => [
                'position' => 'Dokter Umum IGD',
                'staff_position' => 'DOKTER',
            ],
            'data' => [
                'email' => $uniqueEmail,
            ],
        ], $keyPair['private_key'], $keyPair['kid']);

        Http::fake([
            self::SSO_BASE_URL . '/oauth/token' => Http::response([
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'access_token' => 'fake-access-token',
                'refresh_token' => 'fake-refresh-token',
            ], 200),
            self::SSO_BASE_URL . '/oauth/userinfo' => Http::response(
                $userInfoJwt,
                200,
                ['Content-Type' => 'application/jwt']
            ),
            self::SSO_BASE_URL . '/oauth/keys' => Http::response([
                'keys' => [$keyPair['jwk']],
            ], 200),
        ]);

        try {
            $state = 'valid-state-' . Str::random(16);
            $response = $this->withSession([
                'sso_state' => $state,
                'sso_code_verifier' => Str::random(64),
            ])->get(route('sso.callback', [
                'state' => $state,
                'code' => 'valid-auth-code',
            ]));

            $response->assertRedirect(route('home'));
            $this->assertAuthenticated();

            $user = User::where('sso_id', $ssoSub)->first();
            $this->assertNotNull($user);
            $this->assertEquals('PEG-998877', $user->simrs_id);
            $this->assertEquals('Dr. Uji SSO OAuth', $user->name);
            $this->assertEquals($uniqueEmail, $user->email);
            $this->assertTrue($user->roles()->exists());
            $this->assertTrue((bool) session('sso_logged_in'));
        } finally {
            User::where('sso_id', $ssoSub)->delete();
        }
    }

    /**
     * Memastikan callback menolak 403 access_denied dari oauth-rs secara rapi.
     */
    public function test_sso_callback_handles_403_access_denied_from_userinfo(): void
    {
        Http::fake([
            self::SSO_BASE_URL . '/oauth/token' => Http::response([
                'access_token' => 'fake-access-token',
            ], 200),
            self::SSO_BASE_URL . '/oauth/userinfo' => Http::response([
                'error' => 'access_denied',
                'error_description' => 'Akun pengguna belum tertaut ke SIMRS.',
            ], 403),
        ]);

        $state = 'state-403-test';
        $response = $this->withSession([
            'sso_state' => $state,
            'sso_code_verifier' => 'verifier',
        ])->get(route('sso.callback', [
            'state' => $state,
            'code' => 'code-403',
        ]));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('sso_error', 'Akun pengguna belum tertaut ke SIMRS.');
        $this->assertGuest();
    }

    /**
     * Memastikan webhook OIDC Back-Channel Logout 1.0 memverifikasi JWT RS256,
     * menolak token bernonce, dan menghapus sesi DB user saat valid.
     */
    public function test_oidc_backchannel_logout_verifies_jwt_and_invalidates_sessions(): void
    {
        $keyPair = $this->generateRsaKeyPair();
        $ssoSub = 'sso-bcl-' . Str::uuid();
        $username = 'bcl_user_' . time();

        Http::fake([
            self::SSO_BASE_URL . '/oauth/keys' => Http::response([
                'keys' => [$keyPair['jwk']],
            ], 200),
        ]);

        $user = User::create([
            'sso_id' => $ssoSub,
            'username' => $username,
            'name' => 'Pengguna Backchannel',
            'email' => $username . '@simrs.local',
            'password' => 'Secret123!',
            'as' => 'Staf Uji',
            'is_active' => true,
        ]);

        $oldRemember = Str::random(60);
        $user->setRememberToken($oldRemember);
        $user->save();

        $fakeSessionId = 'bcl_sess_' . Str::random(16);
        DB::table(config('session.table', 'sessions'))->insert([
            'id' => $fakeSessionId,
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        try {
            // 1. Token dengan nonce harus ditolak (400)
            $invalidToken = $this->signRs256Jwt([
                'iss' => self::SSO_BASE_URL,
                'sub' => $ssoSub,
                'aud' => self::CLIENT_ID,
                'iat' => time(),
                'nonce' => 'forbidden-nonce',
                'events' => [OAuthRsService::BACKCHANNEL_EVENT => new \stdClass()],
            ], $keyPair['private_key'], $keyPair['kid']);

            $this->post('/api/oidc/backchannel-logout', ['logout_token' => $invalidToken])
                ->assertStatus(400);

            // 2. Token valid harus mengembalikan 200 OK & menghapus sesi user
            $validToken = $this->signRs256Jwt([
                'iss' => self::SSO_BASE_URL,
                'sub' => $ssoSub,
                'aud' => self::CLIENT_ID,
                'iat' => time(),
                'jti' => (string) Str::uuid(),
                'events' => [OAuthRsService::BACKCHANNEL_EVENT => new \stdClass()],
            ], $keyPair['private_key'], $keyPair['kid']);

            $res = $this->post('/api/oidc/backchannel-logout', ['logout_token' => $validToken]);
            $res->assertStatus(200);
            $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));

            $this->assertDatabaseMissing(config('session.table', 'sessions'), ['id' => $fakeSessionId]);
            $user->refresh();
            $this->assertNotEquals($oldRemember, $user->getRememberToken());
        } finally {
            DB::table(config('session.table', 'sessions'))->where('id', $fakeSessionId)->delete();
            User::where('sso_id', $ssoSub)->delete();
        }
    }
}
