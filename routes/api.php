<?php

use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\InterviewController;
use App\Http\Controllers\Api\ReadinessController;
use App\Http\Controllers\Api\SavedFilterController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'version' => '1.0.0',
    'status' => 'ok',
]));

Route::get('/ready', ReadinessController::class);

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/stats', StatsController::class);

    Route::post('/companies/{company}/restore', [CompanyController::class, 'restore'])->whereNumber('company')->withTrashed();
    Route::apiResource('companies', CompanyController::class);
    Route::get('/applications/export', [ApplicationController::class, 'export']);
    Route::post('/applications/{application}/restore', [ApplicationController::class, 'restore'])->whereNumber('application')->withTrashed();
    Route::apiResource('applications', ApplicationController::class);

    Route::get('/applications/{application}/history', [ApplicationController::class, 'history'])->whereNumber('application');
    Route::get('/applications/{application}/interviews', [InterviewController::class, 'index']);
    Route::post('/applications/{application}/interviews', [InterviewController::class, 'store']);
    Route::get('/saved-filters', [SavedFilterController::class, 'index']);
    Route::post('/saved-filters', [SavedFilterController::class, 'store']);
    Route::get('/saved-filters/{savedFilter}/applications', [SavedFilterController::class, 'applications'])->whereNumber('savedFilter');
    Route::get('/saved-filters/{savedFilter}', [SavedFilterController::class, 'show'])->whereNumber('savedFilter');
    Route::match(['put', 'patch'], '/saved-filters/{savedFilter}', [SavedFilterController::class, 'update'])->whereNumber('savedFilter');
    Route::delete('/saved-filters/{savedFilter}', [SavedFilterController::class, 'destroy'])->whereNumber('savedFilter');

    Route::get('/interviews/upcoming', [InterviewController::class, 'upcoming']);
    Route::get('/interviews/{interview}', [InterviewController::class, 'show']);
    Route::match(['put', 'patch'], '/interviews/{interview}', [InterviewController::class, 'update']);
    Route::delete('/interviews/{interview}', [InterviewController::class, 'destroy']);
});
