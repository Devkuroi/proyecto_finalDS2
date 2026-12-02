<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;

class Entrega2ViewsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dashboard_administrador_renderiza_analitica_mapa_y_pdf(): void
    {
        $admin = User::where('email', 'admin@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('ADMINISTRADOR');
        $response->assertSee('mapaAdmin');
        $response->assertSee('chartEstados');
        $response->assertSee('chartCumplimiento');
        $response->assertSee('chartSedes');
        $response->assertSee('chartComunas');
        $response->assertSee('Descargar PDF');
        $response->assertSee('/api/admin/reportes/pdf');
        $response->assertDontSee('Sprint 2');
    }

    public function test_dashboard_calidad_renderiza_analitica_sin_sprint_2(): void
    {
        $calidad = User::where('email', 'calidad@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($calidad)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('CALIDAD');
        $response->assertSee('mapaAdmin');
        $response->assertSee('Descargar PDF');
        $response->assertDontSee('Sprint 2');
    }

    public function test_dashboard_encuestador_renderiza_panel_rutas_y_mapa(): void
    {
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($encuestador)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('ENCUESTADOR');
        $response->assertSee('mapaEncuestador');
        $response->assertSee('Panel Operativo de Ruta Asignada');
        $response->assertSee('Mis Rutas');
        $response->assertDontSee('Sprint 2');
    }

    public function test_enrutador_bitacora_incluye_constructor_de_20_encuestas(): void
    {
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($enrutador)->get('/enrutador/bitacora');

        $response->assertStatus(200);
        $response->assertSee('Bitácora Diaria del Enrutador');
        $response->assertSee('mapaBitacora');
        $response->assertSee('Hojas de Ruta');
        $response->assertSee('Generar Hoja de Ruta');
        $response->assertSee('Auto-seleccionar grupo cercano (10 km)');
        $response->assertSee('id="rutaSedeEntrega"', false);
        $response->assertSee('-- Se asigna según el encuestador --', false);
    }

    public function test_ventanilla_incluye_pestana_entrega_hojas_de_ruta(): void
    {
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($ventanilla)->get('/ventanilla');

        $response->assertStatus(200);
        $response->assertSee('Módulo de Radicación en Ventanilla');
        $response->assertSee('mapaVentanilla');
        $response->assertSee('Entrega de Hojas de Ruta');
        $response->assertSee('Confirmar Entrega');
    }

    public function test_ventanilla_comuna_automatica_y_sin_inputs_latitud_longitud(): void
    {
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($ventanilla)->get('/ventanilla');

        $response->assertStatus(200);
        $response->assertSee('id="campoComuna"', false);
        $response->assertSee('id="campoPunto"', false);
        $response->assertSee('readonly', false);
        $response->assertDontSee('<select id="campoPunto"', false);
        $response->assertSee('disabled', false);
        $response->assertSee('aria-readonly="true"', false);
        $response->assertSee('Se selecciona automáticamente según la dirección.', false);
        $response->assertSee('-- Se asigna según la dirección --', false);
        $response->assertSee('barriosCatalogo', false);
        $response->assertDontSee('id="campoLatitud"', false);
        $response->assertDontSee('id="campoLongitud"', false);
        $response->assertDontSee('Ubicación geográfica (Solo Cali)', false);
    }
}
