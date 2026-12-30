<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\DayPolicy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bloqueo extends Model
{
    use HasFactory;

    public const TIPO_FERIADO      = 'FERIADO';
    public const TIPO_BLOQUEO      = 'BLOQUEO';
    public const TIPO_HABILITACION = 'HABILITACION';

    protected $table = 'bloqueos';

    protected $fillable = [
        'sucursal_id',
        'procedimiento_id',
        'tipo',
        'fecha_inicio',
        'fecha_fin',
        'hora_inicio',
        'hora_fin',
        'recurrente_anual',
        'dia_mes',
        'motivo',
        'usuario_id',
        'activo',
    ];

    protected $casts = [
        'sucursal_id'      => 'integer',
        'procedimiento_id' => 'integer',
        'fecha_inicio'     => 'date',
        'fecha_fin'        => 'date',
        'recurrente_anual' => 'boolean',
        'usuario_id'       => 'integer',
        'activo'           => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $bloqueo) {
            if (empty($bloqueo->fecha_fin) && ! empty($bloqueo->fecha_inicio)) {
                $bloqueo->fecha_fin = $bloqueo->fecha_inicio;
            }

            if ($bloqueo->recurrente_anual && ! empty($bloqueo->fecha_inicio)) {
                $bloqueo->dia_mes = Carbon::parse($bloqueo->fecha_inicio)->format('m-d');
            } elseif (! $bloqueo->recurrente_anual) {
                $bloqueo->dia_mes = null;
            }
        });

        static::saved(fn (self $b) => DayPolicy::flushCache($b->sucursal_id));
        static::deleted(fn (self $b) => DayPolicy::flushCache($b->sucursal_id));
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function procedimiento(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'procedimiento_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Filtra bloqueos/feriados/habilitaciones vigentes para una fecha, sucursal y procedimiento opcional.
     */
    public function scopeVigentesPara(
        Builder $query,
        Carbon $fecha,
        int $sucursalId,
        ?int $procedimientoId = null
    ): Builder {
        $fechaStr = $fecha->toDateString();
        $diaMes   = $fecha->format('m-d');

        return $query
            ->activos()
            ->where(function (Builder $q) use ($sucursalId) {
                $q->whereNull('sucursal_id')
                  ->orWhere('sucursal_id', $sucursalId);
            })
            ->where(function (Builder $q) use ($procedimientoId) {
                if ($procedimientoId === null) {
                    $q->whereNull('procedimiento_id');
                } else {
                    $q->whereNull('procedimiento_id')
                      ->orWhere('procedimiento_id', $procedimientoId);
                }
            })
            ->where(function (Builder $q) use ($fechaStr, $diaMes) {
                $q->where(function (Builder $fijo) use ($fechaStr) {
                    $fijo->where('recurrente_anual', false)
                         ->where('fecha_inicio', '<=', $fechaStr)
                         ->where('fecha_fin', '>=', $fechaStr);
                })->orWhere(function (Builder $anual) use ($diaMes) {
                    $anual->where('recurrente_anual', true)
                          ->where('dia_mes', $diaMes);
                });
            });
    }
}
