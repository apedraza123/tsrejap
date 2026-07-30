<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder; // <--- ESTA ES LA LÍNEA QUE TE FALTA
use App\Models\TipoPersona;

class TipoPersonaSeeder extends Seeder
{
    public function run()
    {
        $categorias = [
            // Prioridad 1: Adultos Mayores (A)
            ['nombre' => 'Adulto Mayor',     'sigla' => 'A', 'prioridad' => 1,  'color_badge' => '#fef3c7'],
            
            // Prioridad 2: Discapacidad (D)
            ['nombre' => 'Discapacidad',     'sigla' => 'D', 'prioridad' => 2,  'color_badge' => '#e0f2fe'],
            
            // Prioridad 3: Mujer Embarazada (M)
            ['nombre' => 'Mujer Embarazada', 'sigla' => 'M', 'prioridad' => 3,  'color_badge' => '#fce7f3'],
            
            // Prioridad 4: Preferenciales (P)
            ['nombre' => 'Preferenciales',   'sigla' => 'P', 'prioridad' => 4,  'color_badge' => '#d1fae5'],
            
            // Prioridad 10: General / Normal (G)
            ['nombre' => 'General / Normal', 'sigla' => 'G', 'prioridad' => 10, 'color_badge' => '#f3f4f6'],
        ];

        foreach ($categorias as $cat) {
            TipoPersona::updateOrCreate(['sigla' => $cat['sigla']], $cat);
        }
    }
}