<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Servicio extends Model
{
    use HasFactory;

    /**
     * IDs de servicios del sistema.
     */
    public const ID_APOSTILLADO = 1;

    // Campos que se pueden asignar masivamente
    protected $fillable = [
        'nombre',
        'codigo',
        'activo',
        'descripcion',
    ];

    // =======================================================
    // Lógica de Generación de Código (boot)
    // =======================================================
    
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($servicio) {
            // Genera el código automáticamente si no ha sido proporcionado
            if (empty($servicio->codigo)) {
                $codigo_base = Str::slug($servicio->nombre, '_');
                // Esto genera un código único como "nombre_del_servicio_RANDOMSTRING"
                $servicio->codigo = strtoupper($codigo_base . '_' . Str::random(6));
            }
        });
    }

    // =======================================================
    // RELACIONES
    // =======================================================

    /**
     * Relación Muchos a Muchos con Requisito (SOLUCIÓN al error sync())
     * Esta relación requiere una tabla pivote (ej: servicio_requisito).
     */
    public function requisitos()
    {
        // Usamos belongsToMany para usar la tabla pivote y el método sync()
        return $this->belongsToMany(Requisito::class, 'servicio_requisito')->withTimestamps();
    }

    // Relación con Ficha (ejemplo de otra relación muchos a muchos)
    public function fichas()
    {
        return $this->belongsToMany(Ficha::class, 'ficha_requisito')
                    ->withPivot('cumplido')
                    ->withTimestamps();
    }

    // =======================================================
    // MÉTODOS DE ESTADO
    // =======================================================

    // Método para desactivar el servicio
    public function deactivate()
    {
        $this->update(['activo' => false]);
    }

    // Método para activar el servicio
    public function activate()
    {
        $this->update(['activo' => true]);
    }
}