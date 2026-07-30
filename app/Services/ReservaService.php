<?php

namespace App\Services;

use App\Models\Persona;
use App\Models\PreReserva;
use App\Models\Servicio;
use App\Models\Ficha;
use App\Models\Estado;
use App\Models\TipoPersona;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\DayPolicy;
use Carbon\Carbon;

class ReservaService
{
    /**
     * MÉTODO 1: Para el flujo antiguo directo (con todas las validaciones).
     */
    public function registrar(array $data): array
    {
        $fecha       = $data['fecha'] ?? '';
        $servicio    = $data['servicio_id'] ?? null;
        $ci          = strtoupper(trim($data['ci'] ?? ''));

        if (!$fecha || !$servicio || !$ci) {
            return ['status'=>'error','message'=>'Datos incompletos.'];
        }

        // =========================================================
        // 0. V2: VALIDACIÓN DE VENTANA DE TIEMPO Y DISPONIBILIDAD
        // =========================================================
        $policy = app(DayPolicy::class)->forDate($fecha);
        
        if (!$policy['abierto']) {
            return [
                'status' => 'error',
                'message' => $policy['motivo'] ?: 'El sistema se encuentra cerrado para esta fecha.'
            ];
        }

        // 1. Normalizar Datos
        $tipoDocumento = $data['tipo_documento'] ?? 'CI';
        $nombre        = trim($data['nombre'] ?? '');
        $ap            = trim($data['apellido_paterno'] ?? '');
        $am            = trim($data['apellido_materno'] ?? '');
        
        $ci_ext        = ($tipoDocumento === 'CI' && isset($data['ci_ext']) && $data['ci_ext'] !== '') 
                            ? strtoupper(trim($data['ci_ext'])) 
                            : null;
        
        // --- LÓGICA DE CATEGORÍA ---
        $idSeleccionado = $data['tipo_persona_id'] ?? 5; 
        $categoria      = TipoPersona::find($idSeleccionado);
        
        if (!$categoria || !$categoria->activo) {
            return ['status' => 'error', 'message' => 'La categoría seleccionada no está disponible.'];
        }

        // --- CAMPOS APOSTILLA CON HORA AUTOMÁTICA ---
        $codigoApostilla = $data['codigo_apostilla'] ?? null;
        $fechaEmisionRaw = $data['fecha_emision_apostilla'] ?? null;
        $fechaEmision    = null;

        if ($fechaEmisionRaw) {
            $hoyServidor = Carbon::now()->toDateString();
            
            if ($fechaEmisionRaw === $hoyServidor) {
                $fechaEmision = $fechaEmisionRaw . ' ' . Carbon::now()->format('H:i:s');
            } else {
                $fechaEmision = $fechaEmisionRaw . ' 23:59:59';
            }
        }

        // --- VALIDACIONES CRONOLÓGICAS ---
        if ($fechaEmision && $fecha) {
            $dtEmision = Carbon::parse($fechaEmision);
            $dtCita    = Carbon::parse($fecha);
            $ahora     = Carbon::now();

            if ($dtEmision->gt($ahora->addMinute())) {
                return ['status'=>'error','message'=>"La fecha de emisión no puede ser futura."];
            }
            if ($dtCita->startOfDay()->lt($dtEmision->startOfDay())) {
                return ['status'=>'error','message'=>"La cita no puede ser anterior a la emisión del código."];
            }

            $muerteCodigo = $dtEmision->copy()->addHours(120);
            $mediodiaCita = $dtCita->copy()->setTime(12, 0, 0);

            if ($muerteCodigo->lessThan($mediodiaCita)) {
                return ['status'=>'error','message'=>"El código vencerá antes de su atención (Máximo 120h)."];
            }
        }

        // --- VALIDACIÓN DE UNICIDAD DE CÓDIGO ---
        if ($codigoApostilla) {
            $codigoUsado = Ficha::where('codigo_apostilla', trim($codigoApostilla))
                ->whereHas('estado', function($q) {
                    $q->whereNotIn('nombre', ['Cancelado', 'Anulado']);
                })->exists();

            if ($codigoUsado) {
                return ['status'=>'error','message'=>"Este código de apostilla ya está en uso."];
            }
        }

        // --- VALIDACIÓN DE FICHA ACTIVA POR CI ---
        $personaExistente = Persona::where('ci', $ci)->first();
        if ($personaExistente) {
            $mapEstados = Estado::selectRaw("id, LOWER(TRIM(nombre)) as n")->pluck('id','n');
            $idPendiente = (int)($mapEstados['pendiente'] ?? 0);
            $idRevision  = (int)($mapEstados['revisión'] ?? ($mapEstados['revision'] ?? 0));

            $fichaBloqueante = Ficha::where('persona_id', $personaExistente->id)
                ->where('servicio_id', $servicio) 
                ->whereDate('fecha_reserva', $fecha) 
                ->whereIn('estado_id', [$idPendiente, $idRevision])
                ->first();

            if ($fichaBloqueante) {
                return [
                    'status' => 'error', 
                    'message' => "Usted ya tiene una reserva pendiente para este servicio hoy."
                ];
            }
        }

        // Registro de Persona
        $persona = Persona::firstOrNew(['ci' => $ci]);
        $persona->tipo_documento_id = $tipoDocumento; 
        $persona->nombre = $nombre;
        $persona->apellido_paterno = $ap;
        $persona->apellido_materno = $am;
        $persona->ci_ext = $ci_ext;
        $persona->save();

        // Inyectamos la fecha formateada para que el método privado la use
        $data['fecha_emision_calculada'] = $fechaEmision;

        // DELEGAMOS AL NÚCLEO DE CREACIÓN
        return $this->crearReserva(
            $persona,
            $data,
            $categoria,
            $policy
        );
    }

    /**
     * MÉTODO 2: Para el flujo nuevo (OTP). 
     * Solo extrae datos, formatea, prepara la Persona y delega a crearReserva().
     */
    /**
     * MÉTODO 2: Para el flujo nuevo (OTP). 
     * Solo extrae datos de las columnas, formatea, prepara la Persona y delega a crearReserva().
     */
    public function convertirPreReserva(PreReserva $preReserva): array
    {
        // 1. Reconstruir el arreglo de datos desde las columnas físicas
        $datos = [
            'servicio_id'             => $preReserva->servicio_id,
            'tipo_persona_id'         => $preReserva->tipo_persona_id,
            'tipo_documento_id'       => $preReserva->tipo_documento_id,
            'fecha'                   => $preReserva->fecha,
            'ci'                      => $preReserva->ci,
            'ci_ext'                  => $preReserva->ci_ext,
            'nombre'                  => $preReserva->nombre,
            'apellido_paterno'        => $preReserva->apellido_paterno,
            'apellido_materno'        => $preReserva->apellido_materno,
            'email'                   => $preReserva->email,
            'codigo_apostilla'        => $preReserva->codigo_apostilla,
            'fecha_emision_apostilla' => $preReserva->fecha_emision_apostilla,
            'ip_address'              => $preReserva->ip_address,
        ];

        // 2. Formateo de fecha de emisión de apostilla
        $datos['fecha_emision_calculada'] = null;

        if ($preReserva->fecha_emision_apostilla) {

        $fechaEmision = $preReserva->fecha_emision_apostilla;

        $datos['fecha_emision_calculada'] = $fechaEmision->isToday()
        ? now()
        : $fechaEmision->copy()->endOfDay();
        }
        
        $ci = strtoupper(trim($datos['ci'] ?? ''));

        $tipoDocumentoId = $datos['tipo_documento_id'];

        // 3. Registro o actualización de Persona
$correo = trim(strtolower($datos['email']));

$persona = Persona::where('ci', $ci)->first();

if (!$persona) {

    // Primera vez que ese CI realiza una reserva
    $persona = new Persona();
    $persona->ci = $ci;
    $persona->email = $correo;

} else {

    // Si existe pero aún no tiene correo registrado
    if (empty($persona->email)) {

        $persona->email = $correo;

    }
    // Si el correo es diferente, rechazar la reserva
    elseif (strcasecmp($persona->email, $correo) !== 0) {

        return [
            'status'  => 'error',
            'message' => 'No fue posible validar la información del documento de identidad con el correo electrónico proporcionado. Si requiere asistencia, comuníquese con el administrador del sistema.'
        ];

    }

}

// Actualizar datos de la persona
$persona->tipo_documento_id = $tipoDocumentoId;
$persona->nombre            = trim($datos['nombre'] ?? '');
$persona->apellido_paterno  = trim($datos['apellido_paterno'] ?? '');
$persona->apellido_materno  = trim($datos['apellido_materno'] ?? '');
$persona->ci_ext            = !empty($datos['ci_ext'])
    ? strtoupper(trim($datos['ci_ext']))
    : null;

$persona->save();
                // 4. Obtener la Categoría usando la relación optimizada y validación defensiva
$categoria = $preReserva->tipoPersona;

if (!$categoria || !$categoria->activo) {
    return [
        'status'  => 'error',
        'message' => 'La categoría de la pre-reserva no es válida o se encuentra inactiva.'
    ];
}

        // 5. Instanciamos DayPolicy SOLAMENTE para extraer la variable de capacidad máxima
        $policy = app(DayPolicy::class)->forDate($preReserva->fecha);

        // 6. DELEGAMOS AL NÚCLEO DE CREACIÓN
        return $this->crearReserva(
            $persona,
            $datos,
            $categoria,
            $policy
        );
    }
    /**
     * NÚCLEO CENTRAL COMÚN: Ejecuta el procedimiento almacenado y persiste la ficha final.
     */
    private function crearReserva(
        Persona $persona,
        array $data,
        TipoPersona $categoria,
        array $policy
    ): array {
        $servicio         = $data['servicio_id'];
        $fecha            = $data['fecha'];
        $letraParaSistema = $categoria->sigla;
        $capacidadMaxima  = $policy['capacidad'];

        // =========================================================
        // --- LLAMADA AL PROCEDIMIENTO ALMACENADO BLINDADO ---
        // =========================================================
        DB::statement('SET @p_numero_ficha = 0');
        DB::statement('SET @p_estado = ""');

        DB::statement('CALL generar_ficha(?, ?, ?, ?, ?, @p_numero_ficha, @p_estado)', [
            $servicio, $fecha, $persona->id, $letraParaSistema, $capacidadMaxima
        ]);

        $resultado = DB::select('SELECT @p_numero_ficha AS numero_ficha, @p_estado AS estado')[0];

        if ($resultado->estado === 'CAPACIDAD_LLENA') {
            return [
                'status' => 'error', 
                'message' => 'Lo sentimos, los cupos para este día se agotaron en este instante.'
            ];
        }

        if ($resultado->estado !== 'OK' && $resultado->estado !== '') {
            return ['status' => 'error', 'message' => 'No se pudo generar la ficha: ' . $resultado->estado];
        }
        // =========================================================

        $ficha = Ficha::where('persona_id', $persona->id)
            ->where('servicio_id', $servicio)
            ->whereDate('fecha_reserva', $fecha)
            ->where('numero_ficha', $resultado->numero_ficha)
            ->latest('id')->first();

        if (!$ficha) {
            return ['status' => 'error', 'message' => 'Error al recuperar la ficha.'];
        }

        $ficha->codigo_apostilla = $data['codigo_apostilla'] ?? null;
        $ficha->fecha_emision_apostilla = $data['fecha_emision_calculada'] ?? null;
        
        // V2: AUDITORÍA IP
        if (\Illuminate\Support\Facades\Schema::hasColumn('fichas', 'ip')) {
            $ficha->ip = $data['ip_address'] ?? request()->ip();
        }

        if (empty($ficha->verify_code)) {
            $ficha->verify_code = strtoupper(Str::random(10));
        }
        
        $ficha->save();

        // Optimización: Carga de relaciones anidadas para evitar el N+1
        $ficha->load([
            'persona.tipoDocumento',
            'estado',
            'servicio'
        ]);

        return [
    'status'         => 'ok',
    'ficha'          => $ficha,
    'numeroFicha'    => $ficha->codigo_completo ?? ($letraParaSistema . '-' . $resultado->numero_ficha),
    'servicio'       => $ficha->servicio->nombre ?? 'Servicio',
    'fecha'          => $fecha,
    'persona'        => $persona,
    'tipo_doc_sigla' => $persona->tipoDocumento->sigla ?? 'CI',
    'nombre'         => trim(($persona->nombre ?? '') . ' ' . ($persona->apellido_paterno ?? '')),
    'ci'             => $persona->ci ?? $data['ci'],
    'verify_code'    => $ficha->verify_code ?? 'N/A',
    ];
    }
}