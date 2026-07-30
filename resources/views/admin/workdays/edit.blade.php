@extends('layouts.admin')
@section('title','Editar regla de día')

@section('content')
<div class="container">
  <div class="form-section" style="width:100%">
    <h2>Editar regla de día</h2>

    <form method="POST" action="{{ route('admin.workday_rules.update',$workdayRule) }}" id="form-regla">
      @csrf @method('PUT')
      @include('admin.workdays._form', ['workdayRule'=>$workdayRule])
      <div class="btn-container">
        <!-- Agregado id="btn-submit" para validación JS -->
        <button class="btn-registrar" type="submit" id="btn-submit">Actualizar</button>
        <a class="btn-consultar" href="{{ route('admin.workday_rules.index') }}">Volver</a>
      </div>
    </form>
  </div>
</div>
@endsection