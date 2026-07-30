<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Configuración de Reservas (Fallback)
    |--------------------------------------------------------------------------
    | Estos valores solo se usan si la tabla 'configuraciones' en la BD
    | está vacía o no es accesible. El "jefe" real es el panel administrativo.
    */

    'timezone'   => env('APP_TIMEZONE', 'America/La_Paz'),
    
    // Cambia el 00:20 por una hora normal de oficina (ej: 3 PM)
    'corte_hora' => '15:00:00', 

    // Cambia el 1 por el cupo normal de tu oficina (ej: 300)
    'capacidad'  => 300, 
];