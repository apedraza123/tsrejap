<?php
// app/Models/EventoCalendario.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User; // 👈 importa User

class EventoCalendario extends Model
{
    protected $table = 'eventos_calendario';

    protected $fillable = [
        'fecha',
        'tipo',        // 'bloqueo' | 'desbloqueo' | 'feriado'
        'usuario_id',
        'motivo',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    // scope útil para “último evento gana” solo entre bloqueo/desbloqueo
    public function scopeOverrides($query)
    {
        return $query->whereIn('tipo', ['bloqueo', 'desbloqueo']);
    }

    /**
     * Estado manual final de una fecha:
     *   - 'bloqueo'  => bloqueado por excepción
     *   - 'desbloqueo' => desbloqueado por excepción
     *   - null => sin override manual (aplica regla base: horario/feriado)
     */
    public static function estadoManual($fecha)
    {
        $evento = self::overrides()
            ->whereDate('fecha', $fecha)
            ->latest('created_at') // o ->latest('id')
            ->first();

        return $evento?->tipo; // 'bloqueo' | 'desbloqueo' | null
    }
}