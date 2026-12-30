<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\DayPolicy;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PreReserva extends Model
{
    use HasFactory;

    protected $table = 'pre_reservas';

    public const ORIGEN_WEB        = 'WEB';
    public const ORIGEN_API        = 'API';
    public const ORIGEN_ADMIN      = 'ADMIN';
    public const ORIGEN_CIUDADANIA = 'CIUDADANIA_DIGITAL';

    protected $fillable = [
        'uuid',
        'sucursal_id',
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
        'sucursal_id'             => 'integer',
        'servicio_id'             => 'integer',
        'tipo_persona_id'         => 'integer',
        'estado_id'               => 'integer',
        'tipo_documento_id'       => 'integer',
        'fecha'                   => 'date',
        'expires_at'              => 'datetime',
        'otp_expires_at'          => 'datetime',
        'otp_locked_until'        => 'datetime',
        'last_otp_sent_at'        => 'datetime',
        'otp_attempts'            => 'integer',
        'fecha_emision_apostilla' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (PreReserva $preReserva) {
            if (empty($preReserva->uuid)) {
                $preReserva->uuid = (string) Str::uuid();
            }
        });

        static::saved(fn (PreReserva $pr) => DayPolicy::flushCache(
            $pr->sucursal_id,
            $pr->fecha?->toDateString()
        ));

        static::deleted(fn (PreReserva $pr) => DayPolicy::flushCache(
            $pr->sucursal_id,
            $pr->fecha?->toDateString()
        ));
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function estado(): BelongsTo
    {
        return $this->belongsTo(EstadoPreReserva::class);
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class);
    }

    public function tipoPersona(): BelongsTo
    {
        return $this->belongsTo(TipoPersona::class);
    }

    public function otpAuditorias(): HasMany
    {
        return $this->hasMany(OtpAuditoria::class);
    }

    public function estaExpirada(): bool
    {
        return now()->greaterThan($this->expires_at);
    }

    public function otpExpirado(): bool
    {
        return now()->greaterThan($this->otp_expires_at);
    }

    public function otpBloqueado(): bool
    {
        return $this->otp_locked_until !== null
            && now()->lessThan($this->otp_locked_until);
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('expires_at', '>', Carbon::now());
    }

    /**
     * Usa comparación directa sobre la columna DATE `fecha` para aprovechar el índice B-Tree compuesto.
     */
    public function scopeFecha(Builder $query, DateTimeInterface|string $fecha): Builder
    {
        $fechaStr = $fecha instanceof DateTimeInterface
            ? Carbon::instance($fecha)->toDateString()
            : Carbon::parse($fecha)->toDateString();

        return $query->where('fecha', $fechaStr);
    }

    public function scopePendientesOtp(Builder $query): Builder
    {
        return $query->whereHas('estado', function (Builder $q) {
            $q->pendienteOtp();
        });
    }

    public function marcarComoExpirada(): void
    {
        $estado = EstadoPreReserva::where('codigo', EstadoPreReserva::EXPIRADA)->firstOrFail();

        $this->update([
            'estado_id' => $estado->id,
        ]);
    }
}
