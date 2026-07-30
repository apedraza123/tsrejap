{{-- resources/views/verificacion/form.blade.php --}}
@extends('layouts.app')

@section('content')
<div class="container" style="max-width:640px">
  <h1 class="mb-3">Verificar reserva</h1>
  <form action="{{ route('verificar.show', ['code'=>'CODE_PLACEHOLDER']) }}" 
        method="GET" 
        onsubmit="
          event.preventDefault();
          const code = document.getElementById('code').value.trim();
          if(!code){ return; }
          window.location.href = '{{ route('verificar.show','__X__') }}'.replace('__X__', encodeURIComponent(code));
        ">
    <div class="mb-3">
      <label for="code" class="form-label">Código de verificación</label>
      <input id="code" name="code" type="text" class="form-control" value="{{ $code ?? '' }}" placeholder="Ej: A1B2C3D4E5" maxlength="16" autocomplete="off">
    </div>
    <button class="btn btn-primary">Verificar</button>
  </form>
</div>
@endsection
