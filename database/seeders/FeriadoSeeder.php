<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Feriado;

class FeriadoSeeder extends Seeder
{
    public function run()
    {
        $feriados = [
            ['fecha' => '2000-01-01', 'nombre' => 'Año Nuevo'],
            ['fecha' => '2000-02-21', 'nombre' => 'Carnaval (primer día)'],
            ['fecha' => '2000-02-22', 'nombre' => 'Carnaval (segundo día)'],
            ['fecha' => '2000-03-24', 'nombre' => 'Viernes Santo'],
            ['fecha' => '2000-05-01', 'nombre' => 'Día del Trabajo'],
            ['fecha' => '2000-06-21', 'nombre' => 'Año Nuevo Andino'],
            ['fecha' => '2000-08-06', 'nombre' => 'Día de la Independencia'],
            ['fecha' => '2000-11-01', 'nombre' => 'Todos Santos'],
            ['fecha' => '2000-12-25', 'nombre' => 'Navidad'],
            ['fecha' => '2000-09-14', 'nombre' => 'Dia de Cochabamba'],            
            // Agrega los demás feriados nacionales...
        ];

        foreach ($feriados as $f) {
            Feriado::create([
                'fecha'      => $f['fecha'],
                'nombre'     => $f['nombre'],
                'recurrente' => true,
                'region'     => 'nacional',
            ]);
        }
    }
}
