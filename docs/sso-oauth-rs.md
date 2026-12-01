# Integrasi Login SSO (`oauth-rs`)

## Arsitektur & Alur Autentikasi
Dashboard SIMRS terintegrasi sebagai OAuth 2.0 / OIDC Client terhadap portal **`oauth-rs`** dengan dukungan:
1. **Authorization Code + PKCE (`S256`) + `state` anti-CSRF** (`GET /auth/sso/redirect` -> `GET /auth/sso/callback`).
2. **Verifikasi JWT UserInfo (`RS256`) via JWKS**: Memverifikasi tanda tangan digital dari `GET {OAUTH_RS_URL}/oauth/userinfo` (`Content-Type: application/jwt`) menggunakan kunci publik RSA dari `GET {OAUTH_RS_URL}/oauth/keys` (cache 1 jam + auto-refresh saat rotasi `kid`).
3. **Penautan & Auto-Provisioning Pengguna**: Menambahkan kolom `sso_id` (`sub`) dan `simrs_id` (`employee_id`) pada tabel `users`, mencocokkan akun lokal via `sso_id` -> `email` -> `username`, atau membuat akun baru secara otomatis beserta pemetaan peran Spatie.
4. **OIDC Back-Channel Logout 1.0**: Endpoint `POST /api/oidc/backchannel-logout` memverifikasi `logout_token` RS256 dan langsung memutus seluruh sesi database serta `remember_token` pengguna terkait.
5. **Token Revocation (RFC 7009)**: Saat logout dari Dashboard SIMRS, token SSO dicabut secara *best-effort* ke `POST {OAUTH_RS_URL}/oauth/token/revoke`.

## Konfigurasi `.env`
```env
OAUTH_RS_ENABLED=true
OAUTH_RS_URL=https://oauth-rs.rumkittnipsp.com
OAUTH_RS_CLIENT_ID=<client-id-dari-oauth-rs>
OAUTH_RS_CLIENT_SECRET=<client-secret-dari-oauth-rs>
OAUTH_RS_REDIRECT_URI="${APP_URL}/auth/sso/callback"
OAUTH_RS_SCOPES="openid profile email role"
OAUTH_RS_AUTO_PROVISION=true
OAUTH_RS_DEFAULT_ROLE="Staf Rumah Sakit"
OAUTH_RS_VERIFY_SSL=true
```

## Pendaftaran Client di Portal `oauth-rs`
- **Redirect URI**: `https://<domain-dashboard-simrs>/auth/sso/callback`
- **Back-Channel Logout URI**: `https://<domain-dashboard-simrs>/api/oidc/backchannel-logout`

## Role 3 Level (Katalog & Pemetaan RBAC)
- **Struktur 3 Level**:
  - **Level 1 (Sistem)**: `Administrator` / `User` (`SUPERADMIN` selalu dikecualikan).
  - **Level 2 (Profesi)**: Kategori profesi (`user_types` di `oauth-rs`, mis. `IT`, `Dokter`, `Perawat`).
  - **Level 3 (Jabatan)**: Jabatan spesifik SIMRS (`pegawai.jbtn` / `jabatan.nm_jbtn`) atau *client override*.
- **Sinkronisasi Katalog (`GET /oauth/roles`)**:
  - Otomatis setiap 1 jam via scheduler (`routes/console.php`) menggunakan token M2M (`client_credentials`) dan verifikasi JWT `RS256` JWKS.
  - Manual via Artisan `php artisan sso:sync-roles` atau tombol **Sync Master Role SSO** pada halaman `/hak-akses` (tab **Katalog Role 3 Level (SSO)**).
  - Role yang dihapus dari katalog SSO otomatis di-*soft-deactivate* (`is_active = false`).
- **Pemetaan ke Peran Dashboard (Spatie)**:
  - Admin dapat memetakan setiap role Level 1/2/3 pada tab **Katalog Role 3 Level (SSO)** di `/hak-akses` ke peran Spatie lokal.
  - Saat login SSO, klaim `roles[]` disinkronkan ke tabel `sso_role_user`, dan peran Spatie diprioritaskan dari paling spesifik (**Level 3 → Level 2 → Level 1**).
