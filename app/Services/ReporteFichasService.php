<?php

namespace App\Services;

use App\Models\Ficha;
use App\Models\Estado;
use Illuminate\Support\Facades\DB;

class ReporteFichasService
{
    /** Mapea nombres de estados (lower+trim) -> id */
    public function estadoIds(): array
    {
        $map = Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id','n');
        return [
            'pendiente' => (int)($map['pendiente'] ?? 0),
            'atendido'  => (int)($map['atendido']  ?? 0),
        ];
    }

    /** Query base con filtros comunes */
    public function base(array $f)
    {
        return Ficha::query()
            ->when(!empty($f['fecha_desde']),  fn($q)=>$q->whereDate('fecha_reserva','>=',$f['fecha_desde']))
            ->when(!empty($f['fecha_hasta']),  fn($q)=>$q->whereDate('fecha_reserva','<=',$f['fecha_hasta']))
            ->when(!empty($f['servicio_id']),  fn($q)=>$q->where('servicio_id',$f['servicio_id']))
            ->when(!empty($f['atendido_por']), fn($q)=>$q->where('atendido_por',$f['atendido_por']));
    }

    /** Devuelve agregados por nivel: fecha|mes|anio (pendientes, atendidas, total) */
    public function agregados(array $f, string $nivel = 'fecha')
    {
        // Recuperamos los IDs dinámicamente
        $map = \App\Models\Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id','n');
        
        $idPendiente = (int)($map['pendiente'] ?? 0);
        $idAtendido  = (int)($map['atendido']  ?? 0); // <-- CORREGIDO: antes decía 'ateandido'
        $idRevision  = (int)($map['revisión']  ?? $map['revision'] ?? 0);
        $idCancelado = (int)($map['cancelado'] ?? 0);

        return \App\Models\Ficha::query()
            // Filtros
            ->when(!empty($f['fecha_desde']), fn($q) => $q->whereDate('fecha_reserva', '>=', $f['fecha_desde']))
            ->when(!empty($f['fecha_hasta']), fn($q) => $q->whereDate('fecha_reserva', '<=', $f['fecha_hasta']))
            ->when(!empty($f['servicio_id']), fn($q) => $q->where('servicio_id', $f['servicio_id']))
            ->when(!empty($f['atendido_por']), fn($q) => $q->where('atendido_por', $f['atendido_por']))
            ->when(!empty($f['tipo_persona']), fn($q) => $q->where('tipo_persona', $f['tipo_persona']))
            
            ->selectRaw("
                CASE 
                    WHEN '$nivel' = 'mes' THEN DATE_FORMAT(fecha_reserva, '%Y-%m')
                    WHEN '$nivel' = 'anio' THEN DATE_FORMAT(fecha_reserva, '%Y')
                    ELSE DATE_FORMAT(fecha_reserva, '%Y-%m-%d')
                END as grupo,
                -- CONTEO POR ESTADOS
                COUNT(CASE WHEN estado_id = {$idPendiente} THEN 1 END) as pendientes,
                COUNT(CASE WHEN estado_id = {$idRevision} THEN 1 END) as revision,
                COUNT(CASE WHEN estado_id = {$idAtendido} THEN 1 END) as atendidas,
                COUNT(CASE WHEN estado_id = {$idCancelado} THEN 1 END) as canceladas,
                COUNT(*) as total,
                -- CONTEO POR PRIORIDAD
                COUNT(CASE WHEN tipo_persona = 'M' THEN 1 END) as embarazadas,
                COUNT(CASE WHEN tipo_persona = 'D' THEN 1 END) as discapacidad,
                COUNT(CASE WHEN tipo_persona = 'A' THEN 1 END) as adultos_mayores,
                COUNT(CASE WHEN tipo_persona = 'N' OR tipo_persona IS NULL THEN 1 END) as normales
            ")
            ->groupBy('grupo')
            ->orderBy('grupo', 'desc')
            ->get();
    }

    /** Ranking de “atendidos por” */
    public function topAtendidos(array $filters)
    {
        $ids = $this->estadoIds();
        $idAtendido = $ids['atendido'];

        return $this->base($filters)
            ->where('estado_id', $idAtendido)
            ->selectRaw('atendido_por, COUNT(*) as cantidad')
            ->groupBy('atendido_por')
            ->orderByDesc('cantidad')
            ->with('atendidoPor:id,name')
            ->get();
    }
}