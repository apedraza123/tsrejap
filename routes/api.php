<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Public\ReservaController as PublicReservaController; // 

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Calendario (ABIERTO)
Route::get('/estado-fechas/{servicioId?}', [PublicReservaController::class, 'estadoFechas'])
    ->whereNumber('servicioId')   // opcional, valida número
    ->name('api.estado-fechas');
// Servicios requisitos
Route::get('/servicios/{servicioId}/requisitos', [PublicReservaController::class, 'requisitosPorServicio'])
    ->whereNumber('servicioId');
