<?php

namespace App\Livewire\Auth;

use App\Services\Auth\OAuthRsService;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Logout extends Component
{
    public function render()
    {
        return view('pages.auth.logout');
    }

    public function logout()
    {
        // Cabut token SSO secara best-effort bila sesi berasal dari login OAuth-RS
        $ssoToken = session('sso_access_token');
        if (filled($ssoToken)) {
            app(OAuthRsService::class)->revokeToken((string) $ssoToken, 'access_token');
        }

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    }
}
