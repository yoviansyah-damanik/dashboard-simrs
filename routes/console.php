<?php

use App\Services\Auth\OAuthRsService;
use App\Services\Auth\SsoRoleCatalogSyncService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Perintah manual sinkronisasi katalog master role 3 level dari portal OAuth-RS
Artisan::command('sso:sync-roles {--level= : Opsional filter level 1, 2, atau 3}', function (SsoRoleCatalogSyncService $syncService) {
    $level = $this->option('level');
    $onlyLevel = ($level !== null && $level !== '') ? (int) $level : null;

    $result = $syncService->sync($onlyLevel);
    $this->info("Sinkronisasi role SSO selesai: {$result['synced']} aktif (Lv1: {$result['levels'][1]}, Lv2: {$result['levels'][2]}, Lv3: {$result['levels'][3]}), {$result['deactivated']} dinonaktifkan.");
})->purpose('Sinkronisasi katalog master role 3 level dari portal OAuth-RS');

// Jadwal sinkronisasi otomatis tiap 1 jam bila SSO OAuth-RS sudah dikonfigurasi
Schedule::call(function () {
    if (!app(OAuthRsService::class)->isConfigured()) {
        return;
    }

    try {
        app(SsoRoleCatalogSyncService::class)->sync();
    } catch (\Throwable $e) {
        Log::warning('Sinkronisasi terjadwal katalog role 3 level SSO gagal.', [
            'error' => $e->getMessage(),
        ]);
    }
})->name('sso-sync-role-catalog')->hourly()->withoutOverlapping();
