@extends('layouts.app')

@section('title', 'Panel Institucional')

@section('content')
<div class="max-w-lg mx-auto bg-white border border-slate-200 rounded-2xl shadow-sm p-6 text-center space-y-4">
    <h1 class="text-lg font-bold text-slate-900">Sistema de Gestión de Fichas</h1>
    <p class="text-sm text-slate-600">Seleccione el panel correspondiente a su perfil institucional.</p>
    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
        <a href="{{ route('dashboard') }}" class="px-5 py-2.5 rounded-xl bg-salvia-600 hover:bg-salvia-700 text-white text-sm font-bold transition">
            Ir a mi Panel
        </a>
        <a href="{{ route('reserva.index') }}" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold transition">
            Portal Público
        </a>
    </div>
</div>
@endsection
