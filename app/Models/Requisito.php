<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Requisito extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'activo',
        'servicio_id',
    ];

    protected $casts = [
        'activo'      => 'boolean',
        'servicio_id' => 'integer',
    ];

    /**
     * Relación 1:N opcional/histórica por columna `requisitos.servicio_id`.
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    /**
     * Relación N:M real usada por los trámites (`servicio_requisito`).
     */
    public function servicios(): BelongsToMany
    {
        return $this->belongsToMany(Servicio::class, 'servicio_requisito')
            ->withTimestamps();
    }

    public function fichas(): BelongsToMany
    {
        return $this->belongsToMany(Ficha::class, 'ficha_requisito')
            ->withPivot('cumplido')
            ->withTimestamps();
    }
}
