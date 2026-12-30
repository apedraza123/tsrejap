<?php

use App\Http\Controllers\Public\ReservaController as PublicReservaController;
use Illuminate\Support\Facades\Route;

// Disponibilidad y cupos reales por fecha/sucursal/servicio
Route::get('/estado-fechas/{servicioId?}', [PublicReservaController::class, 'estadoFechas'])
    ->whereNumber('servicioId')
    ->name('api.estado-fechas');

// Requisitos activos asociados a un servicio
Route::get('/servicios/{servicioId}/requisitos', [PublicReservaController::class, 'requisitosPorServicio'])
    ->whereNumber('servicioId')
    ->name('api.servicios.requisitos');
