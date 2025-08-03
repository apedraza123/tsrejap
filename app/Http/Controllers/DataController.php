<?php

namespace App\Http\Controllers;

use App\Models\Persona;  // Asegúrate de importar el modelo Persona
use App\Models\Ficha;    // Asegúrate de importar el modelo Ficha
use Illuminate\Http\Request;

class DataController extends Controller
{
    // Este método borra todos los registros de las tablas 'persona' y 'ficha'
    public function borrarDatos()
    {
        // Borra todos los registros de la tabla 'persona'
        Persona::truncate();

        // Borra todos los registros de la tabla 'ficha'
        Ficha::truncate();

        // Retorna una respuesta de éxito
        return back()->with('success', 'Datos eliminados correctamente.');
    }
}
