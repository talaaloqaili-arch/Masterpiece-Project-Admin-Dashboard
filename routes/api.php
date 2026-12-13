<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CreditRequestController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExchangeController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SkillController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\StripeWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handle']);

Route::middleware(['auth:sanctum', 'active', 'role:admin'])
    ->name('api.')
    ->group(function () {

        Route::apiResource('users', UserController::class);
        Route::apiResource('categories', CategoryController::class);
        Route::apiResource('skills', SkillController::class);
        Route::apiResource('listings', ListingController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::apiResource('exchanges', ExchangeController::class) ->only(['index', 'store', 'show', 'update']);
        Route::apiResource('reports', ReportController::class)->only(['index', 'store', 'show', 'update']);
        Route::apiResource('credit-requests', CreditRequestController::class) ->only(['index', 'store', 'show', 'update']);        Route::get('/settings', [SettingsController::class, 'show']);
        Route::put('/settings', [SettingsController::class, 'update']);
        Route::post('/settings', [SettingsController::class, 'store']);
        Route::get('/dashboard', DashboardController::class);
    });
