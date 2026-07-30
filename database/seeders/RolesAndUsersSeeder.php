<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Spatie\Permission\Models\Role;

class RolesAndUsersSeeder extends Seeder
{
    public function run()
    {
        // Crear los roles si no existen
        $adminRole = Role::firstOrCreate(['name' => 'Administrador']);
        $operadorRole = Role::firstOrCreate(['name' => 'Operador']);

        // Buscar usuarios existentes
        $user1 = User::where('email', 'apedraza@gmail.com')->first();
        $user2 = User::where('email', 'saul@gmail.com')->first();

        // Asignar roles
        if ($user1) {
            $user1->assignRole($adminRole); // Alex Pedraza será ADMINISTRADOR
        }
        if ($user2) {
            $user2->assignRole($operadorRole); // saul será OPERADOR
        }
    }
}
