<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelarFichasVencidas extends Command
{
    /**
     * Nombre y firma del comando.
     *
     * @var string
     */
    protected $signature = 'fichas:cancelar-vencidas';

    /**
     * Descripción del comando.
     *
     * @var string
     */
    protected $description = 'Cancela automáticamente las fichas en estado Pendiente cuya fecha de reserva ya pasó.';

    /**
     * Ejecuta el comando.
     */
    public function handle()
    {
        // Obtener ID de estados
        $canceladoId = DB::table('estados')->where('nombre', 'Cancelado')->value('id');
        $pendienteId = DB::table('estados')->where('nombre', 'Pendiente')->value('id');

        if (!$canceladoId || !$pendienteId) {
            $this->error('No se encontraron los estados "Cancelado" o "Pendiente".');
            return;
        }

        // Actualizar fichas cuya fecha ya pasó
        $affected = DB::table('fichas')
            ->where('estado_id', $pendienteId)
            ->whereDate('fecha_reserva', '<', now()->toDateString())
            ->update([
                'estado_id' => $canceladoId,
                'updated_at' => now()
            ]);

        $this->info("✅ Fichas actualizadas: {$affected}");
    }
}
