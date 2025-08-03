<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HorarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vaciar la tabla y reiniciar el autoincremento
        DB::table('horarios')->truncate();

        // Insertar nuevos valores
        DB::table('horarios')->insert([
            ['dia_semana' => 'Lunes',    'hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => true],
            ['dia_semana' => 'Martes',   'hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => true],
            ['dia_semana' => 'Miércoles','hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => true],
            ['dia_semana' => 'Jueves',   'hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => true],
            ['dia_semana' => 'Viernes',  'hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => true],
            ['dia_semana' => 'Sábado',   'hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => false],
            ['dia_semana' => 'Domingo',  'hora_inicio' => '08:00:00', 'hora_fin' => '15:30:00', 'horario_disponible' => false],
        ]);
    }
}
