<?php

namespace App\Events;

use App\Models\Ficha;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class FichaCreada implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ficha $ficha) {}

    public function broadcastOn()
    {
        return new Channel('fichas'); // el mismo canal global
    }

    public function broadcastAs()
    {
        return 'ficha.creada';
    }

    public function broadcastWith()
    {
        $this->ficha->loadMissing(['persona','estado']);

        $ci = (string)($this->ficha->persona->ci ?? '');
        if (!empty($this->ficha->persona?->ci_ext)) {
            $ci .= ' - '.$this->ficha->persona->ci_ext;
        }

        $nombre = trim(
            ($this->ficha->persona->nombre ?? '').' '.
            ($this->ficha->persona->apellido_paterno ?? '').' '.
            ($this->ficha->persona->apellido_materno ?? '')
        );

       return [
        'id'           => $this->ficha->id,
        'numero_ficha' => $this->ficha->numero_ficha,
        'tipo_persona' => $this->ficha->tipo_persona,    // <--- NUEVO
        'codigo_completo' => $this->ficha->codigo_completo, // <--- NUEVO (M1, A1, etc.)
        'nombre'       => $nombre,
        'ci'           => $ci,
        'fecha'        => optional($this->ficha->fecha_reserva)->format('d/m/Y') ?? '',
        'estado_id'    => $this->ficha->estado_id,
        'estado'       => $this->ficha->estado->nombre ?? 'Pendiente',
        'badge_class'  => $this->badgeClass($this->ficha->estado->nombre ?? 'pendiente'),
        'verify_code'  => $this->ficha->verify_code,
        'verify_url'   => $this->ficha->verify_code ? route('verificar.show', $this->ficha->verify_code) : null,
        'update_url'   => route('fichas.update', $this->ficha->id),
    ];
}

    private function badgeClass(string $nombre): string
    {
        $n = mb_strtolower(trim($nombre), 'UTF-8');
        return match ($n) {
            'atendido'  => 'atendido',
            'pendiente' => 'pendiente',
            'observado' => 'observado',
            'cancelado' => 'cancelado',
            default     => 'pendiente',
        };
    }
}
