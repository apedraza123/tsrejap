@extends('layouts.admin')
@section('title','Nueva regla de día')

@section('content')
<div class="container">
  <div class="form-section" style="width:100%">
    <h2>Nueva regla de día</h2>

    <form method="POST" action="{{ route('admin.workday_rules.store') }}" id="form-regla">
      @csrf
      @include('admin.workdays._form')
      <div class="btn-container">
        <!-- Agregado id="btn-submit" para validación JS -->
        <button class="btn-registrar" type="submit" id="btn-submit">Guardar</button>
        <a class="btn-consultar" href="{{ route('admin.workday_rules.index') }}">Volver</a>
      </div>
    </form>
  </div>
</div>
@endsection