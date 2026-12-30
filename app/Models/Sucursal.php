<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\DayPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sucursal extends Model
{
    use HasFactory;

    public const CODIGO_DEFAULT = 'CBBA-CENTRAL';

    protected $table = 'sucursales';

    protected $fillable = [
        'codigo',
        'nombre',
        'departamento',
        'direccion',
        'timezone',
        'hora_apertura_reserva',
        'hora_cierre_reserva',
        'dias_habiles_visibles',
        'ratio_preferencial',
        'activo',
    ];

    protected $casts = [
        'dias_habiles_visibles' => 'integer',
        'ratio_preferencial'    => 'integer',
        'activo'                => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $s) => DayPolicy::flushCache($s->id));
        static::deleted(fn (self $s) => DayPolicy::flushCache($s->id));
    }

    public function capacidades(): HasMany
    {
        return $this->hasMany(Capacidad::class, 'sucursal_id');
    }

    public function bloqueos(): HasMany
    {
        return $this->hasMany(Bloqueo::class, 'sucursal_id');
    }

    public function fichas(): HasMany
    {
        return $this->hasMany(Ficha::class, 'sucursal_id');
    }

    public function preReservas(): HasMany
    {
        return $this->hasMany(PreReserva::class, 'sucursal_id');
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'sucursal_id');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Obtiene la sucursal por defecto del sistema (Cochabamba) o la primera activa.
     */
    public static function porDefecto(): self
    {
        return static::query()
            ->where('codigo', self::CODIGO_DEFAULT)
            ->first()
            ?? static::activas()->orderBy('id')->first()
            ?? static::query()->orderBy('id')->firstOrFail();
    }
}
