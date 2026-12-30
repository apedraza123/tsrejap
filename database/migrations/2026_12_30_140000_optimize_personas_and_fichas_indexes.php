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
        if (Schema::hasTable('personas') && $this->indexExists('personas', 'personas_ci_index')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->dropIndex('personas_ci_index');
            });
        }

        if (Schema::hasTable('fichas') && ! $this->indexExists('fichas', 'idx_fichas_persona_created_at')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->index(['persona_id', 'created_at'], 'idx_fichas_persona_created_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fichas') && $this->indexExists('fichas', 'idx_fichas_persona_created_at')) {
            Schema::table('fichas', function (Blueprint $table) {
                $table->dropIndex('idx_fichas_persona_created_at');
            });
        }

        if (Schema::hasTable('personas') && ! $this->indexExists('personas', 'personas_ci_index')) {
            Schema::table('personas', function (Blueprint $table) {
                $table->index('ci', 'personas_ci_index');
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
