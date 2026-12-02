<?php

namespace App\Providers;

use App\Auth\ServicioAutenticacion;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // En Render las URL de los archivos se generan antes de leer el proxy y salían con http,
        // así que el navegador bloqueaba las fuentes del panel por contenido mixto.
        // Va en register() y no en boot(): el panel arma la URL de las fuentes al registrarse, antes de boot().
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }

    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                ServicioAutenticacion::getInstance()->registrarAcceso($event->user);
            }
        });
    }
}
