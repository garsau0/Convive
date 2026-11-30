<?php

use App\Http\Controllers\CheckIn\CheckInController;
use App\Http\Controllers\Device\DeviceController;
use App\Http\Controllers\Health\HealthController;
use App\Http\Controllers\HelpRequest\HelpRequestController;
use App\Http\Controllers\Student\StudentController;
use App\Http\Controllers\Zone\ZoneController;
use App\Http\Controllers\ZoneAlert\ZoneAlertController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', [HealthController::class, 'show']);
    Route::post('devices/pair', [DeviceController::class, 'pair'])->middleware('throttle:pairing');
    Route::post('zone-alerts', [ZoneAlertController::class, 'store'])->middleware('throttle:zone-alert');

    Route::middleware(['auth:sanctum', 'student', 'throttle:bracelet'])->group(function () {
        Route::delete('devices/current', [DeviceController::class, 'unpair']);
        Route::get('me', [StudentController::class, 'me']);
        Route::get('zones', [ZoneController::class, 'index']);
        Route::get('zones/{code}', [ZoneController::class, 'show'])->where('code', '[a-z0-9-]+');
        Route::post('check-ins', [CheckInController::class, 'store']);
        Route::post('help-requests', [HelpRequestController::class, 'store']);
        Route::get('help-requests/active', [HelpRequestController::class, 'active']);
        Route::get('help-requests/{id}', [HelpRequestController::class, 'show'])->whereNumber('id');
        Route::post('help-requests/{id}/cancel', [HelpRequestController::class, 'cancel'])->whereNumber('id');
    });
});
