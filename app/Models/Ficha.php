<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Ficha extends Model
{
    use HasFactory;

    protected $appends = ['codigo_completo', 'reporte_ficha'];

  protected $fillable = [
    'numero_ficha',
    'tipo_persona',
    'persona_id',
    'fecha_reserva',
    'fecha_entrega',
    'servicio_id',
    'estado_id',
    'atendido_por',
    'atendido_en',
    'operador_asignado_id',
    'verify_code',
    // --- NUEVOS CAMPOS ---
    'codigo_apostilla',
    'fecha_emision_apostilla',
];

protected $casts = [
    'fecha_reserva' => 'date',
    'fecha_entrega' => 'date',
    'atendido_en'   => 'datetime',
    'numero_ficha'  => 'integer',
    'persona_id'    => 'integer',
    'servicio_id'   => 'integer',
    'estado_id'     => 'integer',
    'atendido_por'  => 'integer',
    'verify_code'   => 'string',
    // --- NUEVO CAST ---
    'fecha_emision_apostilla' => 'datetime', 
];

    // Carga automática de relaciones para optimizar consultas
    protected $with = ['persona','estado','servicio'];

    // ==========================================
    // ACCESSORS (NUEVO: Para mostrar M1, A2, etc.)
    // ==========================================
    
    /**
     * Obtiene el código completo de la ficha (Prefijo + Número)
     * Uso: $ficha->codigo_completo
     */
      

    public function getCodigoCompletoAttribute()
    {
        // CASO 1: Si tenemos la relación con la tabla de tipos (Lo ideal)
        if ($this->tipoPersona) {
            $sigla = $this->tipoPersona->sigla;
            // AHORA SIEMPRE CONCATENAMOS: G-1, A-1, M-1
            // Agregué un guion "-" para que se vea más ordenado (G-1 en vez de G1)
            return $sigla . '-' . $this->numero_ficha;
        }

        // CASO 2: Respaldo (Si por alguna razón fallara la relación)
        // Usamos la columna antigua 'tipo_persona'
        return $this->tipo_persona . '-' . $this->numero_ficha;
    }

     public function getReporteFichaAttribute()
    {
        return $this->codigo_completo . ".";
    }
    // ==========================================
    // RELACIONES
    // ==========================================
    public function persona()     { return $this->belongsTo(Persona::class); }
    public function estado()      { return $this->belongsTo(Estado::class); }
    public function servicio()    { return $this->belongsTo(Servicio::class); }
    public function atendidoPor() { return $this->belongsTo(User::class, 'atendido_por'); }

    public function operadorAsignado()
    {
        return $this->belongsTo(User::class, 'operador_asignado_id');
    }

    // ==========================================
    // HOOKS (Verify Code Logic)
    // ==========================================
    protected static function booted()
    {
        static::creating(function (Ficha $ficha) {
            if (empty($ficha->verify_code)) {
                $ficha->verify_code = static::generateUniqueVerifyCode();
            }
        });

        static::updating(function (Ficha $ficha) {
            if ($ficha->isDirty('verify_code')) {
                $original = $ficha->getOriginal('verify_code');
                if (!empty($original)) {
                    $ficha->verify_code = $original; // No permite cambiarlo si ya existía
                }
            }
        });
    }

    protected static function generateUniqueVerifyCode(int $len = 10): string
    {
        do {
            $code = strtoupper(Str::random($len));
        } while (static::where('verify_code', $code)->exists());

        return $code;
    }

    // ==========================================
    // SCOPES
    // ==========================================
    public function scopeDelDia($query, $fecha = null)
    {
        $fecha = $fecha ? \Carbon\Carbon::parse($fecha) : now();
        return $query->whereDate('fecha_reserva', $fecha->toDateString());
    }

    public function scopeRangoFechas($query, $desde = null, $hasta = null)
    {
        return $query
            ->when($desde, fn($q) => $q->whereDate('fecha_reserva', '>=', $desde))
            ->when($hasta, fn($q) => $q->whereDate('fecha_reserva', '<=', $hasta));
    }

    public function scopeFiltros($query, array $f = [])
    {
        return $query
            ->rangoFechas($f['fecha_desde'] ?? null, $f['fecha_hasta'] ?? null)
            ->when(!empty($f['estado_id']),    fn($q) => $q->where('estado_id',    $f['estado_id']))
            ->when(!empty($f['servicio_id']),  fn($q) => $q->where('servicio_id',  $f['servicio_id']))
            ->when(!empty($f['atendido_por']), fn($q) => $q->where('atendido_por', $f['atendido_por']));
    }
    public function tipoPersona()
{
    return $this->belongsTo(TipoPersona::class, 'tipo_persona_id');
}


    
}