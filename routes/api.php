<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\ForecastResult;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| These routes are loaded by the RouteServiceProvider within a group
| which is assigned the "api" middleware group. They are prefixed with /api.
*/

Route::get('/forecast-results', function () {
    return ForecastResult::orderBy('year')->get();
});

/* (optional default route – can keep or remove) */
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});