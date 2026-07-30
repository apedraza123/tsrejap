<?php
// En update_codigo_column_in_servicios_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB; // <-- ¡Asegúrate de incluir esto!

return new class extends Migration
{
    public function up(): void
    {
        // Paso 1: Añadir una nueva columna temporal
        Schema::table('servicios', function (Blueprint $table) {
            // Quitamos el default('AUTO_GENERADO') aquí para que el campo sea NOT NULL sin default explícito,
            // manteniendo la intención de eliminar el default.
            $table->string('new_codigo', 255)->unique()->after('id'); 
        });

        // Paso 2: Copiar los datos de la columna 'codigo' a la nueva columna 'new_codigo'
        DB::table('servicios')->update(['new_codigo' => DB::raw('codigo')]);

        // Paso 3: Eliminar la columna 'codigo'
        Schema::table('servicios', function (Blueprint $table) {
            // Primero se debe eliminar el índice UNIQUE asociado, luego la columna
            $table->dropUnique(['codigo']); 
            $table->dropColumn('codigo');
        });

        // Paso 4: Renombrar la columna 'new_codigo' a 'codigo' usando SQL nativo para evitar el error 1064
        DB::statement('ALTER TABLE servicios RENAME COLUMN new_codigo TO codigo');
        
        // Paso 5: Restaurar el índice UNIQUE en la columna renombrada (si se desea)
        // Ya lo definimos en el Paso 1, pero si necesitas reafirmarlo:
        Schema::table('servicios', function (Blueprint $table) {
             $table->unique('codigo');
        });
    }

    public function down(): void
    {
        // Revertir: Esta parte es compleja de revertir si ya eliminaste la columna original.
        // Si no tienes datos en producción, puedes considerar omitir el down() o rehacer la tabla.
        // Si solo quieres dejar la tabla funcional con la columna 'codigo' sin default:
        Schema::table('servicios', function (Blueprint $table) {
             // Si el campo fue renombrado a 'codigo' sin default:
             $table->string('codigo')->default('AUTO_GENERADO')->change();
        });
    }
};