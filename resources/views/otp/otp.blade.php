@extends('layouts.app')

@section('content')
<style>
    /* Estilos forzados para garantizar que se vean como botones */
    .btn-confirmar-otp {
        background-color: #004a99; /* Azul institucional */
        color: #ffffff !important;
        border: none;
        padding: 14px 20px;
        font-size: 16px;
        font-weight: bold;
        border-radius: 8px;
        cursor: pointer;
        width: 100%;
        display: block;
        text-align: center;
        text-decoration: none;
        transition: background-color 0.3s;
        box-sizing: border-box;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .btn-confirmar-otp:hover {
        background-color: #003673;
    }

    .btn-volver-inicio {
        background-color: #f3f4f6;
        color: #4b5563 !important;
        border: 1px solid #d1d5db;
        padding: 12px 20px;
        font-size: 15px;
        font-weight: bold;
        border-radius: 8px;
        cursor: pointer;
        width: 100%;
        display: block;
        text-align: center;
        text-decoration: none;
        transition: all 0.3s;
        box-sizing: border-box;
    }
    .btn-volver-inicio:hover {
        background-color: #e5e7eb;
        color: #1f2937 !important;
    }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0" style="background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div class="card-body p-4 text-center">

                    <div class="mb-4" style="margin-bottom: 20px;">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="60"
                             height="60"
                             fill="#004a99"
                             class="bi bi-envelope-check"
                             viewBox="0 0 16 16"
                             style="margin: 0 auto;">
                            <path d="M2 2a2 2 0 0 0-2 2v8.01A2 2 0 0 0 2 14h5.5a.5.5 0 0 0 0-1H2a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3.5a.5.5 0 0 0 1 0V4a2 2 0 0 0-2-2H2Zm3.708 6.208L1 11.105V5.383l4.708 2.825ZM1 4.217V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v.217l-7 4.2-7-4.2Z"/>
                            <path d="M16 12.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Zm-1.993-1.679a.5.5 0 0 0-.686.172l-1.17 1.95-.547-.547a.5.5 0 0 0-.708.708l.774.773a.75.75 0 0 0 1.174-.144l1.335-2.226a.5.5 0 0 0-.172-.686Z"/>
                        </svg>
                    </div>

                    <h3 class="mb-3 fw-bold" style="color: #333; margin-bottom: 15px;">
                        Verificación de Seguridad
                    </h3>

                    <p class="text-muted mb-4" style="color: #666; font-size: 14px; margin-bottom: 25px;">
                        Hemos enviado un código de verificación de <strong>6 dígitos</strong>
                        al correo electrónico registrado en su solicitud.
                        Ingréselo para confirmar su reserva.
                    </p>

                    {{-- Mensajes del sistema --}}
                    @if(session('error'))
                        <div class="alert alert-danger" style="background: #fee2e2; color: #991b1b; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success" style="background: #dcfce7; color: #166534; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
                            {{ session('success') }}
                        </div>
                    @endif

                    <form action="{{ route('otp.verificar', $preReserva->uuid) }}" method="POST">
                        @csrf

                        <div class="mb-4" style="margin-bottom: 25px;">
                            <input
                                id="codigo"
                                type="tel"
                                name="codigo"
                                value="{{ old('codigo') }}"
                                class="form-control form-control-lg text-center fw-bold fs-4 @error('codigo') is-invalid @enderror"
                                placeholder="000000"
                                maxlength="6"
                                minlength="6"
                                size="6"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                autocomplete="one-time-code"
                                style="width: 100%; padding: 15px; font-size: 24px; text-align: center; letter-spacing: 5px; border: 2px solid #cbd5e1; border-radius: 8px;"
                                required
                                autofocus>

                            @if($errors->has('codigo') || $errors->has('otp'))
                                <div class="invalid-feedback fw-bold mt-2" style="color: #dc2626; margin-top: 8px;">
                                    {{ $errors->first('codigo') ?: $errors->first('otp') }}
                                </div>
                            @endif
                        </div>

                        {{-- Botón 1: Confirmar Reserva (Azul bonito) --}}
                        <button type="submit" class="btn-confirmar-otp">
                            Confirmar Reserva
                        </button>
                    </form>

                    {{-- Reenviar OTP --}}
                    <form action="{{ route('otp.reenviar', $preReserva->uuid) }}" method="POST" style="margin-top: 12px;">
                        @csrf
                        <button type="submit" class="btn-volver-inicio">
                            Reenviar código
                        </button>
                    </form>

                    {{-- Botón 2: Ir al inicio (Gris) --}}
                    <div class="mt-4 pt-3 border-top" style="margin-top: 30px; border-top: 1px solid #e5e7eb; padding-top: 20px;">
                        <p class="text-muted small mb-3" style="color: #6b7280; font-size: 13px; margin-bottom: 15px;">
                            ¿No recibió el código o desea iniciar nuevamente el proceso?
                        </p>

                        <a href="{{ route('reserva.index') }}" class="btn-volver-inicio">
                            Ir al inicio
                        </a>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const codigo = document.getElementById('codigo');
    if (codigo) {
        codigo.addEventListener('input', function () {
            this.value = this.value.replace(/\D/g, '').slice(0, 6);
        });
    }
});
</script>
@endsection