<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Persona extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipo_documento_id',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'ci',
        'ci_ext',
        'email',
    ];

    protected $casts = [
        'tipo_documento_id' => 'integer',
    ];

    public function fichas(): HasMany
    {
        return $this->hasMany(Ficha::class);
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id');
    }
}
