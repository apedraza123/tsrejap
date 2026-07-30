@extends('layouts.admin')
@section('title', 'Configuración SMTP')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="max-w-4xl mx-auto">
        <h2 class="text-2xl font-bold mb-6 text-gray-800">Configuración de Correo SMTP</h2>

        @if(session('success'))
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">{{ session('error') }}</div>
        @endif

        <form action="{{ route('admin.mail.update') }}" method="POST" class="bg-white p-6 rounded-lg shadow-md mb-8">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="col-span-2">
                    <label class="block font-semibold mb-1">Descripción</label>
                    <input type="text" name="description" value="{{ $config->description }}" class="w-full border rounded p-2">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Mailer</label>
                    <select name="mailer" class="w-full border rounded p-2">
                        <option value="smtp" {{ $config->mailer == 'smtp' ? 'selected' : '' }}>SMTP</option>
                        <option value="ses" {{ $config->mailer == 'ses' ? 'selected' : '' }}>SES</option>
                        <option value="mailgun" {{ $config->mailer == 'mailgun' ? 'selected' : '' }}>Mailgun</option>
                        <option value="log" {{ $config->mailer == 'log' ? 'selected' : '' }}>Log (Debug)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Host</label>
                    <input type="text" name="host" value="{{ $config->host }}" class="w-full border rounded p-2" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Puerto</label>
                    <input type="number" name="port" value="{{ $config->port }}" class="w-full border rounded p-2" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Cifrado</label>
                    <select name="encryption" class="w-full border rounded p-2">
                        <option value="">Ninguno</option>
                        <option value="tls" {{ $config->encryption == 'tls' ? 'selected' : '' }}>TLS</option>
                        <option value="ssl" {{ $config->encryption == 'ssl' ? 'selected' : '' }}>SSL</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Usuario</label>
                    <input type="text" name="username" value="{{ $config->username }}" class="w-full border rounded p-2">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Contraseña</label>
                    <input type="password" name="password" placeholder="••••••••" class="w-full border rounded p-2">
                    <small class="text-gray-500">Deja vacío para no cambiar la actual.</small>
                </div>

                <!-- === NUEVOS CAMPOS: TIMEOUT Y RETRIES === -->
                <div>
                    <label class="block font-semibold mb-1">Timeout (segundos)</label>
                    <input type="number" name="timeout" value="{{ $config->timeout ?? 30 }}" min="1" max="300" class="w-full border rounded p-2" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Intentos máximos (Max Retries)</label>
                    <input type="number" name="max_retries" value="{{ $config->max_retries ?? 3 }}" min="0" max="10" class="w-full border rounded p-2" required>
                </div>

                <!-- === REMITENTE === -->
                <div>
                    <label class="block font-semibold mb-1">Correo Remitente (From Address)</label>
                    <input type="email" name="from_address" value="{{ $config->from_address }}" class="w-full border rounded p-2" required>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Nombre Remitente (From Name)</label>
                    <input type="text" name="from_name" value="{{ $config->from_name }}" class="w-full border rounded p-2" required>
                </div>

                <!-- === NUEVOS CAMPOS: REPLY-TO === -->
                <div>
                    <label class="block font-semibold mb-1">Correo de Respuesta (Reply-To Address)</label>
                    <input type="email" name="reply_to_address" value="{{ $config->reply_to_address }}" placeholder="ejemplo@correo.com" class="w-full border rounded p-2">
                </div>
                <div>
                    <label class="block font-semibold mb-1">Nombre de Respuesta (Reply-To Name)</label>
                    <input type="text" name="reply_to_name" value="{{ $config->reply_to_name }}" placeholder="Soporte Institucional" class="w-full border rounded p-2">
                </div>
            </div>

            <div class="mt-6 flex items-center gap-6">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="authentication" value="1" {{ $config->authentication ? 'checked' : '' }} class="w-4 h-4 text-blue-600">
                    <span class="font-semibold">Autenticación requerida</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_enabled" value="1" {{ $config->is_enabled ? 'checked' : '' }} class="w-4 h-4 text-blue-600">
                    <span class="font-semibold">Habilitado</span>
                </label>
            </div>

            <button type="submit" class="mt-6 bg-blue-600 text-white px-6 py-2 rounded hover:bg-blue-700 font-semibold transition">Guardar Configuración</button>
        </form>

        {{-- Panel de Prueba --}}
        <div class="bg-gray-50 p-6 rounded-lg border shadow-sm">
            <h3 class="text-lg font-bold mb-4 text-gray-800">Probar Conexión SMTP</h3>
            <form action="{{ route('admin.mail.test') }}" method="POST" class="flex gap-4">
                @csrf
                <input type="email" name="test_email" placeholder="correo@ejemplo.com" class="flex-1 border rounded p-2" required>
                <button type="submit" class="bg-gray-800 text-white px-6 py-2 rounded hover:bg-gray-900 font-semibold transition">Enviar correo de prueba</button>
            </form>
            
            @if($config->last_test_at)
                <div class="mt-4 p-4 rounded border {{ $config->last_test_result == 'SUCCESS' ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' }}">
                    <p class="mb-1"><strong>Última prueba:</strong> {{ $config->last_test_at }}</p>
                    <p class="mb-1"><strong>Resultado:</strong> <span class="font-bold">{{ $config->last_test_result }}</span></p>
                    <p><strong>Mensaje:</strong> {{ $config->last_test_message }}</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection