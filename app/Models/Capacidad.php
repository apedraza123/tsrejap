<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\DayPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Capacidad extends Model
{
    use HasFactory;

    protected $table = 'capacidades';

    protected $fillable = [
        'sucursal_id',
        'procedimiento_id',
        'dia_semana',
        'fecha_especifica',
        'hora_inicio',
        'hora_fin',
        'cupo_maximo',
        'activo',
    ];

    protected $casts = [
        'sucursal_id'      => 'integer',
        'procedimiento_id' => 'integer',
        'dia_semana'       => 'integer',
        'fecha_especifica' => 'date',
        'cupo_maximo'      => 'integer',
        'activo'           => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $c) => DayPolicy::flushCache(
            $c->sucursal_id,
            $c->fecha_especifica?->toDateString()
        ));
        static::deleted(fn (self $c) => DayPolicy::flushCache(
            $c->sucursal_id,
            $c->fecha_especifica?->toDateString()
        ));
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function procedimiento(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'procedimiento_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
