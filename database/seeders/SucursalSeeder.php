<?php

declare(strict_types=1);

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SucursalSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = now();

        $cfg = Schema::hasTable('configuraciones')
            ? DB::table('configuraciones')->orderBy('id')->first()
            : null;

        // 1. Crear o actualizar la Sucursal por defecto: Cochabamba
        $sucursal = DB::table('sucursales')->where('codigo', 'CBBA-CENTRAL')->first();

        $datosSucursal = [
            'nombre'                => 'Oficina Central Cochabamba',
            'departamento'          => 'Cochabamba',
            'direccion'             => 'Consejo de la Magistratura - Cochabamba',
            'timezone'              => config('app.timezone', 'America/La_Paz'),
            'hora_apertura_reserva' => $cfg->hora_apertura_reserva ?? '07:00:00',
            'hora_cierre_reserva'   => $cfg->hora_cierre_reserva ?? '18:30:00',
            'dias_habiles_visibles' => (int) ($cfg->dias_habiles_visibles ?? 5),
            'ratio_preferencial'    => 2,
            'activo'                => true,
            'updated_at'            => $ahora,
        ];

        if ($sucursal) {
            $sucursalId = (int) $sucursal->id;
            DB::table('sucursales')->where('id', $sucursalId)->update($datosSucursal);
        } else {
            $sucursalId = (int) DB::table('sucursales')->insertGetId(array_merge(
                ['codigo' => 'CBBA-CENTRAL', 'created_at' => $ahora],
                $datosSucursal
            ));
        }

        // 2. Asegurar capacidades semanales base (0..6) y migrar workday_rules puntuales
        $cupoGlobal = (int) ($cfg->capacidad_global ?? 150);
        $horaInicio = $cfg->hora_inicio_global ?? '08:00:00';
        $horaFin    = $cfg->hora_corte_global ?? '15:30:00';

        $mapaDias = [
            0 => 'Domingo',
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
        ];

        $horariosPorDia = Schema::hasTable('horarios')
            ? DB::table('horarios')->get()->keyBy('dia_semana')
            : collect();

        for ($dow = 0; $dow <= 6; $dow++) {
            $existeSemanal = DB::table('capacidades')
                ->where('sucursal_id', $sucursalId)
                ->whereNull('procedimiento_id')
                ->where('dia_semana', $dow)
                ->whereNull('fecha_especifica')
                ->exists();

            if (! $existeSemanal) {
                $h = $horariosPorDia->get($mapaDias[$dow]);
                $activo = $h ? (bool) $h->horario_disponible : in_array($dow, [1, 2, 3, 4, 5], true);

                DB::table('capacidades')->insert([
                    'sucursal_id'      => $sucursalId,
                    'procedimiento_id' => null,
                    'dia_semana'       => $dow,
                    'fecha_especifica' => null,
                    'hora_inicio'      => $horaInicio,
                    'hora_fin'         => $horaFin,
                    'cupo_maximo'      => $cupoGlobal,
                    'activo'           => $activo,
                    'created_at'       => $ahora,
                    'updated_at'       => $ahora,
                ]);
            }
        }

        if (Schema::hasTable('workday_rules')) {
            $rules = DB::table('workday_rules')->get();
            foreach ($rules as $rule) {
                $existeFecha = DB::table('capacidades')
                    ->where('sucursal_id', $sucursalId)
                    ->whereNull('procedimiento_id')
                    ->where('fecha_especifica', $rule->fecha)
                    ->exists();

                if (! $existeFecha) {
                    DB::table('capacidades')->insert([
                        'sucursal_id'      => $sucursalId,
                        'procedimiento_id' => null,
                        'dia_semana'       => null,
                        'fecha_especifica' => $rule->fecha,
                        'hora_inicio'      => $rule->hora_inicio ?? $horaInicio,
                        'hora_fin'         => $rule->corte_hora ?? $horaFin,
                        'cupo_maximo'      => (int) ($rule->capacidad ?? $cupoGlobal),
                        'activo'           => (bool) $rule->abierto,
                        'created_at'       => $ahora,
                        'updated_at'       => $ahora,
                    ]);
                }
            }
        }

        // 3. Migrar feriados nacionales y regionales (Cochabamba) y eventos_calendario hacia bloqueos
        if (Schema::hasTable('feriados')) {
            $feriados = DB::table('feriados')->get();
            foreach ($feriados as $f) {
                $region = strtolower(trim((string) ($f->region ?? 'nacional')));
                $esNacional = ($region === '' || $region === 'nacional');
                $esCochabamba = ($region === 'cochabamba');

                // Ignorar feriados de otros departamentos si no existe aún esa sucursal
                if (! $esNacional && ! $esCochabamba) {
                    $otraSucursalId = DB::table('sucursales')
                        ->whereRaw('LOWER(departamento) = ?', [$region])
                        ->value('id');
                    if (! $otraSucursalId) {
                        continue;
                    }
                    $targetSucursalId = (int) $otraSucursalId;
                } else {
                    $targetSucursalId = $esNacional ? null : $sucursalId;
                }

                $fechaCarbon = Carbon::parse($f->fecha);
                $recurrente = (bool) $f->recurrente;
                $diaMes = $recurrente ? $fechaCarbon->format('m-d') : null;

                $yaExiste = DB::table('bloqueos')
                    ->where('tipo', 'FERIADO')
                    ->where(function ($q) use ($targetSucursalId) {
                        $targetSucursalId === null
                            ? $q->whereNull('sucursal_id')
                            : $q->where('sucursal_id', $targetSucursalId);
                    })
                    ->where('recurrente_anual', $recurrente)
                    ->when($recurrente, fn ($q) => $q->where('dia_mes', $diaMes))
                    ->when(! $recurrente, fn ($q) => $q->where('fecha_inicio', $fechaCarbon->toDateString()))
                    ->exists();

                if (! $yaExiste) {
                    DB::table('bloqueos')->insert([
                        'sucursal_id'      => $targetSucursalId,
                        'procedimiento_id' => null,
                        'tipo'             => 'FERIADO',
                        'fecha_inicio'     => $fechaCarbon->toDateString(),
                        'fecha_fin'        => $fechaCarbon->toDateString(),
                        'hora_inicio'      => null,
                        'hora_fin'         => null,
                        'recurrente_anual' => $recurrente,
                        'dia_mes'          => $diaMes,
                        'motivo'           => $f->nombre,
                        'usuario_id'       => null,
                        'activo'           => true,
                        'created_at'       => $ahora,
                        'updated_at'       => $ahora,
                    ]);
                }
            }
        }

        // Asegurar Día de Cochabamba (14 de septiembre) para la sucursal Cochabamba
        $existeEfemerideCbba = DB::table('bloqueos')
            ->where('sucursal_id', $sucursalId)
            ->where('tipo', 'FERIADO')
            ->where('recurrente_anual', true)
            ->where('dia_mes', '09-14')
            ->exists();

        if (! $existeEfemerideCbba) {
            DB::table('bloqueos')->insert([
                'sucursal_id'      => $sucursalId,
                'procedimiento_id' => null,
                'tipo'             => 'FERIADO',
                'fecha_inicio'     => '2000-09-14',
                'fecha_fin'        => '2000-09-14',
                'hora_inicio'      => null,
                'hora_fin'         => null,
                'recurrente_anual' => true,
                'dia_mes'          => '09-14',
                'motivo'           => 'Día de Cochabamba',
                'usuario_id'       => null,
                'activo'           => true,
                'created_at'       => $ahora,
                'updated_at'       => $ahora,
            ]);
        }

        // Colapsar estado final de eventos_calendario hacia bloqueos
        if (Schema::hasTable('eventos_calendario')) {
            $eventos = DB::table('eventos_calendario')
                ->whereIn('tipo', ['bloqueo', 'desbloqueo'])
                ->orderBy('id', 'asc')
                ->get();

            $finalesPorFecha = [];
            foreach ($eventos as $ev) {
                $finalesPorFecha[$ev->fecha] = $ev;
            }

            foreach ($finalesPorFecha as $fechaStr => $ev) {
                $tipoNuevo = $ev->tipo === 'desbloqueo' ? 'HABILITACION' : 'BLOQUEO';

                $yaExisteOverride = DB::table('bloqueos')
                    ->where('sucursal_id', $sucursalId)
                    ->whereNull('procedimiento_id')
                    ->whereIn('tipo', ['BLOQUEO', 'HABILITACION'])
                    ->where('fecha_inicio', $fechaStr)
                    ->where('fecha_fin', $fechaStr)
                    ->exists();

                if (! $yaExisteOverride) {
                    DB::table('bloqueos')->insert([
                        'sucursal_id'      => $sucursalId,
                        'procedimiento_id' => null,
                        'tipo'             => $tipoNuevo,
                        'fecha_inicio'     => $fechaStr,
                        'fecha_fin'        => $fechaStr,
                        'hora_inicio'      => null,
                        'hora_fin'         => null,
                        'recurrente_anual' => false,
                        'dia_mes'          => null,
                        'motivo'           => $ev->motivo,
                        'usuario_id'       => $ev->usuario_id,
                        'activo'           => true,
                        'created_at'       => $ahora,
                        'updated_at'       => $ahora,
                    ]);
                }
            }
        }

        // 4. Vincular registros sin sucursal_id (incluyendo usuarios existentes)
        if (Schema::hasColumn('users', 'sucursal_id')) {
            DB::table('users')->whereNull('sucursal_id')->update(['sucursal_id' => $sucursalId]);
        }
    }
}
