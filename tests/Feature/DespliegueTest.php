<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Panel;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\EsquemaDePrueba;
use Tests\TestCase;

class DespliegueTest extends TestCase
{
    use EsquemaDePrueba;

    protected function setUp(): void
    {
        parent::setUp();
        // El portal lee las categorías de la base de datos.
        $this->crearEsquema();
    }

    public function test_detras_del_proxy_laravel_detecta_https(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security');
    }

    public function test_sin_proxy_la_peticion_sigue_siendo_http(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_con_app_url_https_las_fuentes_del_panel_se_piden_por_https(): void
    {
        config(['app.url' => 'https://fixa.lat']);

        (new AppServiceProvider($this->app))->register();
        $panel = (new AdminPanelProvider($this->app))->panel(Panel::make());

        $this->assertStringStartsWith('https://', (string) $panel->getFontUrl());
    }

    public function test_mailgun_envia_por_api_y_no_por_smtp(): void
    {
        config([
            'services.mailgun.domain' => 'sandbox.example.test',
            'services.mailgun.secret' => 'clave-de-prueba',
        ]);

        $transporte = (string) Mail::mailer('mailgun')->getSymfonyTransport();

        $this->assertStringStartsWith('mailgun+https://api.mailgun.net', $transporte);
    }
}
