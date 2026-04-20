<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BidController;
use App\Http\Controllers\Api\FreelancerController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});

Route::prefix('projects')->name('projects.')->group(function (): void {
    Route::get('/', [ProjectController::class, 'index'])->name('index');
    Route::get('{project}', [ProjectController::class, 'show'])->name('show');
});

Route::get('freelancers', [FreelancerController::class, 'index'])->name('freelancers.index');
Route::get('freelancers/{freelancer}', [FreelancerController::class, 'show'])->name('freelancers.show');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::post('projects/{project}/bids', [BidController::class, 'store'])
        ->middleware('verified.freelancer')
        ->name('bids.store');

    Route::get('bids/{bid}', [BidController::class, 'show'])
        ->middleware('can:viewBid,bid')
        ->name('bids.show');

    Route::patch('bids/{bid}/accept', [BidController::class, 'accept'])
        ->middleware('can:manageBid,bid')
        ->name('bids.accept');

    Route::patch('bids/{bid}/reject', [BidController::class, 'reject'])
        ->middleware('can:manageBid,bid')
        ->name('bids.reject');

    Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('profile', [ProfileController::class, 'update'])
        ->middleware('verified.freelancer')
        ->name('profile.update');
    Route::put('profile/skills', [ProfileController::class, 'syncSkills'])
        ->middleware('verified.freelancer')
        ->name('profile.skills.sync');

    Route::get('stats/overview', [StatsController::class, 'index'])
        ->middleware('can:viewFounderStats')
        ->name('stats.overview');
});
