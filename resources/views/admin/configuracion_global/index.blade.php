@extends('layouts.admin')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-3xl mx-auto">
        
        <div class="flex items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">
                <i class="fas fa-cogs mr-2 text-blue-600"></i>
                Configuración Global del Sistema
            </h2>
        </div>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 shadow-sm" role="alert">
                <p class="font-bold">¡Éxito!</p>
                <p>{{ session('success') }}</p>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 shadow-sm" role="alert">
                <p class="font-bold">Por favor, corrige los siguientes errores:</p>
                <ul class="list-disc ml-5 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-lg shadow-md overflow-hidden border border-gray-200">
            <div class="p-6">
                <p class="text-gray-600 mb-6 border-b pb-4">
                    Estos valores definen el comportamiento <strong>por defecto</strong> de todos los días, a menos que exista una regla específica o un bloqueo manual.
                </p>

                <form action="{{ route('admin.configuracion.update') }}" method="POST">
                    @csrf
                    
                    <!-- SECCIÓN: CAPACIDAD Y HORARIOS -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2"><i class="fas fa-users-cog mr-2 text-gray-500"></i> Capacidad y Horarios</h3>
                    
                    <div class="mb-6">
                        <label for="capacidad_global" class="block text-sm font-semibold text-gray-700 mb-2">
                            Capacidad Máxima Diaria (Fichas)
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-users text-gray-400"></i>
                            </div>
                            <input type="number" name="capacidad_global" id="capacidad_global" 
                                value="{{ old('capacidad_global', $config->capacidad_global) }}"
                                class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                required min="1">
                        </div>
                        <p class="mt-2 text-xs text-gray-500 italic">
                            * Cantidad de personas que el sistema permitirá registrar por día de forma general.
                        </p>
                    </div>

                    <!-- VENTANA PARA SACAR FICHAS -->
                    <div class="bg-blue-50 border border-blue-200 p-5 rounded-lg mb-6 shadow-sm">
                        <h4 class="text-md font-bold text-blue-800 mb-4 border-b border-blue-200 pb-2">
                            <i class="fas fa-ticket-alt mr-2"></i> Ventana para Sacar Fichas
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="hora_apertura_reserva" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Hora de apertura para sacar fichas
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-clock text-blue-500"></i>
                                    </div>
                                    <input type="time" name="hora_apertura_reserva" id="hora_apertura_reserva" 
                                        value="{{ old('hora_apertura_reserva', \Carbon\Carbon::parse($config->hora_apertura_reserva)->format('H:i')) }}"
                                        class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2 bg-white"
                                        required>
                                </div>
                                <p class="mt-2 text-xs text-gray-500 italic">
                                    * A partir de esta hora el ciudadano podrá ingresar al sistema a reservar.
                                </p>
                            </div>

                            <div>
                                <label for="hora_cierre_reserva" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Hora de cierre para sacar fichas
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-ban text-red-400"></i>
                                    </div>
                                    <input type="time" name="hora_cierre_reserva" id="hora_cierre_reserva" 
                                        value="{{ old('hora_cierre_reserva', \Carbon\Carbon::parse($config->hora_cierre_reserva)->format('H:i')) }}"
                                        class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2 bg-white"
                                        required>
                                </div>
                                <p class="mt-2 text-xs text-gray-500 italic">
                                    * A partir de esta hora el sistema dejará de aceptar nuevas reservas.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- HORARIO DE ATENCIÓN -->
                    <div class="bg-green-50 border border-green-200 p-5 rounded-lg mb-6 shadow-sm">
                        <h4 class="text-md font-bold text-green-800 mb-4 border-b border-green-200 pb-2">
                            <i class="fas fa-user-check mr-2"></i> Horario de Atención
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="hora_inicio_global" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Inicio de atención
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-play text-green-500"></i>
                                    </div>
                                    <input type="time" name="hora_inicio_global" id="hora_inicio_global" 
                                        value="{{ old('hora_inicio_global', \Carbon\Carbon::parse($config->hora_inicio_global)->format('H:i')) }}"
                                        class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm border p-2 bg-white"
                                        required>
                                </div>
                                <p class="mt-2 text-xs text-gray-500 italic">
                                    * Hora en la que los funcionarios comienzan a llamar la primera ficha.
                                </p>
                            </div>

                            <div>
                                <label for="hora_corte_global" class="block text-sm font-semibold text-gray-700 mb-2">
                                    Fin de atención
                                </label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-stop text-red-500"></i>
                                    </div>
                                    <input type="time" name="hora_corte_global" id="hora_corte_global" 
                                        value="{{ old('hora_corte_global', \Carbon\Carbon::parse($config->hora_corte_global)->format('H:i')) }}"
                                        class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-green-500 focus:border-green-500 sm:text-sm border p-2 bg-white"
                                        required>
                                </div>
                                <p class="mt-2 text-xs text-gray-500 italic">
                                    * Hora en la que finaliza la atención al público.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- NUEVO: Minutos por ficha integrado en Capacidad y Horarios -->
                    <div class="mb-8">
                        <label for="minutos_por_ficha" class="block text-sm font-semibold text-gray-700 mb-2">
                            Minutos por Ficha
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-stopwatch text-gray-400"></i>
                            </div>
                            <input type="number" name="minutos_por_ficha" id="minutos_por_ficha" 
                                value="{{ old('minutos_por_ficha', $config->minutos_por_ficha) }}"
                                class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                required min="1" max="60">
                        </div>
                        <p class="mt-2 text-xs text-gray-500 italic">
                            * Tiempo estimado de atención por cada ficha para el cálculo de bloques y turnos.
                        </p>
                    </div>

                    <!-- SECCIÓN: MOTOR DE DISPONIBILIDAD -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2 mt-8"><i class="fas fa-calendar-alt mr-2 text-gray-500"></i> Motor de Disponibilidad</h3>
                    
                    <div class="mb-6">
                        <label for="modo_reserva" class="block text-sm font-semibold text-gray-700 mb-2">
                            Modo de Reserva
                        </label>
                        <div class="relative">
                            <select name="modo_reserva" id="modo_reserva" onchange="toggleDiasVisibles()"
                                class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2 bg-white">
                                <option value="0" {{ old('modo_reserva', $config->modo_reserva) == '0' ? 'selected' : '' }}>
                                    Modo Tradicional (El ciudadano elige la fecha)
                                </option>
                                <option value="1" {{ old('modo_reserva', $config->modo_reserva) == '1' ? 'selected' : '' }}>
                                    Modo Siguiente Día Hábil (El sistema asigna el siguiente día hábil)
                                </option>
                            </select>
                        </div>
                        
                        <!-- Bloque de ayuda explicativo para el administrador -->
                        <div class="mt-3 p-3 bg-gray-50 border border-gray-200 rounded-md text-sm text-gray-600">
                            <p class="mb-2"><strong class="text-gray-800">Modo Tradicional:</strong> El ciudadano podrá seleccionar la fecha dentro del calendario.</p>
                            <p><strong class="text-gray-800">Modo Siguiente Día Hábil:</strong> El sistema ocultará el calendario y asignará automáticamente el siguiente día hábil disponible.</p>
                        </div>
                    </div>

                    <div class="mb-8" id="div_dias_visibles">
                        <label for="dias_habiles_visibles" class="block text-sm font-semibold text-gray-700 mb-2">
                            Días Hábiles Visibles en Calendario
                        </label>
                        <div class="relative">
                            <select name="dias_habiles_visibles" id="dias_habiles_visibles" 
                                class="block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2 bg-white">
                                @for($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" {{ old('dias_habiles_visibles', $config->dias_habiles_visibles) == $i ? 'selected' : '' }}>
                                        {{ $i }} {{ $i == 1 ? 'día hábil' : 'días hábiles' }} a futuro
                                    </option>
                                @endfor
                            </select>
                        </div>
                        <p class="mt-2 text-xs text-gray-500 italic">
                            * Válido solo en Modo Tradicional. Límite de 5 días basado en la vigencia del código de apostilla.
                        </p>
                    </div>

                    <!-- SECCIÓN: SEGURIDAD DE LA PRE-RESERVA -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b pb-2 mt-8"><i class="fas fa-lock mr-2 text-gray-500"></i> Seguridad de la Pre-reserva</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                        <div>
                            <label for="ttl_prereserva" class="block text-sm font-semibold text-gray-700 mb-2">
                                Vigencia Pre-reserva (min)
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-hourglass-half text-gray-400"></i>
                                </div>
                                <input type="number" name="ttl_prereserva" id="ttl_prereserva" 
                                    value="{{ old('ttl_prereserva', $config->ttl_prereserva) }}"
                                    class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                    required min="1" max="60">
                            </div>
                            <p class="mt-2 text-xs text-gray-500 italic">
                                * Tiempo máximo que una pre-reserva permanece activa antes de expirar automáticamente.
                            </p>
                        </div>

                        <div>
                            <label for="max_prereservas_vencidas" class="block text-sm font-semibold text-gray-700 mb-2">
                                Máx. Pre-reservas Vencidas
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-ban text-gray-400"></i>
                                </div>
                                <input type="number" name="max_prereservas_vencidas" id="max_prereservas_vencidas" 
                                    value="{{ old('max_prereservas_vencidas', $config->max_prereservas_vencidas) }}"
                                    class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                    required min="1" max="10">
                            </div>
                            <p class="mt-2 text-xs text-gray-500 italic">
                                * Si el ciudadano acumula este número de pre-reservas expiradas será bloqueado.
                            </p>
                        </div>

                        <div>
                            <label for="horas_bloqueo_temporal" class="block text-sm font-semibold text-gray-700 mb-2">
                                Horas de Bloqueo Temporal
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-user-clock text-gray-400"></i>
                                </div>
                                <input type="number" name="horas_bloqueo_temporal" id="horas_bloqueo_temporal" 
                                    value="{{ old('horas_bloqueo_temporal', $config->horas_bloqueo_temporal) }}"
                                    class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                    required min="1" max="168">
                            </div>
                            <p class="mt-2 text-xs text-gray-500 italic">
                                * Tiempo durante el cual el ciudadano no podrá generar nuevas pre-reservas.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-end space-x-3 bg-gray-50 p-4 -mx-6 -mb-6 mt-6">
                        <a href="{{ route('admin.dashboard') }}" class="text-gray-600 hover:text-gray-800 text-sm font-medium">
                            Cancelar
                        </a>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded-md shadow-lg transition duration-200 flex items-center">
                            <i class="fas fa-save mr-2"></i>
                            Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-8 bg-blue-50 border-l-4 border-blue-400 p-4">
            <div class="flex">
                <div class="flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-400"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm text-blue-700 italic">
                        Nota: Los cambios realizados aquí se aplicarán a todas las fechas futuras que no tengan una 
                        <a href="{{ route('admin.workday_rules.index') }}" class="underline font-bold hover:text-blue-800">regla de día</a> 
                        específica.
                    </p>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    // Función para mostrar/ocultar el selector de días hábiles según el modo de reserva
    function toggleDiasVisibles() {
        const modoSelect = document.getElementById('modo_reserva');
        const divDiasVisibles = document.getElementById('div_dias_visibles');
        
        if (modoSelect.value === '1') {
            // En este modo el sistema calcula automáticamente el siguiente día hábil disponible.
            divDiasVisibles.style.display = 'none';
        } else {
            // Si es Tradicional, lo mostramos para que elijan de 1 a 5
            divDiasVisibles.style.display = 'block';
        }
    }

    // Ejecutamos la función apenas cargue la página por si recargan con un valor previo
    document.addEventListener('DOMContentLoaded', toggleDiasVisibles);
</script>
@endsection