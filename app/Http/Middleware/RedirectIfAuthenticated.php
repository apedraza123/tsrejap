<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * Si el usuario YA está autenticado y visita /login (u otra ruta guest),
     * redirígelo al dashboard correspondiente según su rol.
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                $user = Auth::guard($guard)->user();

                // Requiere Spatie\Permission (HasRoles en tu modelo User)
                if ($user->hasRole('Administrador')) {
                    return redirect()->route('admin.dashboard');   // /admin/dashboard
                }
                if ($user->hasRole('Operador')) {
                    return redirect()->route('dashboard.operador'); // /dashboard/operador
                }

                // Fallback si no tiene rol conocido:
                return redirect()->route('dashboard');              // tu dashboard general si existe
            }
        }

        return $next($request);
    }
}
