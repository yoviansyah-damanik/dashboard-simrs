<?php

namespace App\Services\Auth;

use App\Models\SsoRole;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Role;

class OAuthRsService
{
    public const JWKS_CACHE_KEY = 'oauth_rs_jwks_keys';
    public const BACKCHANNEL_EVENT = 'http://schemas.openid.net/event/backchannel-logout';

    /**
     * Memeriksa apakah fitur SSO diaktifkan di konfigurasi.
     */
    public function isEnabled(): bool
    {
        return (bool) config('services.oauth_rs.enabled', true);
    }

    /**
     * Memeriksa apakah kredensial dasar OAuth-RS sudah lengkap.
     */
    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && filled($this->baseUrl())
            && filled($this->clientId())
            && filled($this->clientSecret());
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('services.oauth_rs.url', ''), '/');
    }

    public function clientId(): string
    {
        return (string) config('services.oauth_rs.client_id', '');
    }

    public function clientSecret(): string
    {
        return (string) config('services.oauth_rs.client_secret', '');
    }

    public function redirectUri(): string
    {
        $configured = config('services.oauth_rs.redirect_uri');

        return filled($configured) ? (string) $configured : route('sso.callback');
    }

    public function scopes(): string
    {
        return (string) config('services.oauth_rs.scopes', 'openid profile email role');
    }

    /**
     * Membuat URL otorisasi OAuth 2.0 / OIDC beserta PKCE S256 dan state anti-CSRF.
     */
    public function buildAuthorizationUrl(string $state, string $codeVerifier): string
    {
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));

        $query = http_build_query([
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => $this->scopes(),
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return $this->baseUrl() . '/oauth/authorize?' . $query;
    }

    /**
     * Menukar authorization code dengan access_token (dan refresh_token bila ada).
     *
     * @return array<string, mixed>
     */
    public function exchangeCodeForToken(string $code, ?string $codeVerifier = null): array
    {
        $payload = [
            'grant_type' => 'authorization_code',
            'client_id' => $this->clientId(),
            'client_secret' => $this->clientSecret(),
            'redirect_uri' => $this->redirectUri(),
            'code' => $code,
        ];

        if (filled($codeVerifier)) {
            $payload['code_verifier'] = $codeVerifier;
        }

        $response = $this->httpClient()
            ->asForm()
            ->post($this->baseUrl() . '/oauth/token', $payload);

        if (!$response->successful()) {
            $errorDesc = $response->json('error_description')
                ?? $response->json('message')
                ?? 'Gagal menukar kode otorisasi dengan token SSO.';

            throw new RuntimeException((string) $errorDesc, $response->status());
        }

        $data = $response->json();
        if (!is_array($data) || empty($data['access_token'])) {
            throw new RuntimeException('Respons token dari server SSO tidak valid.');
        }

        return $data;
    }

    /**
     * Mengambil profil pengguna dari endpoint /oauth/userinfo milik oauth-rs.
     * Mendukung respons JWT bertanda tangan RS256 (standar oauth-rs) maupun JSON biasa.
     *
     * @return array<string, mixed>
     */
    public function fetchUserInfo(string $accessToken): array
    {
        $response = $this->httpClient()
            ->withToken($accessToken)
            ->accept('*/*')
            ->get($this->baseUrl() . '/oauth/userinfo');

        if ($response->status() === 403) {
            $desc = $response->json('error_description')
                ?? 'Akses SSO ditolak: akun nonaktif, belum tertaut pegawai SIMRS, atau tidak diizinkan mengakses aplikasi ini.';
            throw new RuntimeException((string) $desc, 403);
        }

        if ($response->status() === 503) {
            $desc = $response->json('error_description')
                ?? 'Data kepegawaian SIMRS di server SSO sementara tidak tersedia. Silakan coba lagi beberapa saat.';
            throw new RuntimeException((string) $desc, 503);
        }

        if (!$response->successful()) {
            throw new RuntimeException('Gagal mengambil data profil pengguna dari server SSO.', $response->status());
        }

        $contentType = strtolower((string) $response->header('Content-Type', ''));
        $rawBody = trim($response->body());

        // Standar oauth-rs mengembalikan JWT RS256 (Content-Type: application/jwt)
        if (str_contains($contentType, 'application/jwt') || substr_count($rawBody, '.') === 2) {
            return $this->verifyAndDecodeJwt($rawBody, true);
        }

        $json = $response->json();
        if (!is_array($json)) {
            throw new RuntimeException('Format data profil pengguna dari server SSO tidak dikenali.');
        }

        return $json;
    }

    /**
     * Memverifikasi tanda tangan RS256 dan klaim standar JWT menggunakan JWKS dari oauth-rs.
     *
     * @return array<string, mixed>
     */
    public function verifyAndDecodeJwt(string $jwt, bool $verifyAudience = true, int $leewaySeconds = 60): array
    {
        $parts = explode('.', trim($jwt));
        if (count($parts) !== 3) {
            throw new RuntimeException('Format JWT dari SSO tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $header = json_decode($this->base64UrlDecode($encodedHeader), true);
        $claims = json_decode($this->base64UrlDecode($encodedPayload), true);
        $signature = $this->base64UrlDecode($encodedSignature);

        if (!is_array($header) || !is_array($claims)) {
            throw new RuntimeException('Header atau payload JWT SSO tidak dapat didekode.');
        }

        if (($header['alg'] ?? null) !== 'RS256') {
            throw new RuntimeException('Algoritma tanda tangan JWT SSO tidak didukung.');
        }

        $kid = isset($header['kid']) ? (string) $header['kid'] : null;
        $jwk = $this->findJwk($kid, false) ?? $this->findJwk($kid, true);

        if (!$jwk) {
            throw new RuntimeException('Kunci publik JWKS SSO tidak ditemukan untuk memverifikasi token.');
        }

        $pem = $this->rsaJwkToPem($jwk);
        $signingInput = $encodedHeader . '.' . $encodedPayload;

        $verified = openssl_verify($signingInput, $signature, $pem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('Tanda tangan digital JWT dari server SSO tidak valid.');
        }

        // Validasi klaim iss, aud, exp, dan nbf
        $expectedIssuer = $this->baseUrl();
        $actualIssuer = isset($claims['iss']) ? rtrim((string) $claims['iss'], '/') : null;
        if ($expectedIssuer !== '' && $actualIssuer !== $expectedIssuer) {
            throw new RuntimeException('Issuer (iss) token SSO tidak sesuai.');
        }

        if ($verifyAudience && $this->clientId() !== '') {
            $aud = $claims['aud'] ?? null;
            $audMatches = is_array($aud)
                ? in_array($this->clientId(), array_map('strval', $aud), true)
                : ((string) $aud === $this->clientId());

            if (!$audMatches) {
                throw new RuntimeException('Audience (aud) token SSO tidak sesuai dengan Client ID aplikasi.');
            }
        }

        $now = time();
        if (isset($claims['exp']) && ($now - $leewaySeconds) > (int) $claims['exp']) {
            throw new RuntimeException('Token SSO sudah kedaluwarsa.');
        }

        if (isset($claims['nbf']) && ($now + $leewaySeconds) < (int) $claims['nbf']) {
            throw new RuntimeException('Token SSO belum berlaku.');
        }

        return $claims;
    }

    /**
     * Memvalidasi JWT logout_token sesuai spesifikasi OIDC Back-Channel Logout 1.0
     * dan memutus seluruh sesi lokal pengguna terkait.
     */
    public function handleBackchannelLogout(string $logoutToken): ?User
    {
        $claims = $this->verifyAndDecodeJwt($logoutToken, true);

        // Spesifikasi OIDC Back-Channel Logout: wajib memiliki events backchannel-logout & dilarang ada nonce
        $events = is_array($claims['events'] ?? null) ? $claims['events'] : [];
        if (!array_key_exists(self::BACKCHANNEL_EVENT, $events) || array_key_exists('nonce', $claims)) {
            throw new RuntimeException('Klaim events atau nonce pada logout_token tidak sesuai standar OIDC.');
        }

        $sub = isset($claims['sub']) ? trim((string) $claims['sub']) : '';
        if ($sub === '') {
            throw new RuntimeException('Klaim sub pada logout_token kosong.');
        }

        $user = User::where('sso_id', $sub)->first();
        if (!$user) {
            return null;
        }

        // Hapus seluruh sesi aktif pengguna pada tabel sessions (SESSION_DRIVER=database)
        try {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        } catch (\Throwable $e) {
            Log::warning('Gagal menghapus baris sessions saat backchannel logout SSO.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Putar remember_token agar sesi remember-me juga langsung tidak berlaku
        $user->setRememberToken(Str::random(60));
        $user->save();

        return $user;
    }

    /**
     * Mencabut token SSO (RFC 7009) secara best-effort saat pengguna logout dari dashboard.
     */
    public function revokeToken(?string $token, string $tokenTypeHint = 'access_token'): void
    {
        if (!filled($token) || !$this->isConfigured()) {
            return;
        }

        try {
            $this->httpClient(3)
                ->asForm()
                ->post($this->baseUrl() . '/oauth/token/revoke', [
                    'token' => $token,
                    'token_type_hint' => $tokenTypeHint,
                    'client_id' => $this->clientId(),
                    'client_secret' => $this->clientSecret(),
                ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencabut token OAuth-RS saat logout (best-effort).', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Menemukan atau membuat akun pengguna lokal berdasarkan klaim UserInfo dari oauth-rs.
     *
     * @param  array<string, mixed>  $claims
     */
    public function resolveLocalUser(array $claims): User
    {
        $sub = trim((string) ($claims['sub'] ?? ($claims['account']['id'] ?? '')));
        $account = is_array($claims['account'] ?? null) ? $claims['account'] : [];
        $data = is_array($claims['data'] ?? null) ? $claims['data'] : [];
        $job = is_array($claims['job'] ?? null) ? $claims['job'] : [];
        $roles = is_array($claims['roles'] ?? null) ? $claims['roles'] : [];

        if ($sub === '') {
            throw new RuntimeException('Identitas pengguna (sub) dari server SSO tidak tersedia.');
        }

        $simrsId = $account['employee_id'] ?? $claims['simrs_id'] ?? $claims['user_id'] ?? null;
        $simrsId = filled($simrsId) ? trim((string) $simrsId) : null;

        $username = trim((string) ($account['username'] ?? $claims['preferred_username'] ?? ''));
        $name = trim((string) ($account['name'] ?? $claims['name'] ?? $username ?: 'Pengguna SSO'));
        $email = trim((string) ($data['email'] ?? $claims['email'] ?? ''));
        $position = trim((string) (
            $job['position']
            ?? $job['staff_position']
            ?? $data['jabatan']
            ?? $data['jabatan_petugas']
            ?? ''
        ));

        // 1. Cari user berdasarkan sso_id -> email -> username
        $user = User::where('sso_id', $sub)->first();

        if (!$user && $email !== '') {
            $user = User::where('email', $email)->first();
        }

        if (!$user && $username !== '') {
            $user = User::where('username', $username)->first();
        }

        if ($user) {
            if (!$user->is_active) {
                throw new RuntimeException('Akun Anda di Dashboard SIMRS berstatus nonaktif. Hubungi administrator.', 403);
            }

            $dirty = false;
            if (empty($user->sso_id)) {
                $user->sso_id = $sub;
                $dirty = true;
            }
            if ($simrsId && $user->simrs_id !== $simrsId) {
                $user->simrs_id = $simrsId;
                $dirty = true;
            }
            if ($name !== '' && $user->name !== $name) {
                $user->name = $name;
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }

            // Sinkronkan relasi role 3 level SSO & pemetaan Spatie RBAC terbaru
            $this->syncUserThreeLevelRoles($user, $roles, false);

            return $user;
        }

        // 2. Jika belum ada di lokal, periksa kebijakan auto-provisioning
        if (!config('services.oauth_rs.auto_provision', true)) {
            throw new RuntimeException('Akun SSO Anda belum terdaftar pada Dashboard SIMRS. Hubungi administrator IT.', 403);
        }

        $safeUsername = $this->generateUniqueUsername($username !== '' ? $username : ($simrsId ?? 'sso_' . Str::lower(Str::random(6))));
        $safeEmail = $email !== '' && !User::where('email', $email)->exists()
            ? $email
            : $safeUsername . '@sso.local';

        $user = User::create([
            'sso_id' => $sub,
            'simrs_id' => $simrsId,
            'username' => $safeUsername,
            'name' => $name,
            'email' => $safeEmail,
            'password' => Hash::make(Str::random(32)),
            'as' => $position !== '' ? Str::limit($position, 60, '') : 'Pegawai RS (SSO)',
            'is_active' => true,
        ]);

        // Sinkronkan relasi role 3 level SSO & tetapkan peran Spatie awal
        $this->syncUserThreeLevelRoles($user, $roles, true);

        return $user;
    }

    /**
     * Mencocokkan klaim roles[] (Level 1-3) dari /oauth/userinfo ke tabel sso_roles berdasarkan (level, code),
     * menyinkronkannya ke pivot sso_role_user, lalu menerapkan pemetaan Spatie Role bila dikonfigurasi.
     *
     * @param  array<int, mixed>  $ssoRoles
     */
    public function syncUserThreeLevelRoles(User $user, array $ssoRoles, bool $assignFallbackSpatieRole = false): void
    {
        $matchedRoles = collect();

        foreach ($ssoRoles as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $level = (int) ($entry['level'] ?? 0);
            $code = strtoupper(trim((string) ($entry['code'] ?? '')));
            $name = trim((string) ($entry['name'] ?? ''));

            if (!in_array($level, [1, 2, 3], true) || $code === '' || $code === 'SUPERADMIN') {
                continue;
            }

            // Cocokkan terhadap katalog lokal; buat otomatis bila katalog belum pernah di-sync
            $role = SsoRole::where('level', $level)
                ->where('code', $code)
                ->first();

            if (!$role) {
                $role = SsoRole::create([
                    'level' => $level,
                    'code' => $code,
                    'name' => $name !== '' ? $name : $code,
                    'is_override' => false,
                    'is_active' => true,
                ]);
            } elseif (!$role->is_active) {
                continue;
            }

            $matchedRoles->push($role);
        }

        // Sinkronkan relasi 3-level SSO ke tabel pivot sso_role_user
        $user->ssoRoles()->sync($matchedRoles->pluck('id')->unique()->values()->all());

        // Prioritas pemetaan Spatie Role: cek mapping eksplisit admin dari Level 3 -> Level 2 -> Level 1
        $mappedRole = $matchedRoles
            ->sortByDesc('level')
            ->first(fn(SsoRole $r) => !empty($r->spatie_role_id));

        if ($mappedRole && $mappedRole->spatieRole) {
            $user->syncRoles([$mappedRole->spatieRole->name]);
            return;
        }

        // Fallback untuk pengguna baru atau pengguna yang belum memiliki peran Spatie sama sekali
        if ($assignFallbackSpatieRole || !$user->roles()->exists()) {
            $assignedRole = $this->resolveSpatieRole($ssoRoles);
            if ($assignedRole) {
                $user->syncRoles([$assignedRole]);
            }
        }
    }

    /**
     * Memetakan hierarki peran SSO (Level 3 -> 2 -> 1) ke peran Spatie lokal di Dashboard SIMRS.
     *
     * @param  array<int, mixed>  $ssoRoles
     */
    protected function resolveSpatieRole(array $ssoRoles): ?string
    {
        $existingRoles = Role::pluck('name')->all();
        if (empty($existingRoles)) {
            return null;
        }

        $normalizedMap = [];
        foreach ($existingRoles as $roleName) {
            $normalizedMap[mb_strtolower($roleName)] = $roleName;
        }

        // Urutkan dari level paling spesifik (3 -> 2 -> 1)
        $candidates = [];
        foreach ($ssoRoles as $entry) {
            if (is_array($entry) && !empty($entry['name'])) {
                $candidates[] = [
                    'level' => (int) ($entry['level'] ?? 0),
                    'name' => trim((string) $entry['name']),
                ];
            } elseif (is_string($entry) && trim($entry) !== '') {
                $candidates[] = ['level' => 1, 'name' => trim($entry)];
            }
        }

        usort($candidates, fn($a, $b) => $b['level'] <=> $a['level']);

        foreach ($candidates as $candidate) {
            $key = mb_strtolower($candidate['name']);
            if (isset($normalizedMap[$key])) {
                return $normalizedMap[$key];
            }
            if ($key === 'administrator' && isset($normalizedMap['it'])) {
                return $normalizedMap['it'];
            }
        }

        $defaultRole = trim((string) config('services.oauth_rs.default_role', 'Staf Rumah Sakit'));
        if ($defaultRole !== '' && isset($normalizedMap[mb_strtolower($defaultRole)])) {
            return $normalizedMap[mb_strtolower($defaultRole)];
        }

        return $existingRoles[0] ?? null;
    }

    protected function generateUniqueUsername(string $base): string
    {
        $clean = preg_replace('/[^a-zA-Z0-9._-]/', '', $base) ?: 'sso_user';
        $clean = Str::limit($clean, 24, '');
        $candidate = $clean;
        $counter = 1;

        while (User::where('username', $candidate)->exists()) {
            $candidate = Str::limit($clean, 20, '') . '_' . $counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * Mengambil JWK yang cocok berdasarkan `kid` dari endpoint JWKS oauth-rs (dengan cache 1 jam).
     *
     * @return array<string, mixed>|null
     */
    protected function findJwk(?string $kid, bool $forceRefresh = false): ?array
    {
        if ($forceRefresh) {
            Cache::forget(self::JWKS_CACHE_KEY);
        }

        $jwks = Cache::remember(self::JWKS_CACHE_KEY, 3600, function () {
            $res = $this->httpClient()->get($this->baseUrl() . '/oauth/keys');
            if (!$res->successful()) {
                return ['keys' => []];
            }

            return $res->json() ?? ['keys' => []];
        });

        $keys = is_array($jwks['keys'] ?? null) ? $jwks['keys'] : [];
        if (empty($keys)) {
            return null;
        }

        if ($kid !== null && $kid !== '') {
            foreach ($keys as $key) {
                if (($key['kid'] ?? null) === $kid && ($key['kty'] ?? null) === 'RSA') {
                    return $key;
                }
            }

            return null;
        }

        foreach ($keys as $key) {
            if (($key['kty'] ?? null) === 'RSA') {
                return $key;
            }
        }

        return null;
    }

    /**
     * Mengonversi RSA JWK (n, e) menjadi format PEM SubjectPublicKeyInfo (PKCS#8 / X.509)
     * secara murni menggunakan PHP tanpa dependensi library eksternal.
     *
     * @param  array<string, mixed>  $jwk
     */
    public function rsaJwkToPem(array $jwk): string
    {
        if (empty($jwk['n']) || empty($jwk['e'])) {
            throw new RuntimeException('Struktur RSA JWK tidak memiliki modulus (n) atau eksponen (e).');
        }

        $modulus = $this->base64UrlDecode((string) $jwk['n']);
        $exponent = $this->base64UrlDecode((string) $jwk['e']);

        $modulusInt = $this->asn1Integer($modulus);
        $exponentInt = $this->asn1Integer($exponent);
        $rsaPublicKey = $this->asn1Sequence($modulusInt . $exponentInt);

        // OID rsaEncryption (1.2.840.113549.1.1.1) + NULL parameter
        $algorithmIdentifier = hex2bin('300d06092a864886f70d0101010500');
        $bitString = "\x03" . $this->asn1Length(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;

        $subjectPublicKeyInfo = $this->asn1Sequence($algorithmIdentifier . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($subjectPublicKeyInfo), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    protected function asn1Integer(string $bytes): string
    {
        if (ord($bytes[0]) > 0x7F) {
            $bytes = "\x00" . $bytes;
        }

        return "\x02" . $this->asn1Length(strlen($bytes)) . $bytes;
    }

    protected function asn1Sequence(string $content): string
    {
        return "\x30" . $this->asn1Length(strlen($content)) . $content;
    }

    protected function asn1Length(int $length): string
    {
        if ($length <= 0x7F) {
            return chr($length);
        }

        $temp = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($temp)) . $temp;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Data base64url pada token SSO tidak valid.');
        }

        return $decoded;
    }

    protected function httpClient(int $timeout = 10): PendingRequest
    {
        return Http::timeout($timeout)
            ->withOptions(['verify' => (bool) config('services.oauth_rs.verify_ssl', true)]);
    }
}
