<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::post('/locale', LocaleController::class)->name('locale');
Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'lajurin.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/items', [ItemController::class, 'index'])->name('items.index');
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');

    Route::middleware('can:manage')->group(function (): void {
        Route::resource('items', ItemController::class)->except(['index', 'show']);
        Route::resource('categories', CategoryController::class)->only(['store', 'update', 'destroy']);
        Route::resource('users', UserController::class)->only(['index', 'store', 'update']);
        Route::post('/movements/{movement}/reverse', [MovementController::class, 'reverse'])->name('movements.reverse');
        Route::post('/counts/{count}/approve', [StockCountController::class, 'approve'])->name('counts.approve');
    });

    Route::get('/items/{item}', [ItemController::class, 'show'])->name('items.show');
    Route::get('/items/{item}/photo', [ItemController::class, 'photo'])->name('items.photo');
    Route::middleware('can:move-stock')->group(function (): void {
        Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');
        Route::post('/movements', [MovementController::class, 'store'])->name('movements.store');
        Route::get('/counts', [StockCountController::class, 'index'])->name('counts.index');
        Route::post('/counts', [StockCountController::class, 'store'])->name('counts.store');
    });
    Route::get('/movements/{movement}', [MovementController::class, 'show'])->name('movements.show');
    Route::get('/reports', [ReportController::class, 'index'])->middleware('can:reports')->name('reports.index');
    Route::get('/reports/csv', [ReportController::class, 'csv'])->middleware('can:reports')->name('reports.csv');
});
