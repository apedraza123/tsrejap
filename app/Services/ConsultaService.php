<?php

namespace App\Services;

use App\Models\Persona;
use App\Models\Ficha;

class ConsultaService
{
    public function buscarPorDocumento(string $documento, ?string $ci_ext = null): array
    {
        // 1. Limpieza extrema: Quitamos espacios intermedios y pasamos a mayúsculas
        $documentoLimpiado = str_replace(' ', '', strtoupper(trim($documento)));
        
        // 2. Búsqueda tolerante: Comparamos limpiando también la BD
        //  Añadimos 'with(tipoDocumento)' para traer el nombre (Pasaporte, CI, etc.)
        $q = Persona::with('tipoDocumento')->whereRaw("REPLACE(UPPER(ci), ' ', '') = ?", [$documentoLimpiado]);

        if (!empty($ci_ext)) {
            $extLimpiada = str_replace(' ', '', strtoupper(trim($ci_ext)));
            $q->whereRaw("REPLACE(UPPER(COALESCE(ci_ext,'')), ' ', '') = ?", [$extLimpiada]);
        }

        $persona = $q->first();

        if (!$persona) {
            return [
                'success' => false,
                'message' => 'No se encontró ninguna reserva con el documento proporcionado.',
            ];
        }

        // 3. Buscar la ficha más reciente de esa persona
        $ficha = Ficha::with(['servicio', 'estado', 'tipoPersona'])
            ->where('persona_id', $persona->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$ficha) {
            return [
                'success' => false,
                'message' => 'El documento existe, pero no tiene ninguna ficha registrada.',
            ];
        }

        $estado         = optional($ficha->estado)->nombre ?? 'Pendiente';
        $servicioNombre = optional($ficha->servicio)->nombre ?? '';

        $sigla = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';
        $numeroFichaCompleto = $ficha->codigo_completo ?? ($sigla . '-' . $ficha->numero_ficha);

        // 4. Retornar los datos limpios para el JSON
        return [
            'success' => true,
            'persona' => [
                'nombre'           => $persona->nombre,
                'apellido_paterno' => $persona->apellido_paterno,
                'apellido_materno' => $persona->apellido_materno,
                'ci'               => $persona->ci,
                'ci_ext'           => $persona->ci_ext,
                
                // Traemos la sigla desde la base de datos
                'tipo_documento'   => $persona->tipoDocumento->sigla ?? 'CI',
            ],
            'ficha' => [
                'id'               => $ficha->id,
                'numero_ficha'     => $numeroFichaCompleto, 
                'fecha_reserva'    => $ficha->fecha_reserva,
                'servicio'         => $servicioNombre,
                'codigo_apostilla' => $ficha->codigo_apostilla,
                'verify_code'      => $ficha->verify_code,
            ],
            'estado' => $estado,
        ];
    }
}