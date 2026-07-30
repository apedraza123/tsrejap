<?php

namespace App\Events;

use App\Models\Ficha;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class FichaEstadoCambiado implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ficha $ficha) {}

    public function broadcastOn()
    {
        return new Channel('fichas');
    }

    public function broadcastAs()
    {
        return 'ficha.estado.cambiado';
    }

    public function broadcastWith()
{
    $this->ficha->loadMissing(['estado', 'atendidoPor', 'operadorAsignado', 'persona']);

    return [
        'id'                   => $this->ficha->id,
        'estado_id'            => $this->ficha->estado_id,
        'estado'               => $this->ficha->estado->nombre ?? 'Pendiente',
        'badge_class'          => $this->badgeClass($this->ficha->estado->nombre ?? ''),
        'nombre'               => trim(($this->ficha->persona->nombre ?? '').' '.($this->ficha->persona->apellido_paterno ?? '')),
        'ci'                   => $this->ficha->persona->ci ?? '',
        'fecha'                => \Carbon\Carbon::parse($this->ficha->fecha_reserva)->format('d/m/Y'),
        'verify_code'          => $this->ficha->verify_code,
        'tipo_persona'         => $this->ficha->tipo_persona, // FUNDAMENTAL PARA EL ORDEN
        'codigo_completo'      => $this->ficha->codigo_completo,
        'numero_ficha'         => $this->ficha->numero_ficha,
        'es_preferencial'      => in_array($this->ficha->tipo_persona, ['M', 'D', 'A']),
        'operador_asignado_id' => $this->ficha->operador_asignado_id,
        'asignado_a'           => $this->ficha->operadorAsignado->name ?? null,
    ];
}

    private function badgeClass(string $nombre): string
    {
        $n = mb_strtolower(trim($nombre), 'UTF-8');
        return match ($n) {
            'atendido'             => 'atendido',
            'pendiente'            => 'pendiente',
            'revisión', 'revision' => 'revision',
            'observado'            => 'observado',
            'cancelado'            => 'cancelado',
            default                => 'pendiente',
        };
    }
}