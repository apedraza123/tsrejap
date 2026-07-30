<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoPersona extends Model
{
    protected $table = 'tipos_personas'; 

    protected $fillable = [
        'nombre', 
        'sigla', 
        'prioridad', 
        'color_badge',
        'activo' // <--- 1. AGREGAR ESTO: Permite que el campo se pueda guardar
    ];

    // 2. AGREGAR ESTO: Obliga a Laravel a tratar el campo como 1 o 0 (booleano)
    protected $casts = [
        'activo' => 'boolean',
    ];

    public function fichas()
    {
        // Nota: Asegúrate de que la FK en la tabla fichas sea 'tipo_persona' (sigla) 
        // o 'tipo_persona_id' según tu estructura real.
        return $this->hasMany(Ficha::class, 'tipo_persona_id');
    }
}