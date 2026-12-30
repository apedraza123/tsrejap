@extends('layouts.admin')

@section('title', 'Editar Usuario')

@section('content')
<div class="max-w-xl mx-auto space-y-5">
    @if($errors->any())
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.usuarios.update', ['usuario' => $user->id]) }}" method="POST" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        @csrf
        @method('PUT')

        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Control de Accesos</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Editar Usuario — {{ $user->name }}</h2>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <div class="p-6 space-y-4">
            <div>
                <label for="name" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Nombre Completo <span class="text-red-600">*</span></label>
                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
            </div>

            <div>
                <label for="email" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Correo Electrónico <span class="text-red-600">*</span></label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Nueva Contraseña (Opcional)</label>
                    <input id="password" type="password" name="password" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Confirmar Contraseña</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Rol <span class="text-red-600">*</span></label>
                    <select id="role_id" name="role_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                        @foreach($roles as $r)
                            <option
                                value="{{ $r->id }}"
                                {{ (string) old('role_id', $rolActual?->id) === (string) $r->id ? 'selected' : '' }}
                            >
                                {{ $r->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="sucursal_id" class="block text-xs font-bold uppercase tracking-wide text-slate-700 mb-1">Sucursal Asignada</label>
                    <select id="sucursal_id" name="sucursal_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-salvia-600 focus:ring-salvia-600">
                        <option value="">Global / Sin restricción</option>
                        @foreach($sucursales as $suc)
                            <option
                                value="{{ $suc->id }}"
                                {{ (string) old('sucursal_id', $user->sucursal_id) === (string) $suc->id ? 'selected' : '' }}
                            >
                                {{ $suc->departamento }} — {{ $suc->nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.usuarios.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                Cancelar
            </a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition">
                Actualizar Usuario
            </button>
        </div>
    </form>
</div>
@endsection
