<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ForecastController;
use App\Http\Controllers\AdminController;
use App\Models\ForecastResult;

// Public / auth routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated user routes
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [ForecastController::class, 'index'])->name('dashboard');
    Route::get('/simulator', [ForecastController::class, 'simulator'])->name('simulator');
    Route::post('/simulator', [ForecastController::class, 'runSimulator'])->name('simulator.run');

    Route::get('/export-forecast', [ForecastController::class, 'exportCsv'])->name('forecast.export');
});

// Admin-only routes
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/users', [AdminController::class, 'users'])->name('admin.users');

    Route::post('/admin/forecast-import', [ForecastController::class, 'importCsv'])->name('forecast.import');
});

// Simple JSON endpoint
Route::get('/api/forecast-results', function () {
    return ForecastResult::orderBy('year')->get();
});