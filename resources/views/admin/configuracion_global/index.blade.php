@extends('layouts.admin')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-2xl mx-auto">
        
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

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                        <div>
                            <label for="hora_inicio_global" class="block text-sm font-semibold text-gray-700 mb-2">
                                Hora de Apertura
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-play text-green-500"></i>
                                </div>
                                <input type="time" name="hora_inicio_global" id="hora_inicio_global" 
                                    value="{{ old('hora_inicio_global', \Carbon\Carbon::parse($config->hora_inicio_global)->format('H:i')) }}"
                                    class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                    required>
                            </div>
                            <p class="mt-2 text-xs text-gray-500 italic">
                                * A partir de esta hora el ciudadano podrá iniciar una reserva.
                            </p>
                        </div>

                        <div>
                            <label for="hora_corte_global" class="block text-sm font-semibold text-gray-700 mb-2">
                                Hora de Cierre
                            </label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-stop text-red-500"></i>
                                </div>
                                <input type="time" name="hora_corte_global" id="hora_corte_global" 
                                    value="{{ old('hora_corte_global', \Carbon\Carbon::parse($config->hora_corte_global)->format('H:i')) }}"
                                    class="pl-10 block w-full border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm border p-2"
                                    required>
                            </div>
                            <p class="mt-2 text-xs text-gray-500 italic">
                                * A partir de esta hora el sistema dejará de aceptar nuevas reservas.
                            </p>
                        </div>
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