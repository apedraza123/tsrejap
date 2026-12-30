<?php

namespace App\Models;

use App\Services\DayPolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Servicio extends Model
{
    use HasFactory;

    /**
     * ID histórico de Apostillado (mantenido por compatibilidad con Fase 4 pendiente).
     */
    public const ID_APOSTILLADO = 1;

    protected $table = 'servicios';

    protected $fillable = [
        'nombre',
        'codigo',
        'activo',
        'descripcion',
        'requiere_codigo_externo',
        'vigencia_codigo_horas',
        'hora_limite_codigo',
        'codigo_min_len',
        'codigo_max_len',
        'minutos_por_ficha',
        'dias_entrega',
    ];

    protected $casts = [
        'activo'                  => 'boolean',
        'requiere_codigo_externo' => 'boolean',
        'vigencia_codigo_horas'   => 'integer',
        'codigo_min_len'          => 'integer',
        'codigo_max_len'          => 'integer',
        'minutos_por_ficha'       => 'integer',
        'dias_entrega'            => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($servicio) {
            if (empty($servicio->codigo)) {
                $codigoBase = Str::slug($servicio->nombre, '_');
                $servicio->codigo = strtoupper($codigoBase . '_' . Str::random(6));
            }
        });

        static::saved(fn () => DayPolicy::flushCache());
        static::deleted(fn () => DayPolicy::flushCache());
    }

    public function requisitos(): BelongsToMany
    {
        return $this->belongsToMany(Requisito::class, 'servicio_requisito')->withTimestamps();
    }

    /**
     * Relación corregida: un servicio/procedimiento tiene muchas fichas.
     */
    public function fichas(): HasMany
    {
        return $this->hasMany(Ficha::class, 'servicio_id');
    }

    public function preReservas(): HasMany
    {
        return $this->hasMany(PreReserva::class, 'servicio_id');
    }

    public function capacidades(): HasMany
    {
        return $this->hasMany(Capacidad::class, 'procedimiento_id');
    }

    public function bloqueos(): HasMany
    {
        return $this->hasMany(Bloqueo::class, 'procedimiento_id');
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function deactivate(): void
    {
        $this->update(['activo' => false]);
    }

    public function activate(): void
    {
        $this->update(['activo' => true]);
    }
}
