<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtpAuditoria extends Model
{
    /**
     * Resultados posibles de la auditoría OTP.
     */
    public const VALIDO    = 'VALIDO';
    public const INVALIDO  = 'INVALIDO';
    public const EXPIRADO  = 'EXPIRADO';
    public const BLOQUEADO = 'BLOQUEADO';
    public const REENVIADO = 'REENVIADO';

    /**
     * Asignación masiva.
     */
    protected $fillable = [
        'pre_reserva_id',
        'resultado',
        'motivo',
        'numero_intento',
        'ip_address',
        'device_fingerprint',
        'user_agent',
    ];

    protected $casts = [
        'pre_reserva_id' => 'integer',
        'numero_intento' => 'integer',
    ];

    /**
     * Relación con la pre-reserva (nullable si la pre-reserva expirada fue depurada).
     */
    public function preReserva(): BelongsTo
    {
        return $this->belongsTo(PreReserva::class, 'pre_reserva_id');
    }
}