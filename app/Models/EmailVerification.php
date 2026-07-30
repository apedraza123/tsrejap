<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmailVerification extends Model
{
    use HasFactory;

    protected $table = 'email_verifications';

    /*
    |--------------------------------------------------------------------------
    | Estados del OTP
    |--------------------------------------------------------------------------
    */
    public const STATUS_PENDING     = 'PENDING';
    public const STATUS_VERIFIED    = 'VERIFIED';
    public const STATUS_INVALIDATED = 'INVALIDATED';
    public const STATUS_EXPIRED     = 'EXPIRED';

    /*
    |--------------------------------------------------------------------------
    | Asignación masiva
    |--------------------------------------------------------------------------
    */
    protected $fillable = [
        'ci',
        'email',
        'otp_code',
        'status',
        'expires_at',
        'verified_at',
        'attempts',
        'ip_address',
        'user_agent',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión automática de tipos
    |--------------------------------------------------------------------------
    */
    protected $casts = [
        'expires_at' => 'datetime',
        'verified_at' => 'datetime',
        'attempts'    => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    /**
     * Obtiene únicamente los OTP pendientes y no expirados.
     *
     * Ejemplo:
     * EmailVerification::activo()
     *      ->where('ci', $ci)
     *      ->where('email', $email)
     *      ->first();
     */
    public function scopeActivo(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PENDING)
            ->where('expires_at', '>', now());
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de negocio
    |--------------------------------------------------------------------------
    */

    /**
     * Indica si el OTP ya expiró.
     */
    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    /**
     * Indica si el OTP fue validado correctamente.
     */
    public function isVerified(): bool
    {
        return $this->status === self::STATUS_VERIFIED;
    }

    /**
     * Indica si el OTP fue invalidado por la generación de uno nuevo.
     */
    public function isInvalidated(): bool
    {
        return $this->status === self::STATUS_INVALIDATED;
    }

    /**
     * Indica si el OTP continúa pendiente.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * Verifica si se alcanzó el número máximo de intentos permitidos.
     */
    public function isLockedOut(int $maxAttempts): bool
    {
        return $this->attempts >= $maxAttempts;
    }
}