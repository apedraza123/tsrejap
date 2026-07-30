@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm border-0">
                <div class="card-body p-5 text-center">

                    <div class="mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="60"
                             height="60"
                             fill="currentColor"
                             class="bi bi-envelope-check text-primary"
                             viewBox="0 0 16 16">
                            <path d="M2 2a2 2 0 0 0-2 2v8.01A2 2 0 0 0 2 14h5.5a.5.5 0 0 0 0-1H2a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v3.5a.5.5 0 0 0 1 0V4a2 2 0 0 0-2-2H2Zm3.708 6.208L1 11.105V5.383l4.708 2.825ZM1 4.217V4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v.217l-7 4.2-7-4.2Z"/>
                            <path d="M16 12.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Zm-1.993-1.679a.5.5 0 0 0-.686.172l-1.17 1.95-.547-.547a.5.5 0 0 0-.708.708l.774.773a.75.75 0 0 0 1.174-.144l1.335-2.226a.5.5 0 0 0-.172-.686Z"/>
                        </svg>
                    </div>

                    <h3 class="mb-3 fw-bold">
                        Verificación de Seguridad
                    </h3>

                    <p class="text-muted mb-4">
                        Hemos enviado un código de verificación de <strong>6 dígitos</strong>
                        al correo electrónico registrado en su solicitud.
                        Ingréselo para confirmar su reserva.
                    </p>

                    {{-- Mensajes del sistema --}}
                    @if(session('error'))
                        <div class="alert alert-danger">
                            {{ session('error') }}
                        </div>
                    @endif

                    @if(session('success'))
                        <div class="alert alert-success">
                            {{ session('success') }}
                        </div>
                    @endif

                    <form action="{{ route('otp.verificar', $preReserva->uuid) }}" method="POST">
                        @csrf

                        <div class="mb-4">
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
                                autocorrect="off"
                                autocapitalize="off"
                                spellcheck="false"
                                required
                                autofocus>

                            @error('codigo')
                                <div class="invalid-feedback fw-bold mt-2">
                                    {{ $message }}
                                </div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            Confirmar Reserva
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top">
                        <p class="text-muted small mb-2">
                            ¿No recibió el código?
                        </p>

                        <form action="{{ route('otp.reenviar', $preReserva->uuid) }}" method="POST">
                            @csrf

                            <button type="submit"
                                    class="btn btn-link btn-sm text-decoration-none">
                                Reenviar código
                            </button>
                        </form>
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