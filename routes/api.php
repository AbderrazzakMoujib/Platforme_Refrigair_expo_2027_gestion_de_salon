<?php

use App\Http\Controllers\Api\V1\BadgeLookupController;
use App\Http\Controllers\Api\V1\BadgeCheckInController;
use App\Http\Controllers\Api\V1\BadgeDirectoryController;
use App\Http\Controllers\Api\V1\BadgeStatisticsController;
use App\Http\Controllers\Api\V1\BadgePrintController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware([
        'throttle:badge-api',
        'auth.badge-api',
    ])
    ->group(function (): void {

        // Vérification du badge.
        Route::post(
            '/badges/lookup',
            BadgeLookupController::class
        )->name('badges.lookup');

        // Enregistrement de la présence.
        Route::post(
            '/badges/check-in',
            BadgeCheckInController::class
        )->name('badges.check-in');

        // Liste et recherche.
        Route::get(
            '/badges',
            [BadgeDirectoryController::class, 'index']
        )->name('badges.index');

        // Statistiques.
        Route::get(
            '/badges/statistics',
            BadgeStatisticsController::class
        )->name('badges.statistics');

        // Impression.
        Route::get(
            '/badges/{reference}/print',
            BadgePrintController::class
        )->name('badges.print');

    });
