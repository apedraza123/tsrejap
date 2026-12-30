@extends(auth()->check() && auth()->user()->hasRole('Administrador') ? 'layouts.admin' : (auth()->check() && auth()->user()->hasRole('Operador') ? 'layouts.operador' : 'layouts.app'))

@section('title', 'Mi Perfil')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div class="p-6 bg-white border border-slate-200 shadow-sm rounded-xl">
        @include('profile.partials.update-profile-information-form')
    </div>

    <div class="p-6 bg-white border border-slate-200 shadow-sm rounded-xl">
        @include('profile.partials.update-password-form')
    </div>
</div>
@endsection
