<?php

namespace App\Services;

use App\Models\Ficha;
use App\Models\Estado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

class FichaService
{
    /** ids por nombre normalizado */
    private function estadoIds(): array
    {
        $map = Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id','n');
        return [
            'pendiente' => (int)($map['pendiente'] ?? 0),
            'atendido'  => (int)($map['atendido']  ?? 0),
        ];
    }

    /** ==== ADMIN OPTIMIZADO ==== */
   /** ==== ADMIN OPTIMIZADO CON PRIORIDADES DINÁMICAS ==== */
    private function baseAdmin(array $f): Builder
    {
        return Ficha::with(['persona', 'estado', 'servicio', 'atendidoPor', 'operadorAsignado', 'tipoPersona'])
            // Hacemos un JOIN con la tabla de configuración para obtener el nivel de prioridad
            ->leftJoin('tipos_personas', 'fichas.tipo_persona', '=', 'tipos_personas.sigla')
            ->select('fichas.*') // Evitamos colisión de IDs
            ->when(!empty($f['fecha_desde']),  fn($q)=>$q->whereDate('fecha_reserva','>=',$f['fecha_desde']))
            ->when(!empty($f['fecha_hasta']),  fn($q)=>$q->whereDate('fecha_reserva','<=',$f['fecha_hasta']))
            ->when(!empty($f['estado_id']),    fn($q)=>$q->where('estado_id',   $f['estado_id']))
            ->when(!empty($f['servicio_id']),  fn($q)=>$q->where('servicio_id', $f['servicio_id']))
            ->when(!empty($f['atendido_por']), fn($q)=>$q->where('atendido_por',$f['atendido_por']))
            // El filtro por tipo_persona ahora puede ser por sigla o por ID si lo prefieres
            ->when(!empty($f['tipo_persona']), fn($q)=>$q->where('fichas.tipo_persona',$f['tipo_persona']))
            ->when(!empty($f['verify_code']),  fn($q)=>$q->where('verify_code','like','%'.trim($f['verify_code']).'%'))
            ->when(!empty($f['ci']), function($q) use($f){
                $ci = trim($f['ci']);
                $q->whereHas('persona', function($p) use($ci){
                    $p->where('ci','like',"%{$ci}%")
                      ->orWhereRaw("CONCAT(ci,' - ',COALESCE(ci_ext,'')) LIKE ?",["%{$ci}%"]);
                });
            });
    }

   public function paginateAdmin(array $filters, int $perPage=50) 
    {
        return $this->baseAdmin($filters)
            // 1. Lo más nuevo por fecha
            ->orderBy('fecha_reserva', 'desc')
            // 2. ORDEN DINÁMICO: Según el nivel de prioridad configurado en la DB (1 es más urgente)
            ->orderBy('tipos_personas.prioridad', 'asc')
            // 3. Por número de ficha correlativo
            ->orderBy('numero_ficha', 'asc')
            ->paginate($perPage)->withQueryString();
    }
    public function rowsForCsv(array $filters)
    {
        return $this->baseAdmin($filters)
            ->orderBy('fecha_reserva','desc')->orderBy('numero_ficha')
            ->get();
    }

   /** ==== OPERADOR (HOY): mis atendidas o pendientes ==== */
    public function paginateOperadorHoy(array $filters, int $perPage=20)
    {
        $hoy          = now()->toDateString();
        $uid          = Auth::id();
        $idPendiente  = $this->estadoIds()['pendiente'];

        return Ficha::with(['persona','estado','servicio','atendidoPor', 'tipoPersona'])
            // REGRELA DE ORO: JOIN dinámico para respetar prioridades de la DB
            ->leftJoin('tipos_personas', 'fichas.tipo_persona', '=', 'tipos_personas.sigla')
            ->select('fichas.*')
            ->whereDate('fecha_reserva', $hoy)
            ->when(!empty($filters['estado_id']),   fn($q)=>$q->where('estado_id',   $filters['estado_id']))
            ->when(!empty($filters['servicio_id']), fn($q)=>$q->where('servicio_id', $filters['servicio_id']))
            ->when(!empty($filters['verify_code']), fn($q)=>$q->where('verify_code','like','%'.trim($filters['verify_code']).'%'))
            ->when(!empty($filters['ci']), function($q) use($filters){
                $ci = trim($filters['ci']);
                $q->whereHas('persona', function($p) use($ci){
                    $p->where('ci','like',"%{$ci}%")
                      ->orWhereRaw("CONCAT(ci,' - ',COALESCE(ci_ext,'')) LIKE ?",["%{$ci}%"])
                      ->orWhereRaw("CONCAT(ci,' ', COALESCE(ci_ext,'')) LIKE ?",["%{$ci}%"]);
                });
            })
            ->where(function($q) use ($uid, $idPendiente){
                $q->where('atendido_por', $uid)
                  ->orWhere('estado_id', $idPendiente);
            })
            // 1. ORDEN DINÁMICO: Primero los de mayor prioridad (1, 2, 3...)
            ->orderBy('tipos_personas.prioridad', 'asc')
            // 2. Por número de ficha correlativo
            ->orderBy('numero_ficha', 'asc')
            ->paginate($perPage)->withQueryString();
    }

    public function rowsForCsvOperadorHoy(array $filters)
    {
        $hoy          = now()->toDateString();
        $uid          = Auth::id();
        $idPendiente  = $this->estadoIds()['pendiente'];

        return Ficha::with([
        'persona.tipoDocumento',
        'estado',
        'servicio',
        'atendidoPor',
        'tipoPersona'
        ])
            ->whereDate('fecha_reserva', $hoy)
            ->when(!empty($filters['estado_id']),   fn($q)=>$q->where('estado_id',   $filters['estado_id']))
            ->when(!empty($filters['servicio_id']), fn($q)=>$q->where('servicio_id', $filters['servicio_id']))
             // NUEVO
        ->when(!empty($filters['verify_code']), fn($q)=>$q->where('verify_code','like','%'.trim($filters['verify_code']).'%'))
        ->when(!empty($filters['ci']), function($q) use($filters){
            $ci = trim($filters['ci']);
            $q->whereHas('persona', function($p) use($ci){
                $p->where('ci','like',"%{$ci}%")
                  ->orWhereRaw("CONCAT(ci,' - ',COALESCE(ci_ext,'')) LIKE ?",["%{$ci}%"])
                  ->orWhereRaw("CONCAT(ci,' ', COALESCE(ci_ext,'')) LIKE ?",["%{$ci}%"]);
            });
        })
        ->where(function($q) use ($uid, $idPendiente){
            $q->where('atendido_por', $uid)
              ->orWhere('estado_id', $idPendiente);
        })
        ->orderBy('numero_ficha')
        ->get();
}
}