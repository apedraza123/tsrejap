<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EstadoPreReserva;

class EstadoPreReservaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $estados = [
            [
                'codigo'      => EstadoPreReserva::PENDIENTE_OTP,
                'nombre'      => 'Pendiente de Validación OTP',
                'descripcion' => 'Pre-reserva creada, esperando validación del código OTP.',
                'activo'      => true,
                'orden'       => 1,
            ],
            [
                'codigo'      => EstadoPreReserva::OTP_VALIDADO,
                'nombre'      => 'OTP Validado',
                'descripcion' => 'El ciudadano validó correctamente el código de seguridad.',
                'activo'      => true,
                'orden'       => 2,
            ],
            [
                'codigo'      => EstadoPreReserva::CONVERTIDA,
                'nombre'      => 'Convertida a Reserva',
                'descripcion' => 'La pre-reserva se convirtió en una reserva definitiva.',
                'activo'      => true,
                'orden'       => 3,
            ],
            [
                'codigo'      => EstadoPreReserva::EXPIRADA,
                'nombre'      => 'Expirada',
                'descripcion' => 'La pre-reserva venció por límite de tiempo.',
                'activo'      => true,
                'orden'       => 4,
            ],
            [
                'codigo'      => EstadoPreReserva::CANCELADA,
                'nombre'      => 'Cancelada',
                'descripcion' => 'Cancelada por el usuario o por un operador.',
                'activo'      => true,
                'orden'       => 5,
            ],
            [
                'codigo'      => EstadoPreReserva::BLOQUEADA_POR_SEGURIDAD,
                'nombre'      => 'Bloqueada por Seguridad',
                'descripcion' => 'Bloqueada por exceder los intentos de validación permitidos.',
                'activo'      => true,
                'orden'       => 6,
            ],
        ];

        foreach ($estados as $estado) {
            EstadoPreReserva::updateOrCreate(
                ['codigo' => $estado['codigo']], // Busca por el código único
                $estado                          // Actualiza o crea con estos datos
            );
        }
    }
}