@extends('layouts.admin')

@section('title', 'Editar Regla por Fecha')

@section('content')
<div class="max-w-2xl mx-auto">
    <form method="POST" action="{{ route('admin.workday_rules.update', $workdayRule) }}" id="form-regla" data-workday-form class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        @csrf
        @method('PUT')

        <div class="bg-institucional-header px-6 py-4 text-white">
            <span class="text-xs uppercase tracking-wider text-arena-300 font-semibold">Excepción de Agenda</span>
            <h2 class="text-lg font-bold text-white mt-0.5">Editar Regla — {{ $workdayRule->fecha->format('d/m/Y') }}</h2>
        </div>
        <div class="tricolor-bar" aria-hidden="true"></div>

        <div class="p-6">
            @include('admin.workdays._form', ['workdayRule' => $workdayRule])
        </div>

        <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <a href="{{ route('admin.workday_rules.index') }}" class="px-4 py-2 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold transition">
                Volver
            </a>
            <button type="submit" id="btn-submit" class="px-5 py-2 rounded-lg bg-salvia-600 hover:bg-salvia-700 text-white text-xs font-bold uppercase tracking-wider shadow-sm transition disabled:opacity-50">
                Actualizar Regla
            </button>
        </div>
    </form>
</div>
@endsection
