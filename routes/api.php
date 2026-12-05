<?php

use App\Http\Controllers\Api\V1\Geography\ProvinceController;
use App\Http\Controllers\Api\V1\HealthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class)->name('api.v1.health');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// 5.2 Geography (Public)
Route::middleware('throttle:api-public')->prefix('provinces')->name('api.v1.geography.')->group(function (): void {
    Route::get('/', [ProvinceController::class, 'index'])->name('provinces.index');
    Route::get('/{province}/cities', [ProvinceController::class, 'cities'])
        ->whereNumber('province')
        ->name('provinces.cities');
});
