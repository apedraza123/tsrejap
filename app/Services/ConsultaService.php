<?php

namespace App\Services;

use App\Models\Ficha;
use App\Models\Persona;
use Illuminate\Support\Facades\URL;

class ConsultaService
{
    /**
     * Alias de compatibilidad para Admin\ConsultaController.
     */
    public function buscarPorCI(string $ci, ?string $ci_ext = null): array
    {
        return $this->buscarPorDocumento($ci, $ci_ext);
    }

    public function buscarPorDocumento(string $documento, ?string $ci_ext = null): array
    {
        $documentoLimpiado = str_replace(' ', '', strtoupper(trim($documento)));

        $q = Persona::with('tipoDocumento')
            ->whereRaw("REPLACE(UPPER(ci), ' ', '') = ?", [$documentoLimpiado]);

        if (! empty($ci_ext)) {
            $extLimpiada = str_replace(' ', '', strtoupper(trim($ci_ext)));
            $q->whereRaw("REPLACE(UPPER(COALESCE(ci_ext,'')), ' ', '') = ?", [$extLimpiada]);
        }

        $persona = $q->first();

        if (! $persona) {
            return [
                'success' => false,
                'message' => 'No se encontró ninguna reserva con el documento proporcionado.',
            ];
        }

        $ficha = Ficha::with(['servicio', 'estado', 'tipoPersona', 'sucursal'])
            ->where('persona_id', $persona->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $ficha) {
            return [
                'success' => false,
                'message' => 'El documento existe, pero no tiene ninguna ficha registrada.',
            ];
        }

        $estado              = optional($ficha->estado)->nombre ?? 'Pendiente';
        $servicioNombre      = optional($ficha->servicio)->nombre ?? '';
        $sigla               = $ficha->tipoPersona->sigla ?? $ficha->tipo_persona ?? 'G';
        $numeroFichaCompleto = $ficha->codigo_completo ?? ($sigla . '-' . $ficha->numero_ficha);
        $fechaStr            = optional($ficha->fecha_reserva)->format('Y-m-d');

        $pdfUrl = mb_strtolower(trim($estado), 'UTF-8') === 'pendiente'
            ? URL::temporarySignedRoute(
                'reserva.pdf',
                now()->addMinutes(30),
                [
                    'ficha'  => $ficha->id,
                    'ci'     => $persona->ci,
                    'numero' => $numeroFichaCompleto,
                    'fecha'  => $fechaStr,
                ]
            )
            : null;

        // No se exponen IDs internos, codigo_apostilla ni verify_code en el payload público
        return [
            'success' => true,
            'persona' => [
                'nombre'           => $persona->nombre,
                'apellido_paterno' => $persona->apellido_paterno,
                'apellido_materno' => $persona->apellido_materno,
                'ci'               => $persona->ci,
                'ci_ext'           => $persona->ci_ext,
                'tipo_documento'   => $persona->tipoDocumento->sigla ?? 'CI',
            ],
            'ficha' => [
                'numero_ficha'  => $numeroFichaCompleto,
                'fecha_reserva' => $fechaStr,
                'hora_atencion' => $ficha->hora_atencion ? substr((string) $ficha->hora_atencion, 0, 5) : null,
                'servicio'      => $servicioNombre,
                'sucursal'      => $ficha->sucursal?->nombre ?? 'Oficina Central Cochabamba',
                'departamento'  => $ficha->sucursal?->departamento ?? 'Cochabamba',
                'pdf_url'       => $pdfUrl,
            ],
            'estado' => $estado,
        ];
    }
}
