<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class PersonaSeeder extends Seeder
{
    public function run()
    {
        $faker = Faker::create();

        // Obtener el último ID de la tabla persona (debe ser 334 según lo indicado)
        $ultimoIdPersona = DB::table('persona')->max('id');
        
        // Comenzamos desde el siguiente ID disponible
        $startId = $ultimoIdPersona ? $ultimoIdPersona + 1 : 335; // Si no hay registros, comenzamos desde 335

        // Insertar 100 personas de ejemplo comenzando desde el ID siguiente
        for ($i = $startId; $i < $startId + 294; $i++) {
            DB::table('persona')->insert([
                'nombre' => $faker->firstName,
                'apellido_paterno' => $faker->lastName,
                'apellido_materno' => $faker->lastName,
                'ci' => $faker->unique()->numerify('#######'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
