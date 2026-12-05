<?php

use App\Http\Controllers\Api\V1\Cart\CartController;
use App\Http\Controllers\Api\V1\Cart\CartItemController;
use App\Http\Controllers\Api\V1\Cart\CartMergeController;
use App\Http\Controllers\Api\V1\Catalog\CategoryController;
use App\Http\Controllers\Api\V1\Catalog\ProductController;
use App\Http\Controllers\Api\V1\Catalog\UnitController;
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

// 5.3 Public Catalog
Route::middleware('throttle:api-public')->name('api.v1.catalog.')->group(function (): void {
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');
    Route::get('/units', [UnitController::class, 'index'])->name('units.index');
});

// 5.4 Inquiry Cart
Route::prefix('cart')->name('api.v1.cart.')->group(function (): void {
    Route::middleware('throttle:api-public')->group(function (): void {
        Route::get('/', [CartController::class, 'show'])->name('show');
        Route::delete('/', [CartController::class, 'destroy'])->name('destroy');
        Route::post('/items', [CartItemController::class, 'store'])->name('items.store');
        Route::patch('/items/{item}', [CartItemController::class, 'update'])
            ->whereNumber('item')
            ->name('items.update');
        Route::delete('/items/{item}', [CartItemController::class, 'destroy'])
            ->whereNumber('item')
            ->name('items.destroy');
    });

    Route::post('/merge', CartMergeController::class)
        ->middleware(['auth:sanctum', 'throttle:api-authenticated'])
        ->name('merge');
});
