@extends('layouts.app')

@section('content')
<div class="container">
  @if(session('error'))
    <div class="alert alert-danger" style="text-align:center; margin-top:15px;">
      {{ session('error') }}
    </div>
  @endif

  <div class="form-section" id="form-section">
    <h2>Consulta de Reserva</h2>

    <form id="consultaForm" method="POST" action="{{ route('consulta.buscar.json') }}">
      @csrf

      <div class="form-group">
        <label for="ci">Documento de Identidad</label>

        <div class="ci-container" style="display:flex; gap:8px; align-items:center; margin-bottom: 10px;">
          <select id="tipo_documento_selector" name="tipo_documento" style="padding: 10px; border-radius: 6px; border: 1px solid #ccc; background: #f9f9f9; font-weight: bold; color: #374151;">
              <option value="CI">CI</option>
              <option value="PASAPORTE">PASAPORTE</option>
              <option value="CE">C. EXT.</option>
          </select>

         <input
            type="text"
            id="ci"
            name="ci"
            placeholder="Número de documento"
            value="{{ old('ci') }}"
            required
            autocomplete="off"
            style="flex: 1; text-transform: uppercase;"
          >
          <input
            type="text"
            id="ci_ext"
            name="ci_ext"
            placeholder="Ext."
            maxlength="5"
            style="width:90px; display:none; text-transform: uppercase;"
            autocomplete="off"
            oninput="this.value=this.value.replace(/[^0-9A-Za-z]/g,'').toUpperCase().slice(0,5)"
          >
        </div>

        <small id="ci-error" style="color:red; display:none; font-weight: bold;">
          Por favor, ingrese un número de documento válido (mínimo 5 caracteres).
        </small>
        <small id="ayuda-ext" style="color:#64748b; display:block; margin-top: 5px;">
          El complemento es opcional (Ej: 1B, 2A).
        </small>
      </div>

      <div class="form-group">
        <button type="submit" class="btn-consultar">Buscar Ficha</button>
      </div>
    </form>
  </div>

  <div id="result-section" class="result-section" style="display:none; margin-top:20px;">
    <h2>Resultado de la Búsqueda</h2>
    
    <div style="background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px;">
        <p style="margin-bottom: 8px;"><strong>Nombre Completo:</strong> <span id="res-nombre" style="color: #1e293b;"></span></p>
        <p style="margin-bottom: 8px;"><strong id="res-label-doc">Documento:</strong> <span id="res-ci" style="color: #1e293b; font-weight: bold;"></span></p>
        <p style="margin-bottom: 8px;"><strong>Servicio:</strong> <span id="res-servicio" style="color: #2563eb; font-weight: bold;"></span></p>
        <p style="margin-bottom: 8px;"><strong>Fecha de Reserva:</strong> <span id="res-fecha" style="color: #1e293b;"></span></p>
        <p style="margin-bottom: 8px;"><strong>Número de Ficha:</strong> <span id="res-ficha" style="font-size: 1.2rem; font-weight: 900; color: #d97706;"></span></p>
        <p style="margin-bottom: 0;"><strong>Estado:</strong> <span id="res-estado" style="font-weight: bold;"></span></p>
    </div>

    <div style="display:flex; gap:15px; justify-content: center;">
      <button id="nuevaBusquedaBtn" type="button" class="btn-consultar" style="background: #64748b; border: none;">Nueva Búsqueda</button>
      
      <a id="btnDescargarPdf" 
         href="#" 
         data-pdf-base="{{ route('reserva.pdf') }}" 
         target="_blank" 
         class="btn-consultar" 
         style="display:none; background:#16a34a; color:#fff; text-decoration: none; text-align: center;">
        ⬇️ Descargar Ticket PDF
      </a>
    </div>
  </div>

  <div class="logo-section" style="text-align: center; margin-top: 30px;">
    <img src="{{ asset('img/LogoSegundo.png') }}" alt="Logo Institucional" style="max-width: 200px; opacity: 0.8;">
  </div>
</div>
@endsection

@section('scripts')
  @vite('resources/js/consulta.js')
@endsection