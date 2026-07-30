<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Persona extends Model
{
    use HasFactory;

    protected $fillable = [
        'tipo_documento',
        'nombre',
        'apellido_paterno',
        'apellido_materno',
        'ci',
        'ci_ext',
        'email',
    ];

    public function fichas()
    {
        return $this->hasMany(Ficha::class);
    }

    public function tipoDocumento()
    {
        return $this->belongsTo(TipoDocumento::class, 'tipo_documento_id');
    }
}