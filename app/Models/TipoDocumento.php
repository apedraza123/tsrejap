<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoDocumento extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'sigla', 'activo'];

    // Relación: Un tipo de documento tiene muchas personas
    public function personas()
    {
        return $this->hasMany(Persona::class);
    }
}