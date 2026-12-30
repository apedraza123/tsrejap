<?php

namespace App\Models;

use App\Services\DayPolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Ficha extends Model
{
    use HasFactory;

    protected $appends = ['codigo_completo', 'reporte_ficha'];

    protected $fillable = [
        'sucursal_id',
        'numero_ficha',
        'tipo_persona',
        'tipo_persona_id',
        'persona_id',
        'fecha_reserva',
        'hora_atencion',
        'fecha_entrega',
        'servicio_id',
        'horario_id',
        'estado_id',
        'atendido_por',
        'atendido_en',
        'operador_asignado_id',
        'verify_code',
        'codigo_apostilla',
        'fecha_emision_apostilla',
        'ip_address',
        'user_agent',
        'created_from',
    ];

    protected $casts = [
        'sucursal_id'             => 'integer',
        'fecha_reserva'           => 'date',
        'fecha_entrega'           => 'date',
        'atendido_en'             => 'datetime',
        'numero_ficha'            => 'integer',
        'tipo_persona_id'         => 'integer',
        'persona_id'              => 'integer',
        'servicio_id'             => 'integer',
        'horario_id'              => 'integer',
        'estado_id'               => 'integer',
        'atendido_por'            => 'integer',
        'operador_asignado_id'    => 'integer',
        'verify_code'             => 'string',
        'fecha_emision_apostilla' => 'datetime',
        'ip_address'              => 'string',
        'user_agent'              => 'string',
        'created_from'            => 'string',
    ];

    protected $with = ['persona', 'estado', 'servicio'];

    public function getCodigoCompletoAttribute(): string
    {
        if ($this->relationLoaded('tipoPersona') && $this->tipoPersona) {
            return $this->tipoPersona->sigla . '-' . $this->numero_ficha;
        }

        return ($this->tipo_persona ?: 'G') . '-' . $this->numero_ficha;
    }

    public function getReporteFichaAttribute(): string
    {
        return $this->codigo_completo . '.';
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Persona::class);
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(Estado::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function horario(): BelongsTo
    {
        return $this->belongsTo(Horario::class, 'horario_id');
    }

    public function atendidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'atendido_por');
    }

    public function operadorAsignado(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operador_asignado_id');
    }

    public function tipoPersona(): BelongsTo
    {
        return $this->belongsTo(TipoPersona::class, 'tipo_persona_id');
    }

    public function requisitos(): BelongsToMany
    {
        return $this->belongsToMany(Requisito::class, 'ficha_requisito')
            ->withPivot('cumplido')
            ->withTimestamps();
    }

    protected static function booted(): void
    {
        static::creating(function (Ficha $ficha) {
            if (empty($ficha->verify_code)) {
                $ficha->verify_code = static::generateUniqueVerifyCode();
            }
        });

        static::updating(function (Ficha $ficha) {
            if ($ficha->isDirty('verify_code')) {
                $original = $ficha->getOriginal('verify_code');
                if (! empty($original)) {
                    $ficha->verify_code = $original;
                }
            }
        });

        static::saved(fn (Ficha $f) => DayPolicy::flushCache(
            $f->sucursal_id,
            $f->fecha_reserva?->toDateString()
        ));

        static::deleted(fn (Ficha $f) => DayPolicy::flushCache(
            $f->sucursal_id,
            $f->fecha_reserva?->toDateString()
        ));
    }

    protected static function generateUniqueVerifyCode(int $len = 10): string
    {
        do {
            $code = strtoupper(Str::random($len));
        } while (static::where('verify_code', $code)->exists());

        return $code;
    }

    public function scopeDelDia($query, $fecha = null)
    {
        $fechaStr = $fecha ? \Carbon\Carbon::parse($fecha)->toDateString() : now()->toDateString();

        return $query->where('fecha_reserva', $fechaStr);
    }

    public function scopeRangoFechas($query, $desde = null, $hasta = null)
    {
        return $query
            ->when($desde, fn ($q) => $q->where('fecha_reserva', '>=', \Carbon\Carbon::parse($desde)->toDateString()))
            ->when($hasta, fn ($q) => $q->where('fecha_reserva', '<=', \Carbon\Carbon::parse($hasta)->toDateString()));
    }

    public function scopeFiltros($query, array $f = [])
    {
        return $query
            ->rangoFechas($f['fecha_desde'] ?? null, $f['fecha_hasta'] ?? null)
            ->when(! empty($f['sucursal_id']),  fn ($q) => $q->where('sucursal_id',  $f['sucursal_id']))
            ->when(! empty($f['estado_id']),    fn ($q) => $q->where('estado_id',    $f['estado_id']))
            ->when(! empty($f['servicio_id']),  fn ($q) => $q->where('servicio_id',  $f['servicio_id']))
            ->when(! empty($f['atendido_por']), fn ($q) => $q->where('atendido_por', $f['atendido_por']));
    }
}
