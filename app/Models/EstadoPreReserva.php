<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EstadoPreReserva extends Model
{
    use HasFactory;

    protected $table = 'estados_pre_reserva';

    /*
    |--------------------------------------------------------------------------
    | Códigos de Estados (Reglas de Negocio)
    |--------------------------------------------------------------------------
    |
    | Estos códigos son utilizados por la lógica del sistema y NO deben
    | modificarse. El nombre visible puede cambiar sin afectar el código.
    |
    */

    /** Pre-reserva creada y esperando validación del OTP */
    public const PENDIENTE_OTP = 'PENDIENTE_OTP';

    /** OTP validado correctamente */
    public const OTP_VALIDADO = 'OTP_VALIDADO';

    /** La pre-reserva se convirtió en una reserva definitiva */
    public const CONVERTIDA = 'CONVERTIDA';

    /** La pre-reserva venció */
    public const EXPIRADA = 'EXPIRADA';

    /** La pre-reserva fue cancelada */
    public const CANCELADA = 'CANCELADA';

    /** Bloqueada por exceder los intentos permitidos */
    public const BLOQUEADA_POR_SEGURIDAD = 'BLOQUEADA_POR_SEGURIDAD';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'activo',
        'orden',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'orden'  => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    /**
     * Un estado puede pertenecer a muchas pre-reservas.
     */
    public function preReservas(): HasMany
    {
        return $this->hasMany(PreReserva::class, 'estado_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Obtiene únicamente los estados activos.
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Estados pendientes de validación OTP.
     */
    public function scopePendienteOtp(Builder $query): Builder
    {
        return $query->where('codigo', self::PENDIENTE_OTP);
    }

    /**
     * Estados con OTP validado.
     */
    public function scopeOtpValidado(Builder $query): Builder
    {
        return $query->where('codigo', self::OTP_VALIDADO);
    }

    /**
     * Reservas ya convertidas.
     */
    public function scopeConvertida(Builder $query): Builder
    {
        return $query->where('codigo', self::CONVERTIDA);
    }

    /**
     * Reservas expiradas.
     */
    public function scopeExpirada(Builder $query): Builder
    {
        return $query->where('codigo', self::EXPIRADA);
    }

    /**
     * Reservas canceladas.
     */
    public function scopeCancelada(Builder $query): Builder
    {
        return $query->where('codigo', self::CANCELADA);
    }

    /**
     * Reservas bloqueadas por seguridad.
     */
    public function scopeBloqueada(Builder $query): Builder
    {
        return $query->where('codigo', self::BLOQUEADA_POR_SEGURIDAD);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * Determina si el estado corresponde a una pre-reserva pendiente de OTP.
     */
    public function esPendienteOtp(): bool
    {
        return $this->codigo === self::PENDIENTE_OTP;
    }

    /**
     * Determina si el OTP ya fue validado.
     */
    public function esOtpValidado(): bool
    {
        return $this->codigo === self::OTP_VALIDADO;
    }

    /**
     * Determina si la pre-reserva ya fue convertida.
     */
    public function esConvertida(): bool
    {
        return $this->codigo === self::CONVERTIDA;
    }

    /**
     * Determina si la pre-reserva está expirada.
     */
    public function esExpirada(): bool
    {
        return $this->codigo === self::EXPIRADA;
    }

    /**
     * Determina si la pre-reserva fue cancelada.
     */
    public function esCancelada(): bool
    {
        return $this->codigo === self::CANCELADA;
    }

    /**
     * Determina si la pre-reserva está bloqueada por seguridad.
     */
    public function esBloqueada(): bool
    {
        return $this->codigo === self::BLOQUEADA_POR_SEGURIDAD;
    }
}