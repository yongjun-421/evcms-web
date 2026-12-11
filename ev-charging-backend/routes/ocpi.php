<?php

use App\Http\Controllers\Ocpi\ConnectionController;
use App\Http\Middleware\OcpiAuthenticate;
use Illuminate\Support\Facades\Route;

Route::middleware([OcpiAuthenticate::class, 'throttle:60,1'])->group(function () {
    Route::post('/2.2.1/commands/{id}', [\App\Http\Controllers\Ocpi\CommandResultController::class, 'receive'])->whereUuid('id');
    Route::get('/versions', [ConnectionController::class, 'versions']);
    Route::get('/2.2.1', [ConnectionController::class, 'details']);
    Route::match(['GET', 'POST', 'PUT', 'DELETE'], '/2.2.1/credentials', [ConnectionController::class, 'exchange']);
});
