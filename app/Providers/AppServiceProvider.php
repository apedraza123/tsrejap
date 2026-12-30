<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

use App\Contracts\OtpServiceInterface;
use App\Services\OtpService;
use App\Contracts\ValidarOtpServiceInterface;
use App\Services\ValidarOtpService;
use App\Models\Sucursal;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Servicio de generación OTP
        $this->app->bind(
            OtpServiceInterface::class,
            OtpService::class
        );

        // Servicio de validación OTP
        $this->app->bind(
            ValidarOtpServiceInterface::class,
            ValidarOtpService::class
        );
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer(
            ['layouts.admin', 'layouts.operador', 'layouts.guest', 'layouts.app', 'auth.*', 'profile.*', 'verificacion.*'],
            function ($view): void {
                $data = $view->getData();
                if (isset($data['sucursalActual'])) {
                    return;
                }

                $sucursal = $data['sucursal'] ?? null;

                if (! $sucursal) {
                    try {
                        $user = Auth::user();
                        if ($user && $user->sucursal_id) {
                            $sucursal = Sucursal::find($user->sucursal_id);
                        }
                        $sucursal = $sucursal ?? Sucursal::porDefecto();
                    } catch (\Throwable) {
                        $sucursal = null;
                    }
                }

                $view->with('sucursalActual', $sucursal);
                if (! isset($data['sucursal']) && $sucursal !== null) {
                    $view->with('sucursal', $sucursal);
                }
            }
        );
    }
}