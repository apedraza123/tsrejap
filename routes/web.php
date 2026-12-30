<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\ReservaController as PublicReservaController;
use App\Http\Controllers\Public\ConsultaController as PublicConsultaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminCalendarioController;
use App\Http\Controllers\FeriadoController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\FichaController;
use App\Http\Controllers\Admin\ReporteFichaController;
use App\Http\Controllers\Admin\ReservaController as AdminReservaController;
use App\Http\Controllers\Admin\ConsultaController as AdminConsultaController;
use App\Http\Controllers\Admin\WorkdayRuleController;
use App\Http\Controllers\Admin\RequisitoController;
use App\Http\Controllers\Admin\ServicioController;
use App\Http\Controllers\VerificacionController;
use App\Http\Controllers\Admin\TipoPersonaController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\Admin\OtpAuditoriaController;

Route::redirect('/', '/reserva')->name('home');

// ---------- PÚBLICO (CON THROTTLING Y URL FIRMADA) ----------
Route::get('/reserva', [PublicReservaController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('reserva.index');

Route::post('/reserva', [PublicReservaController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('reserva.store');

Route::post('/reserva/verificar-codigo-apostilla', [PublicReservaController::class, 'verificarCodigoApostilla'])
    ->middleware('throttle:15,1')
    ->name('reserva.verificar-apostilla');

Route::post('/reserva/verificar-disponibilidad-documento', [PublicReservaController::class, 'verificarDocumento'])
    ->middleware('throttle:15,1')
    ->name('reserva.verificar-documento');

Route::get('/consulta', [PublicConsultaController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('consulta.index');

Route::post('/consulta', [PublicConsultaController::class, 'buscar'])
    ->middleware('throttle:15,1')
    ->name('consulta.buscar');

Route::post('/consulta/buscar', [PublicConsultaController::class, 'buscarJson'])
    ->middleware('throttle:15,1')
    ->name('consulta.buscar.json');

Route::get('/reserva/pdf', [PublicReservaController::class, 'exportPDF'])
    ->middleware(['signed', 'throttle:20,1'])
    ->name('reserva.pdf');

Route::get('/reserva/confirmada/{ficha}', [PublicReservaController::class, 'descarga'])
    ->whereNumber('ficha')
    ->middleware(['signed', 'throttle:30,1'])
    ->name('reserva.descarga');

// Flujo único de Verificación OTP para PreReservas
Route::prefix('reserva/verificacion')
    ->name('otp.')
    ->group(function () {
        Route::get('/{uuid}', [OtpController::class, 'mostrar'])
            ->whereUuid('uuid')
            ->middleware('throttle:30,1')
            ->name('mostrar');

        Route::post('/{uuid}', [OtpController::class, 'verificar'])
            ->whereUuid('uuid')
            ->middleware('throttle:5,1')
            ->name('verificar');

        Route::post('/{uuid}/reenviar', [OtpController::class, 'reenviar'])
            ->whereUuid('uuid')
            ->middleware('throttle:3,1')
            ->name('reenviar');
    });

// Verificación pública por código QR / alfanumérico
Route::get('/verificar', [VerificacionController::class, 'form'])
    ->middleware('throttle:30,1')
    ->name('verificar.form');

Route::get('/verificar/{code}', [VerificacionController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('verificar.show');

// ---------- AUTENTICADO (COMÚN) ----------
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// ---------- ADMINISTRADOR (CONTROL TOTAL) ----------
Route::middleware(['auth', 'role:Administrador'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Gestión de Fichas y Reportes
        Route::get('/fichas', [FichaController::class, 'indexAdmin'])->name('fichas.index');
        Route::get('/fichas/export/csv', [FichaController::class, 'exportCsv'])->name('fichas.csv');
        Route::get('/fichas/export/pdf', [FichaController::class, 'exportPdfAdmin'])->name('fichas.pdf');

        // Módulo de Reportes (Gráficos)
        Route::get('/reportes/fichas', [ReporteFichaController::class, 'index'])->name('fichas.reportes');
        Route::get('/reportes/fichas/csv', [ReporteFichaController::class, 'exportCsvAdmin'])->name('fichas.reporte_csv');
        Route::get('/reportes/pdf-gerencial', [FichaController::class, 'exportPdfGerencialAdmin'])->name('reportes.pdf_gerencial');
        Route::get('/reportes/fichas/pdf', [ReporteFichaController::class, 'exportPdfAdmin'])->name('fichas.reporte_pdf');
        Route::get('/fichas/suggest-ci', [FichaController::class, 'suggestCi'])->name('fichas.suggest');

        // Calendario y Feriados / Bloqueos Parametrizados
        Route::get('/calendario', [AdminCalendarioController::class, 'view'])->name('calendario.view');
        Route::post('/calendario/override', [AdminCalendarioController::class, 'override'])->name('calendario.override');
        Route::post('/calendario/override-batch', [AdminCalendarioController::class, 'overrideBatch'])->name('calendario.overrideBatch');
        Route::post('/calendario/bloqueos', [AdminCalendarioController::class, 'storeBloqueo'])->name('calendario.bloqueos.store');
        Route::delete('/calendario/bloqueos/{bloqueo}', [AdminCalendarioController::class, 'destroyBloqueo'])
            ->whereNumber('bloqueo')
            ->name('calendario.bloqueos.destroy');
        Route::resource('feriados', FeriadoController::class)->names('feriados');

        // Gestión de Usuarios
        Route::resource('usuarios', UserController::class)->names('usuarios');
        Route::post('/usuarios/{user}/toggle', [UserController::class, 'toggleActive'])->name('usuarios.toggle-active');

        // Configuración de Sistema
        Route::resource('servicios', ServicioController::class)->names('servicios');
        Route::put('workday-rules/capacidad-semanal/{capacidad}', [WorkdayRuleController::class, 'updateCapacidadSemanal'])
            ->whereNumber('capacidad')
            ->name('workday_rules.capacidad_semanal');
        Route::resource('workday-rules', WorkdayRuleController::class)
            ->parameters(['workday-rules' => 'workdayRule'])
            ->names('workday_rules');
        Route::patch('workday-rules/{rule}/toggle', [WorkdayRuleController::class, 'toggle'])->name('workday_rules.toggle');

        // Requisitos
        Route::resource('requisitos', RequisitoController::class)->names('requisitos');
        Route::post('requisitos/{requisito}/deactivate', [RequisitoController::class, 'deactivate'])->name('requisitos.deactivate');
        Route::post('requisitos/{requisito}/activate', [RequisitoController::class, 'activate'])->name('requisitos.activate');

        // Tipo de Persona
        Route::resource('prioridades', TipoPersonaController::class)
            ->names('prioridades')
            ->except(['create', 'edit', 'show']);

        // Reservas y Consultas (Nivel Admin)
        Route::get('/reserva', [AdminReservaController::class, 'index'])->name('reserva.index');
        Route::post('/reserva', [AdminReservaController::class, 'store'])->name('reserva.store');
        Route::get('/reserva/pdf', [AdminReservaController::class, 'exportPDF'])
            ->middleware('signed')
            ->name('reserva.pdf');
        Route::get('/consulta', [AdminConsultaController::class, 'index'])->name('consulta.index');
        Route::post('/consulta', [AdminConsultaController::class, 'buscar'])->name('consulta.buscar');
        Route::post('/consulta/buscar', [AdminConsultaController::class, 'buscarJson'])->name('consulta.buscar.json');

        // Configuración Global
        Route::get('/configuracion-global', [ConfiguracionController::class, 'index'])->name('configuracion.index');
        Route::post('/configuracion-global', [ConfiguracionController::class, 'update'])->name('configuracion.update');

        // Auditoría OTP - SOLO CONSULTA
        Route::get('/otp-auditoria', [OtpAuditoriaController::class, 'index'])->name('otp_auditoria.index');
    });

// ---------- OPERADOR (GESTIÓN Y PANEL) ----------
Route::middleware(['auth', 'role:Operador'])->group(function () {
    Route::get('/dashboard/operador', [FichaController::class, 'indexOperador'])->name('dashboard.operador');
    Route::post('/fichas/atender-siguiente', [FichaController::class, 'atenderSiguiente'])->name('fichas.atenderSiguiente');
});

Route::middleware(['auth', 'role:Operador'])
    ->prefix('operador')
    ->name('operador.')
    ->group(function () {
        Route::get('/fichas', [FichaController::class, 'indexOperadorAdminLike'])->name('fichas.index');
        Route::get('/fichas/export/csv', [FichaController::class, 'exportCsvOperador'])->name('fichas.csv_gestion');
        Route::get('/fichas/export/pdf', [FichaController::class, 'exportPdfOperador'])->name('fichas.pdf_gestion');
        Route::get('/fichas/suggest-ci', [FichaController::class, 'suggestCi'])->name('fichas.suggest');

        Route::get('/reportes/fichas', [ReporteFichaController::class, 'index'])->name('fichas.reportes');
        Route::get('/reportes/fichas/csv', [ReporteFichaController::class, 'exportCsvOperador'])->name('fichas.csv');
        Route::get('/reportes/pdf-gerencial', [FichaController::class, 'exportPdfGerencialOperador'])->name('reportes.pdf_gerencial');
        Route::get('/reportes/fichas/pdf', [ReporteFichaController::class, 'exportPdfOperador'])->name('fichas.pdf');

        Route::get('/fichas/polling', [FichaController::class, 'pollingLocal'])->name('fichas.polling');
    });

// ---------- COMPARTIDO (EDICIÓN) ----------
Route::middleware(['auth', 'role:Operador|Administrador'])->group(function () {
    Route::get('/fichas/{ficha}/edit', [FichaController::class, 'edit'])->name('fichas.edit');
    Route::put('/fichas/{ficha}', [FichaController::class, 'update'])->name('fichas.update');
    Route::patch('/fichas/{ficha}/estado', [FichaController::class, 'update'])->name('fichas.updateEstado');
});

require __DIR__ . '/auth.php';
