<?php

use Blueraiz\NoAuth\Http\Controllers\NoAuthController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'admin_locale'])
    ->prefix(config('app.admin_path'))
    ->controller(NoAuthController::class)
    ->group(function () {
        Route::prefix('login/noauth')->middleware('throttle:30,1')->group(function () {
            Route::get('', 'redirect')->name('admin.noauth.redirect');

            Route::get('callback', 'callback')->name('admin.noauth.callback');
        });
    });

/**
 * Called by NoAuth's server, not a browser: no session, cookies or CSRF token.
 */
Route::prefix(config('app.admin_path'))
    ->middleware('throttle:60,1')
    ->post('noauth/backchannel-logout', [NoAuthController::class, 'backchannelLogout'])
    ->name('admin.noauth.backchannel_logout');
