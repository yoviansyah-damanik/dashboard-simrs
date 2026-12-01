<?php

namespace App\Services\Auth;

use App\Models\SsoRole;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SsoRoleCatalogSyncService
{
    public function __construct(
        protected OAuthRsService $sso
    ) {}

    /**
     * Mengambil katalog master role 3 level dari GET /oauth/roles (JWT RS256)
     * menggunakan token M2M (client_credentials), lalu menyinkronkannya ke tabel sso_roles.
     *
     * @param  int|null  $onlyLevel  Opsional filter level (1, 2, atau 3)
     * @return array{synced: int, deactivated: int, levels: array{1: int, 2: int, 3: int}}
     */
    public function sync(?int $onlyLevel = null): array
    {
        if (!$this->sso->isConfigured()) {
            throw new RuntimeException('Konfigurasi SSO (OAuth-RS) belum lengkap. Pastikan OAUTH_RS_URL, CLIENT_ID, dan CLIENT_SECRET sudah diisi.');
        }

        if ($onlyLevel !== null && !in_array($onlyLevel, [1, 2, 3], true)) {
            throw new RuntimeException('Parameter level role harus bernilai 1, 2, atau 3.');
        }

        // 1. Ambil access token M2M via OAuth 2.0 Client Credentials Grant
        $accessToken = $this->requestClientCredentialsToken();

        // 2. Panggil endpoint katalog role (respons berupa JWT RS256)
        $query = $onlyLevel !== null ? ['level' => $onlyLevel] : [];
        $response = Http::timeout(15)
            ->withOptions(['verify' => (bool) config('services.oauth_rs.verify_ssl', true)])
            ->withToken($accessToken)
            ->accept('application/jwt')
            ->get($this->sso->baseUrl() . '/oauth/roles', $query);

        if ($response->status() === 401) {
            throw new RuntimeException('Token M2M ditolak oleh server SSO (401 Unauthorized).', 401);
        }

        if ($response->status() === 403) {
            $desc = $response->json('error_description') ?? 'Aplikasi client tidak aktif atau belum disetujui di portal OAuth-RS.';
            throw new RuntimeException((string) $desc, 403);
        }

        if (!$response->successful()) {
            $desc = $response->json('error_description') ?? 'Gagal mengambil katalog role 3 level dari server SSO.';
            throw new RuntimeException((string) $desc, $response->status());
        }

        // 3. Verifikasi signature RS256 & klaim iss/aud menggunakan JWKS dari OAuthRsService
        $payload = $this->sso->verifyAndDecodeJwt(trim($response->body()), true);

        // 4. Upsert seluruh item levels (level_1, level_2, level_3) dan client_overrides
        $activeKeys = [];
        $levelCounts = [1 => 0, 2 => 0, 3 => 0];
        $levels = is_array($payload['levels'] ?? null) ? $payload['levels'] : [];

        foreach (['level_1' => 1, 'level_2' => 2, 'level_3' => 3] as $groupKey => $defaultLevel) {
            foreach ((array) ($levels[$groupKey] ?? []) as $item) {
                $item = (array) $item;
                $level = (int) ($item['level'] ?? $defaultLevel);
                $code = strtoupper(trim((string) ($item['code'] ?? '')));
                $name = trim((string) ($item['name'] ?? ''));

                // Role superadmin selalu dikecualikan dari aplikasi client
                if ($code === '' || $code === 'SUPERADMIN' || !in_array($level, [1, 2, 3], true)) {
                    continue;
                }

                $key = "{$level}:{$code}";
                if (!in_array($key, $activeKeys, true)) {
                    $activeKeys[] = $key;
                    $levelCounts[$level]++;
                }

                SsoRole::updateOrCreate(
                    ['level' => $level, 'code' => $code],
                    [
                        'name' => $name !== '' ? $name : $code,
                        'parent_level_1_code' => $this->cleanParentCode($item['level_1_code'] ?? $item['parent_level_1_code'] ?? null),
                        'parent_level_2_code' => $this->cleanParentCode($item['level_2_code'] ?? $item['parent_level_2_code'] ?? null),
                        'is_override' => false,
                        'is_active' => true,
                    ]
                );
            }
        }

        foreach ((array) ($payload['client_overrides'] ?? []) as $override) {
            $override = (array) $override;
            $level = (int) ($override['level'] ?? 0);
            $code = strtoupper(trim((string) ($override['code'] ?? '')));
            $name = trim((string) ($override['name'] ?? ''));

            if ($code === '' || $code === 'SUPERADMIN' || !in_array($level, [1, 2, 3], true)) {
                continue;
            }

            $key = "{$level}:{$code}";
            if (!in_array($key, $activeKeys, true)) {
                $activeKeys[] = $key;
                $levelCounts[$level]++;
            }

            SsoRole::updateOrCreate(
                ['level' => $level, 'code' => $code],
                [
                    'name' => $name !== '' ? $name : $code,
                    'is_override' => true,
                    'is_active' => true,
                ]
            );
        }

        // 5. Soft-deactivate role yang sudah dihapus dari katalog SSO
        $deactivateQuery = SsoRole::where('is_active', true);
        if ($onlyLevel !== null) {
            $deactivateQuery->where('level', $onlyLevel);
        }

        $deactivated = 0;
        $deactivateQuery->get()->each(function (SsoRole $role) use ($activeKeys, &$deactivated) {
            if (!in_array("{$role->level}:{$role->code}", $activeKeys, true)) {
                $role->update(['is_active' => false]);
                $deactivated++;
            }
        });

        return [
            'synced' => count($activeKeys),
            'deactivated' => $deactivated,
            'levels' => $levelCounts,
        ];
    }

    /**
     * Meminta access token M2M menggunakan OAuth 2.0 Client Credentials Grant.
     */
    protected function requestClientCredentialsToken(): string
    {
        $response = Http::timeout(10)
            ->withOptions(['verify' => (bool) config('services.oauth_rs.verify_ssl', true)])
            ->asForm()
            ->post($this->sso->baseUrl() . '/oauth/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $this->sso->clientId(),
                'client_secret' => $this->sso->clientSecret(),
            ]);

        if (!$response->successful()) {
            $desc = $response->json('error_description')
                ?? $response->json('message')
                ?? 'Gagal mendapatkan token M2M (client_credentials) dari server SSO.';
            throw new RuntimeException((string) $desc, $response->status());
        }

        $token = $response->json('access_token');
        if (!filled($token)) {
            throw new RuntimeException('Access token M2M tidak ditemukan pada respons server SSO.');
        }

        return (string) $token;
    }

    protected function cleanParentCode(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $clean = strtoupper(trim($value));

        return $clean !== '' ? $clean : null;
    }
}
