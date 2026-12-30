<?php

namespace App\Http\Controllers;

use App\Models\Bloqueo;
use App\Models\Capacidad;
use App\Models\Estado;
use App\Models\Ficha;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\DayPolicy;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function operador()
    {
        return redirect()->route('dashboard.operador');
    }

    public function admin(DayPolicy $dayPolicy)
    {
        $user = Auth::user();
        $sucursal = ($user && $user->sucursal_id)
            ? (Sucursal::find($user->sucursal_id) ?? Sucursal::porDefecto())
            : Sucursal::porDefecto();

        $tz  = $sucursal->timezone ?: config('app.timezone', 'America/La_Paz');
        $hoy = now($tz)->toDateString();

        $estadoIds = Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id', 'n');
        $idPendiente = (int) ($estadoIds['pendiente'] ?? 0);
        $idAtendido  = (int) ($estadoIds['atendido'] ?? 0);
        $idRevision  = (int) ($estadoIds['revisión'] ?? ($estadoIds['revision'] ?? 0));
        $idCancelado = (int) ($estadoIds['cancelado'] ?? 0);

        $baseHoy = Ficha::query()
            ->where('sucursal_id', $sucursal->id)
            ->whereDate('fecha_reserva', $hoy);

        $fichasHoy = (clone $baseHoy)
            ->when($idCancelado > 0, fn ($q) => $q->where('estado_id', '!=', $idCancelado))
            ->count();

        $pendientesHoy = $idPendiente > 0
            ? (clone $baseHoy)->where('estado_id', $idPendiente)->count()
            : 0;

        $enRevisionHoy = $idRevision > 0
            ? (clone $baseHoy)->where('estado_id', $idRevision)->count()
            : 0;

        $atendidasHoy = $idAtendido > 0
            ? (clone $baseHoy)->where('estado_id', $idAtendido)->count()
            : 0;

        $policyHoy = $dayPolicy->forDate(
            date: $hoy,
            sucursalId: $sucursal->id,
            procedimientoId: null,
            forUpdate: false,
            ignorarPreReservaId: null,
            validarVentanaReserva: false
        );

        $serviciosActivos = Servicio::activos()->count();
        $usuariosActivos  = User::where('active', true)->count();

        $diasInactivos = Capacidad::query()
            ->where('sucursal_id', $sucursal->id)
            ->whereNull('procedimiento_id')
            ->whereNull('fecha_especifica')
            ->where('activo', false)
            ->pluck('dia_semana')
            ->map(fn ($d) => (int) $d)
            ->all();

        $bloqueosActivos = Bloqueo::activos()
            ->where(function ($q) use ($sucursal) {
                $q->whereNull('sucursal_id')->orWhere('sucursal_id', $sucursal->id);
            })
            ->count();

        return view('dashboard.admin', [
            'sucursal'             => $sucursal,
            'hoy'                  => $hoy,
            'fichasHoy'            => $fichasHoy,
            'pendientesHoy'        => $pendientesHoy,
            'enRevisionHoy'        => $enRevisionHoy,
            'atendidasHoy'         => $atendidasHoy,
            'policyHoy'            => $policyHoy,
            'serviciosActivos'     => $serviciosActivos,
            'usuariosActivos'      => $usuariosActivos,
            'bloqueosActivos'      => $bloqueosActivos,
            'diasBloqueadosSemana' => $diasInactivos ?: [0, 6],
        ]);
    }

    public function index()
    {
        $user = auth()->user();

        if ($user && $user->hasRole('Administrador')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user && $user->hasRole('Operador')) {
            return redirect()->route('dashboard.operador');
        }

        abort(403);
    }
}
