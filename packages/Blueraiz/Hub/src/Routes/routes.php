<?php

use Blueraiz\Hub\Http\Controllers\EventController;
use Blueraiz\Hub\Hub;
use Illuminate\Support\Facades\Route;

/**
 * Called by the Integrati hub, not a browser: no session, cookies or CSRF token. Deliveries are
 * signed, and checked by the controller.
 */
Route::middleware('throttle:600,1')
    ->post(Hub::EVENTS_PATH, EventController::class)
    ->name('integrati.events');
