<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// OIDC Back-Channel Logout 1.0 Webhook dari portal oauth-rs
Route::post('/oidc/backchannel-logout', [\App\Http\Controllers\Auth\SsoController::class, 'backchannelLogout'])
    ->name('sso.backchannel-logout');
