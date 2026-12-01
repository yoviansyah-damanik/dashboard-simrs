<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\OAuthRsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Jenssegers\Agent\Agent;

class SsoController extends Controller
{
    public function __construct(
        protected OAuthRsService $sso
    ) {}

    /**
     * Mengarahkan pengguna ke halaman otorisasi portal SSO (oauth-rs) dengan state & PKCE S256.
     */
    public function redirect(Request $request): RedirectResponse
    {
        if (!$this->sso->isEnabled()) {
            return $this->failLogin($request, 'Login melalui SSO saat ini dinonaktifkan.');
        }

        if (!$this->sso->isConfigured()) {
            return $this->failLogin($request, 'Konfigurasi SSO (OAuth-RS) belum lengkap. Hubungi administrator IT.');
        }

        $state = Str::random(40);
        $codeVerifier = Str::random(64);

        $request->session()->put('sso_state', $state);
        $request->session()->put('sso_code_verifier', $codeVerifier);

        return redirect()->away($this->sso->buildAuthorizationUrl($state, $codeVerifier));
    }

    /**
     * Memproses callback OAuth 2.0 / OIDC dari portal SSO (oauth-rs).
     */
    public function callback(Request $request): RedirectResponse
    {
        if (!$this->sso->isConfigured()) {
            return $this->failLogin($request, 'Konfigurasi SSO (OAuth-RS) belum lengkap.');
        }

        if ($request->filled('error')) {
            $desc = (string) ($request->query('error_description') ?: $request->query('error'));
            return $this->failLogin($request, 'Otorisasi SSO dibatalkan atau ditolak: ' . $desc);
        }

        $expectedState = (string) $request->session()->pull('sso_state', '');
        $codeVerifier = (string) $request->session()->pull('sso_code_verifier', '');
        $receivedState = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || !hash_equals($expectedState, $receivedState)) {
            return $this->failLogin($request, 'Sesi otorisasi SSO tidak valid (state mismatch). Silakan coba masuk kembali.');
        }

        if ($code === '') {
            return $this->failLogin($request, 'Kode otorisasi SSO tidak ditemukan.');
        }

        try {
            $agent = new Agent();
            if ($agent->isRobot()) {
                return $this->failLogin($request, 'Akses otomatis tidak diizinkan.');
            }

            // 1. Tukar authorization code dengan access token
            $tokenData = $this->sso->exchangeCodeForToken($code, $codeVerifier !== '' ? $codeVerifier : null);

            // 2. Ambil & verifikasi JWT UserInfo RS256 dari oauth-rs
            $claims = $this->sso->fetchUserInfo((string) $tokenData['access_token']);

            // 3. Temukan / sinkronkan user lokal Dashboard SIMRS
            $user = $this->sso->resolveLocalUser($claims);

            // 4. Login & simpan metadata token SSO di sesi
            Auth::login($user, false);
            $request->session()->regenerate();

            $request->session()->put([
                'sso_logged_in' => true,
                'sso_access_token' => $tokenData['access_token'] ?? null,
                'sso_refresh_token' => $tokenData['refresh_token'] ?? null,
            ]);

            $user->last_login_at = now();
            $user->save();
            $user->histories()->create();

            return redirect()->intended(route('home'));
        } catch (\Throwable $e) {
            Log::warning('Gagal memproses login SSO (oauth-rs).', [
                'message' => $e->getMessage(),
                'code' => $e->getCode(),
            ]);

            return $this->failLogin($request, $e->getMessage() ?: 'Terjadi kesalahan saat memproses login SSO.');
        }
    }

    /**
     * Webhook OIDC Back-Channel Logout 1.0 (dipanggil server-to-server oleh oauth-rs saat akses dicabut).
     */
    public function backchannelLogout(Request $request): Response|JsonResponse
    {
        $logoutToken = trim((string) $request->input('logout_token', ''));
        if ($logoutToken === '') {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        if (!$this->sso->isConfigured()) {
            return response()->json(['error' => 'server_not_configured'], 503);
        }

        try {
            $this->sso->handleBackchannelLogout($logoutToken);

            return response('OK', 200)
                ->header('Cache-Control', 'no-store')
                ->header('Pragma', 'no-cache');
        } catch (\Throwable $e) {
            Log::warning('Back-channel logout OIDC ditolak.', [
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'invalid_token'], 400);
        }
    }

    /**
     * Mengembalikan pengguna ke halaman login dengan notifikasi pesan kesalahan.
     */
    protected function failLogin(Request $request, string $message): RedirectResponse
    {
        $request->session()->flash('sso_error', $message);
        $request->session()->flash('livewire-alert', [
            'type' => 'warning',
            'message' => $message,
            'events' => [],
            'options' => [],
            'data' => null,
        ]);

        return redirect()->route('login');
    }
}
