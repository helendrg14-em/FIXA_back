<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\UnidadResponsable;
use Tests\Concerns\EsquemaDePrueba;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use EsquemaDePrueba;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearEsquema();

        $categorias = [
            ['bache', 'Baches y deterioro vial', 'Secretaría Municipal de Obras Públicas', 'SMOP'],
            ['alumbrado', 'Fallas de alumbrado público', 'UOD de Alumbrado Público', 'UODAP'],
            ['residuos', 'Microbasurales y residuos', 'EMACRUZ', 'EMACRUZ'],
        ];
        foreach ($categorias as [$codigo, $nombre, $unidad, $sigla]) {
            Categoria::create([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'descripcion' => $nombre,
                'unidad_id' => UnidadResponsable::create(['nombre' => $unidad, 'sigla' => $sigla])->id,
                'activa' => true,
                'radio_cercania_m' => 30,
            ]);
        }
    }

    public function test_muestra_las_categorias_y_las_entidades_externas(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Baches y deterioro vial')
            ->assertSee('Fallas de alumbrado público')
            ->assertSee('Microbasurales y residuos')
            ->assertSee('CRE')
            ->assertSee('Sobre nosotros')
            ->assertSee('No es un canal oficial');
    }

    public function test_las_categorias_y_unidades_salen_de_la_base_de_datos(): void
    {
        $bache = Categoria::query()->where('codigo', 'bache')->firstOrFail();
        $bache->update(['nombre' => 'Calles con huecos']);
        $bache->unidad->update(['nombre' => 'Unidad de prueba']);
        Categoria::query()->where('codigo', 'residuos')->update(['activa' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Calles con huecos')
            ->assertSee('Lo atiende Unidad de prueba.')
            ->assertDontSee('Microbasurales y residuos');
    }

    public function test_el_boton_de_descarga_no_funciona_sin_enlace(): void
    {
        config(['fixa.app_url' => null]);

        $this->get('/')->assertSee('estará disponible pronto')
            ->assertSee('Descargar la app para Android')
            ->assertSee('aria-disabled="true"', false);
    }

    public function test_muestra_el_boton_cuando_hay_enlace_de_descarga(): void
    {
        config(['fixa.app_url' => 'https://ejemplo.test/fixa.apk']);

        $this->get('/')->assertSee('Descargar la app para Android')->assertSee('https://ejemplo.test/fixa.apk');
    }
}
