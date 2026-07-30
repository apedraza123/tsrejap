<?php
declare(strict_types=1);
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder; 
use Carbon\Carbon; 
use Illuminate\Support\Str;
// AJUSTE 3: Importación explícita de la relación BelongsTo ✅
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PreReserva extends Model
{
    use HasFactory;

    protected $table = 'pre_reservas';

    /*
    |--------------------------------------------------------------------------
    | Origen de la solicitud
    |--------------------------------------------------------------------------
    |
    | Define constantes para el campo 'created_from', permitiendo
    | trazar desde dónde se generó la pre-reserva.
    |
    */

    public const ORIGEN_WEB = 'WEB';
    public const ORIGEN_API = 'API';
    public const ORIGEN_ADMIN = 'ADMIN';
    public const ORIGEN_CIUDADANIA = 'CIUDADANIA_DIGITAL';

    protected $fillable = [
    'uuid',
    'servicio_id',
    'tipo_persona_id',
    'estado_id',
    'created_from',
    'tipo_documento_id',
    'ci',
    'ci_ext',
    'nombre',
    'apellido_paterno',
    'apellido_materno',
    'email',
    'fecha',
    'expires_at',
    'otp_hash',
    'otp_expires_at',
    'otp_attempts',
    'otp_locked_until',
    'last_otp_sent_at',
    'device_fingerprint',
    'ip_address',
    'user_agent',
    'codigo_apostilla',
    'fecha_emision_apostilla',
];

    protected $casts = [
        'fecha'              => 'date',
        'expires_at'         => 'datetime',
        'otp_expires_at'     => 'datetime',
        'otp_locked_until'   => 'datetime',
        'last_otp_sent_at'   => 'datetime',
        'otp_attempts'       => 'integer',
        'fecha_emision_apostilla' => 'datetime',
    ];

    /**
     * Genera automáticamente el UUID antes de crear el registro.
     */
    protected static function booted(): void
    {
        static::creating(function (PreReserva $preReserva) {

            if (empty($preReserva->uuid)) {
                $preReserva->uuid = (string) Str::uuid();
            }

        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    |
    | Define las relaciones Elocuent para navegar entre modelos.
    |
    */

    /**
     * Servicio al que pertenece la pre-reserva.
     * AJUSTE 3: Añadido tipado de retorno BelongsTo ✅.
     */
    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    /**
     * Estado actual de la pre-reserva.
     * AJUSTE 3: Añadido tipado de retorno BelongsTo ✅.
     */
    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPreReserva::class);
    }
    /**
 * Tipo de documento asociado a la pre-reserva.
 */
public function tipoDocumento(): BelongsTo
{
    return $this->belongsTo(TipoDocumento::class);
}

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    |
    | Métodos de utilidad para consultas rápidas sobre el estado.
    |
    */

    /**
     * Determina si la pre-reserva está vencida.
     */
    public function estaExpirada(): bool
    {
        return now()->greaterThan($this->expires_at);
    }

    /**
     * Determina si el OTP ya expiró.
     */
    public function otpExpirado(): bool
    {
        return now()->greaterThan($this->otp_expires_at);
    }

    /**
     * Determina si el OTP se encuentra bloqueado.
     */
    public function otpBloqueado(): bool
    {
        return $this->otp_locked_until !== null
            && now()->lessThan($this->otp_locked_until);
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes (AJUSTE: Implementados con tipado estricto y Carbon explícito ✅)
    |--------------------------------------------------------------------------
    |
    | Estos scopes encapsulan la lógica de consulta común, haciendo
    | que los servicios sean más limpios y reutilizables.
    |
    */

    /**
     * Scope para obtener pre-reservas aún vigentes (bloqueando cupo).
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('expires_at', '>', Carbon::now());
    }

    /**
     * Scope para filtrar pre-reservas para una fecha determinada.
     */
    public function scopeFecha(Builder $query, string $fecha): Builder
    {
        return $query->whereDate('fecha', $fecha);
    }

    /**
     * Scope para filtrar solo las que están pendientes de validación OTP.
     */
    public function scopePendientesOtp(Builder $query): Builder
    {
        return $query->whereHas('estado', function (Builder $q) {
            $q->pendienteOtp();
        });
    }

 

    /**
     * Actualiza el estado de la pre-reserva a EXPIRADA.
     */
    public function marcarComoExpirada(): void
    {
        $estado = \App\Models\EstadoPreReserva::where('codigo', 'EXPIRADA')->firstOrFail();

        $this->update([
            'estado_id' => $estado->id,
        ]);
    }
 
    /**
     * Tipo de persona asociado a la pre-reserva.
     */
    public function tipoPersona(): BelongsTo
    {
        return $this->belongsTo(TipoPersona::class);
    }
}