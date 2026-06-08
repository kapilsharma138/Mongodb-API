<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CaseController;

Route::prefix('cases')->group(function () {
    Route::get('/',          [CaseController::class, 'index']);
    Route::get('/benchmark', [CaseController::class, 'benchmark']);
    Route::get('/search',    [CaseController::class, 'search']);
    Route::get('/{id}',      [CaseController::class, 'show']);
});