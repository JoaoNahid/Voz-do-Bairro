<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CepController;
use App\Http\Controllers\CommunityReportController;
use App\Http\Controllers\CommunityReportVoteController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

Route::get('/cep/{cep}', [CepController::class, 'show']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::prefix('profile')->group(function () {
    Route::put('/', [ProfileController::class, 'updateProfile']);
    Route::put('/password', [ProfileController::class, 'updatePassword']);
    Route::delete('/account', [ProfileController::class, 'deleteAccount']);
});

// Public Community Reports routes (read-only)
Route::get('/reports', [CommunityReportController::class, 'index']);
Route::get('/reports/priority', [CommunityReportController::class, 'priority']);
Route::get('/reports/neighborhoods', [CommunityReportController::class, 'neighborhoods']);
Route::get('/reports/{id}', [CommunityReportController::class, 'show'])->whereNumber('id');

// Authenticated Community Reports routes (mutations and user management)
Route::middleware('auth')->group(function () {
    Route::post('/reports', [CommunityReportController::class, 'store']);
    Route::get('/reports/my-reports', [CommunityReportController::class, 'myReports']);
    Route::put('/reports/{id}', [CommunityReportController::class, 'update'])->whereNumber('id');
    Route::patch('/reports/{id}/resolve', [CommunityReportController::class, 'resolve'])->whereNumber('id');
    Route::delete('/reports/{id}', [CommunityReportController::class, 'destroy'])->whereNumber('id');

    // Voting routes
    Route::post('/reports/{id}/votes', [CommunityReportVoteController::class, 'store'])->whereNumber('id');
    Route::delete('/reports/{id}/votes', [CommunityReportVoteController::class, 'destroy'])->whereNumber('id');
});
