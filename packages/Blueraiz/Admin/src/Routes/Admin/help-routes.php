<?php

use Blueraiz\Admin\Http\Controllers\HelpController;
use Illuminate\Support\Facades\Route;

Route::controller(HelpController::class)->prefix('help')->group(function () {
    Route::get('', 'index')->name('admin.help.index');
});
