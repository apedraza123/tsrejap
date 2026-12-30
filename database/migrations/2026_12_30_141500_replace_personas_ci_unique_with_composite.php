<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personas')) {
            return;
        }

        // 1. Normalizar datos existentes en `personas`
        DB::statement("UPDATE `personas` SET `ci` = REPLACE(UPPER(TRIM(`ci`)), ' ', '')");
        DB::statement("UPDATE `personas` SET `ci_ext` = '' WHERE `ci_ext` IS NULL OR TRIM(`ci_ext`) = ''");
        DB::statement("UPDATE `personas` SET `ci_ext` = REPLACE(UPPER(TRIM(`ci_ext`)), ' ', '') WHERE `ci_ext` <> ''");

        // 2. Hacer `ci_ext` NOT NULL DEFAULT '' para que InnoDB aplique unicidad estricta sobre complemento vacío
        DB::statement("ALTER TABLE `personas` MODIFY `ci_ext` VARCHAR(10) NOT NULL DEFAULT ''");

        // 3. Garantizar índice propio en `tipo_documento_id` para proteger la FK `personas_tipo_documento_id_foreign`
        if (! $this->indexExists('personas', 'personas_tipo_documento_id_foreign')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->index('tipo_documento_id', 'personas_tipo_documento_id_foreign');
            });
        }

        // 4. Reemplazar `personas_ci_unique` por el índice único compuesto `(tipo_documento_id, ci, ci_ext)`
        if ($this->indexExists('personas', 'personas_ci_unique')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->dropUnique('personas_ci_unique');
            });
        }

        if (! $this->indexExists('personas', 'personas_tipo_ci_ext_unique')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->unique(['tipo_documento_id', 'ci', 'ci_ext'], 'personas_tipo_ci_ext_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('personas')) {
            return;
        }

        $duplicados = DB::select(
            'SELECT `ci`, COUNT(*) AS total FROM `personas` GROUP BY `ci` HAVING COUNT(*) > 1 LIMIT 5'
        );

        if (! empty($duplicados)) {
            $ejemplos = implode(', ', array_map(fn ($r) => $r->ci, $duplicados));
            throw new RuntimeException(
                "No se puede revertir a `personas_ci_unique`: ya existen registros duplicados por `ci` ({$ejemplos}). Consolídelos antes de hacer rollback."
            );
        }

        if ($this->indexExists('personas', 'personas_tipo_ci_ext_unique')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->dropUnique('personas_tipo_ci_ext_unique');
            });
        }

        DB::statement("ALTER TABLE `personas` MODIFY `ci_ext` VARCHAR(255) NULL DEFAULT NULL");
        DB::statement("UPDATE `personas` SET `ci_ext` = NULL WHERE `ci_ext` = ''");

        if (! $this->indexExists('personas', 'personas_ci_unique')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->unique('ci', 'personas_ci_unique');
            });
        }
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $result = DB::select(
            'SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND INDEX_NAME = ?
             LIMIT 1',
            [$table, $indexName]
        );

        return ! empty($result);
    }
};
