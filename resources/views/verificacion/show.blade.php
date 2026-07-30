{{-- resources/views/verificacion/show.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container" style="max-width:780px">
  <h1 class="mb-3">Resultado de verificación</h1>

  <div class="mb-3">
    <strong>Código:</strong> <code>{{ $code }}</code>
  </div>

  @if(!$ok)
    <div class="alert alert-danger">No se encontró ninguna reserva con este código.</div>
  @else
    <div class="card">
      <div class="card-body">
        <div class="mb-2">
          <span class="badge bg-secondary">Válido</span>
        </div>
        <dl class="row">
          <dt class="col-sm-4">Nº de ficha</dt>
          <dd class="col-sm-8">{{ $ficha->numero_ficha }}</dd>

          <dt class="col-sm-4">Fecha de reserva</dt>
          <dd class="col-sm-8">{{ optional($ficha->fecha_reserva)->format('Y-m-d') }}</dd>

          <dt class="col-sm-4">Servicio</dt>
          <dd class="col-sm-8">{{ $ficha->servicio->nombre ?? '—' }}</dd>

          <dt class="col-sm-4">Estado</dt>
          <dd class="col-sm-8">{{ $ficha->estado->nombre ?? '—' }}</dd>

          <dt class="col-sm-4">CI</dt>
          <dd class="col-sm-8">
            {{ $ficha->persona->ci ?? '' }}@if($ficha->persona?->ci_ext) - {{ $ficha->persona->ci_ext }} @endif
          </dd>

          <dt class="col-sm-4">Nombre</dt>
          <dd class="col-sm-8">
            {{ trim(($ficha->persona->nombre ?? '').' '.($ficha->persona->apellido_paterno ?? '').' '.($ficha->persona->apellido_materno ?? '')) }}
          </dd>

          @if($ficha->atendidoPor || $ficha->atendido_en)
          <dt class="col-sm-4">Atendido</dt>
          <dd class="col-sm-8">
            {{ $ficha->atendidoPor?->name ?? '—' }}
            @if($ficha->atendido_en) ({{ $ficha->atendido_en->format('Y-m-d H:i') }}) @endif
          </dd>
          @endif
        </dl>
      </div>
    </div>
  @endif

  <div class="mt-3">
    <a href="{{ route('verificar.form') }}" class="btn btn-link">&larr; Nueva verificación</a>
  </div>
</div>
@endsection