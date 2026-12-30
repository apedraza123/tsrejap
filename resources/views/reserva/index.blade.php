@extends('layouts.app')

@section('title', 'Solicitud de Ficha')

@section('content')
<div id="reserva-root" class="public-container">
     <div class="form-section">
        <h2>Registro de Solicitud</h2>
        <form action="{{ route('reserva.store') }}" method="POST">
            @csrf

            <div class="form-group" style="border: 1px solid #2563eb; padding: 15px; border-radius: 8px; margin-bottom: 20px; background-color: #f0f7ff;">
                <p style="color: #2563eb; font-weight: bold; margin-top: 0; margin-bottom: 10px;">1. Tipo de Trámite</p>
                
                <label for="servicio_id" style="font-weight:bold; color:#333;">Seleccione Servicio <span class="req">*</span></label>
                <select id="servicio_id" name="servicio_id" required class="form-control" style="width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:4px;">
                    <option value="">-- Seleccione --</option>
                    @foreach($servicios as $servicio)
                        <option value="{{ $servicio->id }}" {{ old('servicio_id') == $servicio->id ? 'selected' : '' }}>
                            {{ $servicio->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('servicio_id') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div id="seccion-apostilla-dinamica" style="display:none; border: 1px solid #2563eb; padding: 15px; border-radius: 8px; margin-bottom: 20px; background-color: #f0f7ff;">
                <p style="color: #2563eb; font-weight: bold; margin-top: 0;">Paso 1: Verificación de Apostilla</p>
                
                <div class="form-group">
                    <label for="codigo_apostilla">Código de Verificación de Apostilla <span class="req">*</span></label>
                    <input type="text" id="codigo_apostilla" name="codigo_apostilla" value="{{ old('codigo_apostilla') }}" placeholder="Ingrese el código de Cancillería" maxlength="9" style="text-transform: uppercase;">
                    @error('codigo_apostilla') <small style="color:red; display:block;">{{ $message }}</small> @enderror
                </div>

                <div class="form-group">
                    <label for="fecha_emision_apostilla">Fecha de Emisión del Código <span class="req">*</span></label>
                    <input type="date" id="fecha_emision_apostilla" name="fecha_emision_apostilla" value="{{ old('fecha_emision_apostilla') }}" class="form-control" max="{{ date('Y-m-d') }}">
                    <small style="color:red; display:block; margin-top:5px;">* El código debe tener menos de 120 horas de antigüedad al momento de su cita.</small>
                    @error('fecha_emision_apostilla') <small style="color:red; display:block;">{{ $message }}</small> @enderror
                </div>
            </div>

            <div class="form-group" id="requisitos-container" style="display:none;">
                <label><strong>Declaración Jurada:</strong></label>
                <div id="lista-requisitos" class="checkbox-grid"></div>
            </div>

            <div class="form-group" style="border: 1px solid #2563eb; padding: 15px; border-radius: 8px; margin-bottom: 20px; background-color: #f0f7ff;">
                <p style="color: #2563eb; font-weight: bold; margin-top: 0; margin-bottom: 10px;">2. Tipo de Atención</p>

                <label for="tipo_persona_id" style="font-weight:bold; color:#333;">¿Requiere Atención Preferencial? <span class="req">*</span></label>
                <select name="tipo_persona_id" id="tipo_persona_id" required disabled class="form-control" style="width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:4px;">
                    @foreach($tiposPersonas as $tipo)
                        <option value="{{ $tipo->id }}" data-sigla="{{ $tipo->sigla }}" {{ (old('tipo_persona_id') == $tipo->id || $tipo->sigla == 'G') ? 'selected' : '' }}>
                            {{ $tipo->nombre }} 
                            @if($tipo->sigla !== 'G') (Adulto mayor, Mujer Embarazada, Capacidades Diferentes) @endif
                        </option>
                    @endforeach
                </select>
                @error('tipo_persona_id') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group">
                <label for="nombre">Nombres <span class="req">*</span></label>
                <input type="text" id="nombre" name="nombre" class="solo-letras" value="{{ old('nombre') }}" pattern="^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]+$" disabled required>
                @error('nombre') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group">
                <label for="apellido_paterno">Apellido Paterno <span class="req">*</span></label>
                <input type="text" id="apellido_paterno" name="apellido_paterno" class="solo-letras" value="{{ old('apellido_paterno') }}" pattern="^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]+$" disabled required>
                @error('apellido_paterno') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group">
                <label for="apellido_materno">Apellido Materno <span class="req">*</span></label>
                <input type="text" id="apellido_materno" name="apellido_materno" class="solo-letras" value="{{ old('apellido_materno') }}" pattern="^[A-Za-zÁÉÍÓÚÜáéíóúüÑñ\s'\-]+$" disabled required>
                @error('apellido_materno') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group">
                <label for="tipo_documento">Tipo de Documento <span class="req">*</span></label>
                <select id="tipo_documento" name="tipo_documento_id" class="form-control" style="width:100%; padding:8px; margin-top:5px; border:1px solid #ccc; border-radius:4px;" disabled required>
                    @foreach($tiposDocumentos as $doc)
                        <option value="{{ $doc->id }}" data-sigla="{{ $doc->sigla }}" {{ (old('tipo_documento_id') == $doc->id || $doc->sigla == 'CI') ? 'selected' : '' }}>
                            {{ $doc->nombre }}
                        </option>
                    @endforeach
                </select>
                @error('tipo_documento_id') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group">
                <label for="ci" id="label_documento">Número de Documento <span class="req">*</span></label>
                <div class="ci-container" style="display:flex; gap:8px; align-items:center;">
                    <input type="text" id="ci" name="ci" value="{{ old('ci') }}" placeholder="Ingrese su número" disabled required autocomplete="off" style="text-transform: uppercase;">
                    <input type="text" id="ci_ext" name="ci_ext" value="{{ old('ci_ext') }}" placeholder="Ext. (Opcional)" maxlength="5" style="width:90px;" disabled autocomplete="off">
                </div>
                <small id="ci-error" style="color:red;display:none;">El documento no es válido.</small>
                @error('ci') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group">
                <label for="email">Correo Electrónico <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="ejemplo@correo.com (Aquí recibirá su código)" class="form-control" disabled required autocomplete="email">
                <small style="color: #2563eb; display:block; margin-top:5px;">⚠️ Asegúrese de escribirlo correctamente. Aquí le enviaremos el código de seguridad.</small>
                @error('email') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group" id="fecha-container" style="display:none;">
                <label for="fecha">Seleccione Fecha <span class="req">*</span></label>
                <input type="text" id="fecha" name="fecha" value="{{ old('fecha') }}" data-old-date="{{ old('fecha') }}" placeholder="Seleccione una fecha" required readonly>
                <small class="req-note">Los campos con asterisco (*) son obligatorios.</small>
                @error('fecha') <small style="color:red; display:block;">{{ $message }}</small> @enderror
            </div>

            <div class="form-group" style="display: flex; justify-content: center; margin-bottom: 20px;">
                <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.key') }}" data-callback="actualizarEstadoBoton"></div>
            </div>

            @error('cf-turnstile-response')
            <div style="color: red; text-align: center; margin-bottom: 10px;">Por favor, complete el captcha de seguridad.</div>
            @enderror

            <div class="btn-container">
                <button type="submit" class="btn-registrar" disabled id="btn-registrar">Solicitar Código</button>
            </div>
        </form>

        @if(session('error'))
            <div class="alert alert-danger" style="text-align:center; margin-top:15px; color: red;">
                {{ session('error') }}
            </div>
        @endif
    </div>

      <div class="logo-section">
        <img src="{{ asset('img/LogoSegundo.png') }}" alt="Logo Institucional">
    </div>

</div>
@endsection

@section('scripts')
    @vite('resources/js/reserva.js')
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>

    @if(session('pdf_url'))
<script>
    document.addEventListener("DOMContentLoaded", function () {
        window.open(@json(session('pdf_url')), "_blank");
    });
</script>
@endif
@endsection

