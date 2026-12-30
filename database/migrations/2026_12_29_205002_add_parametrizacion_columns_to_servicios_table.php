<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('servicios', function (Blueprint $table) {
            if (! Schema::hasColumn('servicios', 'activo')) {
                $table->boolean('activo')->default(true)->after('codigo');
            }
            if (! Schema::hasColumn('servicios', 'requiere_codigo_externo')) {
                $table->boolean('requiere_codigo_externo')->default(false)->after('activo');
            }
            if (! Schema::hasColumn('servicios', 'vigencia_codigo_horas')) {
                $table->unsignedSmallInteger('vigencia_codigo_horas')->nullable()->after('requiere_codigo_externo');
            }
            if (! Schema::hasColumn('servicios', 'hora_limite_codigo')) {
                $table->time('hora_limite_codigo')->nullable()->after('vigencia_codigo_horas');
            }
            if (! Schema::hasColumn('servicios', 'codigo_min_len')) {
                $table->unsignedTinyInteger('codigo_min_len')->nullable()->after('hora_limite_codigo');
            }
            if (! Schema::hasColumn('servicios', 'codigo_max_len')) {
                $table->unsignedTinyInteger('codigo_max_len')->nullable()->after('codigo_min_len');
            }
            if (! Schema::hasColumn('servicios', 'minutos_por_ficha')) {
                $table->unsignedTinyInteger('minutos_por_ficha')->default(2)->after('codigo_max_len');
            }
            if (! Schema::hasColumn('servicios', 'dias_entrega')) {
                $table->unsignedTinyInteger('dias_entrega')->default(3)->after('minutos_por_ficha');
            }
        });

        // Asegurar que ningún servicio existente tenga código vacío o duplicado antes de aplicar UNIQUE(codigo)
        $vistos = [];
        $servicios = DB::table('servicios')->orderBy('id')->get(['id', 'nombre', 'codigo']);
        foreach ($servicios as $srv) {
            $codigo = trim((string) $srv->codigo);
            if ($codigo === '' || isset($vistos[strtolower($codigo)])) {
                $codigo = strtoupper(Str::slug((string) $srv->nombre, '_') . '_' . $srv->id);
                DB::table('servicios')->where('id', $srv->id)->update(['codigo' => $codigo]);
            }
            $vistos[strtolower($codigo)] = true;
        }

        if (! $this->hasUniqueIndexOnColumn('servicios', 'codigo')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->unique('codigo', 'servicios_codigo_unique');
            });
        }

        // Parametrizar servicio de Apostillado existente con las reglas que antes estaban hardcoded
        $minutosDefault = 2;
        if (Schema::hasTable('configuraciones') && Schema::hasColumn('configuraciones', 'minutos_por_ficha')) {
            $val = DB::table('configuraciones')->value('minutos_por_ficha');
            if ($val) {
                $minutosDefault = (int) $val;
            }
        }

        DB::table('servicios')->update([
            'minutos_por_ficha' => $minutosDefault,
        ]);

        DB::table('servicios')
            ->where(function ($q) {
                $q->where('id', 1)
                  ->orWhereRaw('LOWER(nombre) LIKE ?', ['%apostilla%']);
            })
            ->update([
                'activo'                  => true,
                'requiere_codigo_externo' => true,
                'vigencia_codigo_horas'   => 120,
                'hora_limite_codigo'      => '12:00:00',
                'codigo_min_len'          => 5,
                'codigo_max_len'          => 50,
                'minutos_por_ficha'       => $minutosDefault,
                'dias_entrega'            => 3,
            ]);
    }

    public function down(): void
    {
        if ($this->hasIndexByName('servicios', 'servicios_codigo_unique')) {
            Schema::table('servicios', function (Blueprint $table) {
                $table->dropUnique('servicios_codigo_unique');
            });
        }

        $cols = array_filter([
            'activo',
            'requiere_codigo_externo',
            'vigencia_codigo_horas',
            'hora_limite_codigo',
            'codigo_min_len',
            'codigo_max_len',
            'minutos_por_ficha',
            'dias_entrega',
        ], fn (string $c) => Schema::hasColumn('servicios', $c));

        if (! empty($cols)) {
            Schema::table('servicios', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }

    private function hasUniqueIndexOnColumn(string $table, string $column): bool
    {
        $db = DB::getDatabaseName();

        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $db)
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->where('NON_UNIQUE', 0)
            ->exists();
    }

    private function hasIndexByName(string $table, string $indexName): bool
    {
        $db = DB::getDatabaseName();

        return DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', $db)
            ->where('TABLE_NAME', $table)
            ->where('INDEX_NAME', $indexName)
            ->exists();
    }
};
