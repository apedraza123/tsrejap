<?php

namespace App\Services;

use App\Models\Ficha;
use App\Models\Persona;
use App\Models\TipoDocumento;
use Illuminate\Support\Facades\URL;

class ConsultaService
{
    /**
     * Alias de compatibilidad para Admin\ConsultaController.
     */
    public function buscarPorCI(
        string $ci,
        ?string $ci_ext = null,
        ?int $tipoDocumentoId = null,
        ?string $tipoDocumento = null,
        bool $incluirMetaAdmin = false
    ): array {
        return $this->buscarPorDocumento($ci, $ci_ext, $tipoDocumentoId, $tipoDocumento, $incluirMetaAdmin);
    }

    public function buscarPorDocumento(
        string $documento,
        ?string $ci_ext = null,
        ?int $tipoDocumentoId = null,
        ?string $tipoDocumento = null,
        bool $incluirMetaAdmin = false
    ): array {
        $tipoDoc = $this->resolverTipoDocumento($tipoDocumentoId, $tipoDocumento);

        if (! $tipoDoc) {
            return [
                'success' => false,
                'message' => 'No se encontró ninguna reserva con el documento proporcionado.',
            ];
        }

        $documentoLimpiado = str_replace(' ', '', strtoupper(trim($documento)));
        $esCi              = strtoupper(trim((string) $tipoDoc->sigla)) === 'CI';

        $q = Persona::query()
            ->where('tipo_documento_id', (int) $tipoDoc->id)
            ->where('ci', $documentoLimpiado);

        // Solo para CI se exige coincidencia exacta del complemento (vacío vs valor exacto).
        // Para PASAPORTE / Carnet de Extranjería se ignora cualquier complemento residual.
        if ($esCi) {
            $extLimpiada = str_replace(' ', '', strtoupper(trim((string) $ci_ext)));

            if ($extLimpiada === '') {
                $q->where(function ($sub) {
                    $sub->whereNull('ci_ext')
                        ->orWhere('ci_ext', '');
                });
            } else {
                $q->where('ci_ext', $extLimpiada);
            }
        }

        $persona = $q->first();

        if (! $persona) {
            return [
                'success' => false,
                'message' => 'No se encontró ninguna reserva con el documento proporcionado.',
            ];
        }

        $persona->setRelation('tipoDocumento', $tipoDoc);

        $ficha = Ficha::without('persona')
            ->with(['servicio', 'estado', 'tipoPersona', 'sucursal'])
            ->where('persona_id', $persona->id)
            ->orderBy('created_at', 'desc')
            ->first();

        if (! $ficha) {
            return [
                'success' => false,
                'message' => 'El documento existe, pero no tiene ninguna ficha registrada.',
            ];
        }

        $ficha->setRelation('persona', $persona);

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
        $payload = [
            'success' => true,
            'persona' => [
                'nombre'           => $persona->nombre,
                'apellido_paterno' => $persona->apellido_paterno,
                'apellido_materno' => $persona->apellido_materno,
                'ci'               => $persona->ci,
                'ci_ext'           => $persona->ci_ext,
                'tipo_documento'   => $tipoDoc->sigla ?? 'CI',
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

        // Metadatos internos opcionales únicamente para uso de Admin\ConsultaController (se remueven antes de responder)
        if ($incluirMetaAdmin) {
            $payload['_admin_meta'] = [
                'ficha_id'      => (int) $ficha->id,
                'persona_id'    => (int) $persona->id,
                'ci'            => $persona->ci,
                'numero_ficha'  => (int) $ficha->numero_ficha,
                'fecha_reserva' => $fechaStr,
            ];
        }

        return $payload;
    }

    private function resolverTipoDocumento(?int $tipoDocumentoId, ?string $tipoDocumento = null): ?TipoDocumento
    {
        if ($tipoDocumentoId !== null && $tipoDocumentoId > 0) {
            return TipoDocumento::where('activo', true)->find($tipoDocumentoId);
        }

        $raw = strtoupper(trim((string) $tipoDocumento));
        if ($raw === '') {
            return null;
        }

        if (ctype_digit($raw)) {
            return TipoDocumento::where('activo', true)->find((int) $raw);
        }

        $aliasMap = [
            'PASAPORTE'             => 'PAS',
            'CARNET DE EXTRANJERIA' => 'CE',
            'CARNET DE EXTRANJERÍA' => 'CE',
            'C. EXT.'               => 'CE',
            'CARNET DE IDENTIDAD'   => 'CI',
        ];

        $sigla = $aliasMap[$raw] ?? $raw;

        return TipoDocumento::where('activo', true)
            ->where('sigla', $sigla)
            ->first();
    }
}
