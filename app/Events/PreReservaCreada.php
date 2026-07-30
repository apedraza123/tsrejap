<?php

namespace App\Events;

use App\Models\PreReserva;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Evento disparado inmediatamente después de crear una Pre-Reserva.
 * Transporta los datos necesarios para procesos secundarios como el envío de correos.
 */
class PreReservaCreada
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * El modelo de la pre-reserva recién creada.
     */
    public PreReserva $preReserva;

    /**
     * El código OTP en plano para ser enviado (ej: vía email).
     */
    public string $codigoPlano;

    /**
     * Create a new event instance.
     *
     * @param PreReserva $preReserva Modelo de la pre-reserva.
     * @param string $codigoPlano Código OTP sin hashear ✅.
     */
    public function __construct(PreReserva $preReserva, string $codigoPlano)
    {
        $this->preReserva = $preReserva;
        $this->codigoPlano = $codigoPlano;
    }
}