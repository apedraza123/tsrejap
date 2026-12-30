@extends('layouts.admin')

@section('title','Panel de administración')

@section('content')
<div class="adm-container">
  <h1 class="h1">Panel de administración</h1>
  <p class="adm-subtitle">Seleccione el módulo que desea gestionar.</p>

  <h2 class="h2">Gestión</h2>
  <section class="cards cards-3">
    {{-- Usuarios --}}
    <a href="{{ route('admin.usuarios.index') }}" class="card">
      <h3>Usuarios</h3>
      <div class="muted">Gestión de usuarios del sistema</div>
    </a>

    {{-- Calendario --}}
    <a href="{{ route('admin.calendario.view') }}" class="card">
      <h3>Calendario</h3>
      <div class="muted">Administrar agenda y reservas</div>
    </a>

    {{-- Fichas --}}
    <a href="{{ route('admin.fichas.index') }}" class="card">
      <h3>Fichas</h3>
      <div class="muted">Revisión y cambio de estados</div>
    </a>

    {{-- Reportes de Fichas --}}
    <a href="{{ route('admin.fichas.reportes') }}" class="card">
      <h3>Reportes de fichas</h3>
      <div class="muted">Resumen por día, mes y año</div>
    </a>

    {{-- NUEVO: Gestión de Prioridades --}}
    <a href="{{ route('admin.prioridades.index') }}" class="card" style="border-left: 4px solid #2563eb;">
      <h3>Prioridades de Atención</h3>
      <div class="muted">Configurar categorías, colores y orden (Lógica 2:1)</div>
    </a>
    
    {{-- Reglas por fecha --}}
    <a href="{{ route('admin.workday_rules.index') }}" class="card">
      <h3>Reglas por fecha</h3>
      <div class="muted">Apertura, cierre y capacidad diaria</div>
    </a>

    {{-- Servicio --}}
    <a href="{{ route('admin.servicios.index') }}" class="card">
      <h3>Servicios</h3>
      <div class="muted">Gestión de servicios ofrecidos</div>
    </a>

    {{-- Requisito --}}
    <a href="{{ route('admin.requisitos.index') }}" class="card">
      <h3>Requisitos</h3>
      <div class="muted">Gestión de requisitos por servicio</div>
    </a>
    
   {{-- Auditoría OTP --}}
    <a href="{{ route('admin.otp_auditoria.index') }}" class="card" style="border-left: 4px solid #f59e0b;">
        <h3>Auditoría OTP</h3>
        <div class="muted">Rastreo de códigos y validaciones</div>
    </a>

  </section>
</div>
@endsection