@extends('layouts.admin')

@section('title', 'Usuarios y Roles')

@section('content')
<div class="space-y-5">
    @if(session('success'))
        <div class="rounded-xl bg-salvia-50 border border-salvia-300 p-4 text-sm text-salvia-900 font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800 font-medium">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Funcionarios Registrados</h2>
            <p class="text-xs text-slate-500">Administración de cuentas, asignación de sucursal, roles y estado de acceso.</p>
        </div>
        <a
            href="{{ route('admin.usuarios.create') }}"
            class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition"
        >
            + Nuevo Usuario
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Correo Institucional</th>
                        <th>Rol</th>
                        <th>Distrito / Sucursal</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($usuarios as $u)
                        <tr>
                            <td class="whitespace-nowrap font-mono text-xs text-slate-500">#{{ $u->id }}</td>
                            <td class="font-semibold text-slate-900">{{ $u->name }}</td>
                            <td class="text-xs text-slate-600">{{ $u->email }}</td>
                            <td>
                                <span class="px-2.5 py-0.5 rounded-full bg-salvia-50 text-salvia-800 border border-salvia-200 text-xs font-semibold">
                                    {{ $u->getRoleNames()->implode(', ') ?: 'Sin rol' }}
                                </span>
                            </td>
                            <td class="text-xs text-slate-600">
                                {{ $u->sucursal ? ($u->sucursal->departamento . ' — ' . $u->sucursal->nombre) : 'Global / Central' }}
                            </td>
                            <td>
                                @if($u->active)
                                    <span class="badge-estado atendido">Activo</span>
                                @else
                                    <span class="badge-estado cancelado">Inactivo</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <a
                                        href="{{ route('admin.usuarios.edit', $u->id) }}"
                                        class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold transition"
                                    >
                                        Editar
                                    </a>

                                    @if(auth()->id() !== $u->id)
                                        <form action="{{ route('admin.usuarios.toggle-active', $u->id) }}" method="POST">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="px-2.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $u->active ? 'bg-arena-100 hover:bg-arena-200 text-arena-700' : 'bg-salvia-50 hover:bg-salvia-100 text-salvia-700' }}"
                                            >
                                                {{ $u->active ? 'Desactivar' : 'Activar' }}
                                            </button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.usuarios.destroy', $u->id) }}"
                                            data-confirm="¿Confirma eliminar permanentemente a este usuario?"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 text-xs font-semibold transition">
                                                Eliminar
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400 italic px-1">(Sesión actual)</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-10 text-sm text-slate-500">
                                No hay usuarios registrados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
            {{ $usuarios->links() }}
        </div>
    </div>
</div>
@endsection
