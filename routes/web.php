<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ReservaController;
use App\Http\Controllers\ConsultaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FichaController;
use App\Http\Controllers\DiaBloqueadoController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

/*Route::get('/', function () {
    return view('welcome');
});*/
Route::get('/', [ReservaController::class, 'index'])->name('reserva.index');

/*Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');*/

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/fichas/{id}/edit', [FichaController::class, 'edit'])->name('fichas.edit');
    Route::put('/fichas/{id}', [FichaController::class, 'update'])->name('fichas.update');
});
require __DIR__.'/auth.php';

Route::get('/reserva', [ReservaController::class, 'index'])->name('reserva.index');
Route::post('/reserva', [ReservaController::class, 'store'])->name('reserva.store');

Route::get('/consulta', [ConsultaController::class, 'index'])->name('consulta.index');
Route::post('/consulta', [ConsultaController::class, 'buscar'])->name('consulta.buscar');


//Route::get('/servicio/fechas-llenas/{id}', [ReservaController::class, 'fechasLlenas'])->name('servicio.fechasLlenas');
Route::get('/reserva/pdf', [App\Http\Controllers\ReservaController::class, 'exportPDF'])->name('reserva.pdf');
Route::get('/servicio/fechas-llenas/{servicioId}', [ReservaController::class, 'fechasLlenas']);
Route::get('/servicio/fechas-azules', [ReservaController::class, 'fechasAzules']);

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Rutas para el calendario de días bloqueados
    Route::prefix('admin/dias-bloqueados')->group(function () {
        Route::get('/listar', [DiaBloqueadoController::class, 'listar']);              // Lista los días bloqueados
        Route::get('/{fecha}/estado', [DiaBloqueadoController::class, 'estado']);     // Verifica estado de un día
        Route::post('/', [DiaBloqueadoController::class, 'bloquear']);                // Bloquear un día
        Route::post('/desbloquear', [DiaBloqueadoController::class, 'desbloquear']);  // Desbloquear un día
    });
});
