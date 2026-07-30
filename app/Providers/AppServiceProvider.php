<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

use App\Contracts\OtpServiceInterface;
use App\Services\OtpService;
use App\Contracts\ValidarOtpServiceInterface;
use App\Services\ValidarOtpService;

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
    }
}