<?php

use App\Http\Controllers\AmigoController;
use App\Http\Controllers\PersonaController;
use Illuminate\Support\Facades\Route;

Route::get('/persona/{dni}', [PersonaController::class, 'show']);

Route::get('/amigos', [AmigoController::class, 'index']);
Route::post('/amigos', [AmigoController::class, 'store']);
