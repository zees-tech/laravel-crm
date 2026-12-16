<?php

use Blueraiz\Admin\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::controller(NotificationController::class)->prefix('notifications')->group(function () {
    Route::get('', 'index')->name('admin.notifications.index');

    Route::post('read/{id}', 'markAsRead')->name('admin.notifications.read');

    Route::post('read-all', 'markAllAsRead')->name('admin.notifications.read_all');
});
