<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
public function store(LoginRequest $request): RedirectResponse
{
    // 1) Autenticar credenciales (email y password)
    $request->authenticate();

    // 2) Regenerar la sesión
    $request->session()->regenerate();

    // 3) Obtener el usuario autenticado
    $user = Auth::user();

    // --- BLOQUEO POR ESTADO ACTIVO ---
    if ($user && !$user->active) {
        Auth::logout(); // Cerramos la sesión de inmediato
        
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->withErrors(['email' => 'Su cuenta ha sido desactivada. Por favor, contacte al administrador.']);
    }
    // ---------------------------------

    // 4) Redirigir según rol
    if ($user && $user->hasRole('Administrador')) {
        return redirect()->intended(route('admin.dashboard'));
    }

    if ($user && $user->hasRole('Operador')) {
        return redirect()->intended(route('dashboard.operador'));
    }

    // 5) Sin rol válido: cerrar sesión y avisar
    Auth::logout();
    return redirect('/login')
        ->withErrors(['email' => 'No tiene un rol asignado. Contacte al administrador.']);
}
    /**
     * Destroy an authenticated session.
     */

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

       return redirect('/login');
    }
}
