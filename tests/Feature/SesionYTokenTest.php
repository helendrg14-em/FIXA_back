<?php

namespace Tests\Feature;

use App\Api\ClienteFixaApi;
use App\Api\ErrorApi;
use App\Enums\EstadoCaso;
use App\Filament\Resources\Casos\CasoResource;
use App\Models\Caso;
use App\Models\Categoria;
use App\Models\UnidadResponsable;
use Filament\Facades\Filament;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\EsquemaDePrueba;
use Tests\TestCase;

class SesionYTokenTest extends TestCase
{
    use EsquemaDePrueba;

    private const API = 'https://api.fixa.test';

    private const CLAVE = 'clave-de-pruebas-de-al-menos-32-caracteres';

    private Caso $caso;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        config(['services.fixa_api.url' => self::API, 'services.fixa_api.jwt_clave' => self::CLAVE]);

        $unidad = UnidadResponsable::create(['nombre' => 'Vialidad', 'sigla' => 'VIA']);
        $bache = Categoria::forceCreate(['codigo' => 'bache', 'unidad_id' => $unidad->id, 'nombre' => 'Baches', 'descripcion' => 'Baches', 'radio_cercania_m' => 30]);
        $this->caso = Caso::forceCreate(['categoria_id' => $bache->id, 'unidad_id' => $unidad->id, 'estado' => EstadoCaso::Recibida]);
    }

    public function test_cerrar_sesion_borra_la_sesion_y_bloquea_las_vistas_protegidas(): void
    {
        $this->actingAs($this->usuario());
        $this->get(CasoResource::getUrl('index'))->assertOk();

        $this->post(route('filament.admin.auth.logout'))->assertRedirect();

        $this->assertGuest();
        $this->get(CasoResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
    }

    public function test_el_jwt_viaja_en_la_cabecera_y_no_queda_guardado_en_la_sesion(): void
    {
        Http::fake([self::API.'/*' => Http::response(null, 204)]);
        $this->actingAs($this->usuario());

        app(ClienteFixaApi::class)->pasarARevision($this->caso->id);

        $token = null;
        Http::assertSent(function (Request $r) use (&$token): bool {
            $token = substr($r->header('Authorization')[0] ?? '', 7);

            return str_starts_with($r->header('Authorization')[0] ?? '', 'Bearer ') && substr_count($token, '.') === 2;
        });
        $this->assertStringNotContainsString($token, serialize(session()->all()));
    }

    public function test_sin_sesion_no_se_genera_token_ni_se_llama_a_la_api(): void
    {
        Http::fake();
        Auth::logout();

        try {
            app(ClienteFixaApi::class)->pasarARevision($this->caso->id);
            $this->fail('Sin sesión no debería llamar a la API.');
        } catch (ErrorApi $e) {
            $this->assertSame('Tu sesión venció. Vuelve a ingresar.', $e->getMessage());
        }
        Http::assertNothingSent();
    }

    public function test_si_la_api_rechaza_el_rol_se_explica_sin_detalles_tecnicos(): void
    {
        Http::fake([self::API.'/*' => Http::response(['title' => 'Forbidden'], 403)]);
        $this->actingAs($this->usuario());

        try {
            app(ClienteFixaApi::class)->eliminarReporte(1, 'Reporte de prueba');
            $this->fail('La API respondió 403 y el panel debía avisarlo.');
        } catch (ErrorApi $e) {
            $this->assertSame('Tu perfil no puede hacer esta acción.', $e->getMessage());
        }
    }

    public function test_si_la_api_no_responde_el_mensaje_es_claro(): void
    {
        Http::fake([self::API.'/*' => Http::response(['title' => 'Error'], 500)]);
        $this->actingAs($this->usuario());

        try {
            app(ClienteFixaApi::class)->pasarARevision($this->caso->id);
            $this->fail('La API respondió 500 y el panel debía avisarlo.');
        } catch (ErrorApi $e) {
            $this->assertSame('No se pudo completar la acción. Intenta de nuevo en un momento.', $e->getMessage());
        }
    }
}
