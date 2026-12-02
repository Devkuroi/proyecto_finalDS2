<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\SolicitudEncuesta;
use App\Models\HojaRuta;
use App\Models\HojaRutaDetalle;
use Carbon\Carbon;

class Entrega2BackendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Helper para crear una hoja de ruta válida de 20 solicitudes
     */
    protected function crearHojaRutaDePrueba(User $enrutador, User $encuestador, int $puntoAtencionId = 1, array $idsPersonalizados = []): HojaRuta
    {
        $solicitudIds = !empty($idsPersonalizados)
            ? $idsPersonalizados
            : SolicitudEncuesta::where('estado', 'RADICADA')
                ->whereDoesntHave('hojaRutaDetalle')
                ->orderBy('fecha_limite')
                ->take(20)
                ->pluck('id')
                ->all();

        $response = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $encuestador->id,
            'punto_atencion_id' => $puntoAtencionId,
            'fecha_entrega_programada' => Carbon::tomorrow()->toDateString(),
            'solicitud_ids' => $solicitudIds,
            'confirmaciones_llamada' => [$solicitudIds[0], $solicitudIds[1]],
            'observaciones_control' => 'Ruta de prueba automatizada',
        ]);

        $response->assertStatus(201);

        return HojaRuta::findOrFail($response->json('data.id'));
    }

    /**
     * Req 5: GET /api/puntos-atencion devuelve las 8 sedes activas con coordenadas y cobertura_comunas
     */
    public function test_puntos_atencion_devuelve_ocho_sedes_con_cobertura_comunas(): void
    {
        $response = $this->getJson('/api/puntos-atencion');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total' => 8,
                'cobertura_comunas' => [1, 6, 7, 13, 14, 17, 20, 21],
            ]);

        $sedes = $response->json('data');
        $this->assertCount(8, $sedes);

        foreach ($sedes as $sede) {
            $this->assertNotNull($sede['latitud']);
            $this->assertNotNull($sede['longitud']);
            $this->assertEquals(1, (int) $sede['activo']);
        }
    }

    /**
     * Req 6: Enrutador consulta encuestadores disponibles y solicitudes disponibles ordenadas por vencimiento
     */
    public function test_enrutador_consulta_encuestadores_y_solicitudes_disponibles(): void
    {
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();

        $respEnc = $this->actingAs($enrutador)->getJson('/api/enrutador/encuestadores');
        $respEnc->assertStatus(200)
            ->assertJson(['success' => true]);

        $encuestadores = $respEnc->json('data');
        $this->assertGreaterThanOrEqual(4, count($encuestadores));
        $this->assertArrayHasKey('hojas_ruta_activas_count', $encuestadores[0]);

        $respSol = $this->actingAs($enrutador)->getJson('/api/enrutador/solicitudes-disponibles');
        $respSol->assertStatus(200)
            ->assertJson(['success' => true]);

        $solicitudes = $respSol->json('data');
        $this->assertCount(55, $solicitudes);
        // La primera debe ser la de fecha_limite más próxima (vencida hace más días)
        $this->assertLessThanOrEqual($solicitudes[1]['fecha_limite'], $solicitudes[0]['fecha_limite']);

        // Filtro por zona RURAL
        $respRural = $this->actingAs($enrutador)->getJson('/api/enrutador/solicitudes-disponibles?zona=RURAL');
        $respRural->assertStatus(200);
        foreach ($respRural->json('data') as $sol) {
            $this->assertEquals('RURAL', $sol['zona']);
        }
    }

    /**
     * Req 6: Crear hoja de ruta con exactamente 20 solicitudes cambia estado a LISTA_EN_VENTANILLA y solicitudes a EN_RUTA
     */
    public function test_enrutador_crea_hoja_ruta_de_exactamente_20_encuestas(): void
    {
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();

        $solicitudIds = SolicitudEncuesta::where('estado', 'RADICADA')
            ->orderBy('fecha_limite')
            ->take(20)
            ->pluck('id')
            ->all();

        $response = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $encuestador->id,
            'punto_atencion_id' => 1,
            'solicitud_ids' => $solicitudIds,
            'confirmaciones_llamada' => [$solicitudIds[0], $solicitudIds[2]],
            'observaciones_control' => 'Lote prioritario Cali',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'estado' => 'LISTA_EN_VENTANILLA',
                    'total_encuestas' => 20,
                    'encuestador_id' => $encuestador->id,
                    'punto_atencion_id' => 1,
                ],
            ]);

        $hojaId = $response->json('data.id');
        $this->assertStringStartsWith('HR-', $response->json('data.codigo_ruta'));
        $this->assertCount(20, $response->json('data.detalles'));

        // Verificar detalles con orden 1..20 y confirmaciones de llamada
        $this->assertDatabaseHas('hoja_ruta_detalle', [
            'hoja_ruta_id' => $hojaId,
            'solicitud_id' => $solicitudIds[0],
            'orden_visita' => 1,
            'llamada_confirmada' => 1,
            'estado_visita' => 'CONFIRMADA',
        ]);
        $this->assertDatabaseHas('hoja_ruta_detalle', [
            'hoja_ruta_id' => $hojaId,
            'solicitud_id' => $solicitudIds[1],
            'orden_visita' => 2,
            'llamada_confirmada' => 0,
            'estado_visita' => 'PENDIENTE',
        ]);

        // Todas las 20 solicitudes deben pasar a EN_RUTA
        $enRutaCount = SolicitudEncuesta::whereIn('id', $solicitudIds)->where('estado', 'EN_RUTA')->count();
        $this->assertEquals(20, $enRutaCount);

        // El listado de hojas de ruta debe mostrarla
        $listResponse = $this->actingAs($enrutador)->getJson('/api/enrutador/hojas-ruta');
        $listResponse->assertStatus(200)
            ->assertJsonFragment(['id' => $hojaId]);
    }

    /**
     * Req 6: Permite generar hojas de ruta con menos de 20 solicitudes (entre 1 y 20) y rechaza 0, >20, reutilizadas o no encuestador (HTTP 422)
     */
    public function test_enrutador_permite_menos_de_20_solicitudes_y_rechaza_vacia_exceso_duplicadas_y_no_encuestador(): void
    {
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();

        $ids5 = SolicitudEncuesta::where('estado', 'RADICADA')->orderBy('id')->take(5)->pluck('id')->all();
        $ids21 = SolicitudEncuesta::where('estado', 'RADICADA')->orderBy('id')->take(21)->pluck('id')->all();

        // 0 solicitudes -> 422
        $resp0 = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $encuestador->id,
            'punto_atencion_id' => 1,
            'solicitud_ids' => [],
        ]);
        $resp0->assertStatus(422)->assertJsonValidationErrors(['solicitud_ids']);

        // 21 solicitudes -> 422 (máximo 20)
        $resp21 = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $encuestador->id,
            'punto_atencion_id' => 1,
            'solicitud_ids' => $ids21,
        ]);
        $resp21->assertStatus(422)->assertJsonValidationErrors(['solicitud_ids']);

        // Usuario con rol VENTANILLA en encuestador_id -> 422
        $respNoEncuestador = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $ventanilla->id,
            'punto_atencion_id' => 1,
            'solicitud_ids' => $ids5,
        ]);
        $respNoEncuestador->assertStatus(422)->assertJsonValidationErrors(['encuestador_id']);

        // 5 solicitudes (< 20) sin enviar punto_atencion_id o enviando otro distinto -> 201 y asigna la sede del encuestador
        $resp5 = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $encuestador->id,
            'punto_atencion_id' => 2,
            'solicitud_ids' => $ids5,
        ]);
        $resp5->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'estado' => 'LISTA_EN_VENTANILLA',
                    'total_encuestas' => 5,
                    'punto_atencion_id' => $encuestador->punto_atencion_id,
                ],
            ]);
        $this->assertCount(5, $resp5->json('data.detalles'));
        $this->assertEquals(5, SolicitudEncuesta::whereIn('id', $ids5)->where('estado', 'EN_RUTA')->count());

        // Intentar reutilizar una solicitud ya enrutada -> 422
        $otra = SolicitudEncuesta::where('estado', 'RADICADA')->orderBy('id')->firstOrFail();
        $respRepetida = $this->actingAs($enrutador)->postJson('/api/enrutador/hojas-ruta', [
            'encuestador_id' => $encuestador->id,
            'punto_atencion_id' => 1,
            'solicitud_ids' => [$ids5[0], $otra->id],
        ]);
        $respRepetida->assertStatus(422)->assertJsonValidationErrors(['solicitud_ids']);
    }

    /**
     * Req 7: Ventanilla lista pendientes, entrega hoja de ruta (ENTREGADA_ENCUESTADOR + ASIGNADA) y Encuestador gestiona ruta
     */
    public function test_flujo_entrega_en_ventanilla_y_seguimiento_del_encuestador(): void
    {
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();
        $otroEncuestador = User::where('email', 'encuestador2@cali.gov.co')->firstOrFail();

        $hoja = $this->crearHojaRutaDePrueba($enrutador, $encuestador, 1);

        // Antes de entregar, el encuestador la ve en pendientes_en_ventanilla
        $preEncuestador = $this->actingAs($encuestador)->getJson('/api/encuestador/mis-rutas');
        $preEncuestador->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total_rutas' => 0,
                'total_pendientes_en_ventanilla' => 1,
            ]);

        // Ventanilla consulta hojas pendientes
        $pendientesResp = $this->actingAs($ventanilla)->getJson('/api/ventanilla/hojas-ruta-pendientes');
        $pendientesResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'mi_sede_id' => $ventanilla->punto_atencion_id,
                'total_pendientes' => 1,
            ]);

        // Ventanilla entrega la hoja de ruta
        $entregaResp = $this->actingAs($ventanilla)->putJson("/api/ventanilla/hojas-ruta/{$hoja->id}/entregar", [
            'observaciones_entrega' => 'Entregada con planilla física y carné verificado',
        ]);
        $entregaResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $hoja->id,
                    'estado' => 'ENTREGADA_ENCUESTADOR',
                    'entregado_por_ventanilla_id' => $ventanilla->id,
                ],
                'comprobante' => [
                    'codigo_ruta' => $hoja->codigo_ruta,
                    'total_encuestas' => 20,
                ],
            ]);

        // Las 20 solicitudes pasan a ASIGNADA
        $solicitudIds = HojaRutaDetalle::where('hoja_ruta_id', $hoja->id)->pluck('solicitud_id')->all();
        $this->assertEquals(20, SolicitudEncuesta::whereIn('id', $solicitudIds)->where('estado', 'ASIGNADA')->count());

        // No debe permitir entregar dos veces la misma hoja de ruta
        $dobleEntrega = $this->actingAs($ventanilla)->putJson("/api/ventanilla/hojas-ruta/{$hoja->id}/entregar");
        $dobleEntrega->assertStatus(422);

        // Encuestador dueño consulta mis-rutas y ve la hoja entregada con sus 20 encuestas
        $misRutasResp = $this->actingAs($encuestador)->getJson('/api/encuestador/mis-rutas');
        $misRutasResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'total_rutas' => 1,
                'total_pendientes_en_ventanilla' => 0,
            ]);
        $this->assertCount(20, $misRutasResp->json('data.0.detalles'));

        // Otro encuestador no puede confirmar llamadas de esta ruta (403)
        $primerDetalle = HojaRutaDetalle::where('hoja_ruta_id', $hoja->id)->orderBy('orden_visita')->firstOrFail();
        $forbiddenResp = $this->actingAs($otroEncuestador)->patchJson("/api/encuestador/detalle/{$primerDetalle->id}/confirmar-llamada", [
            'llamada_confirmada' => true,
        ]);
        $forbiddenResp->assertStatus(403);

        // Encuestador dueño confirma llamada y marca visita realizada -> ruta pasa a EN_CAMPO
        $visitaResp = $this->actingAs($encuestador)->patchJson("/api/encuestador/detalle/{$primerDetalle->id}/confirmar-llamada", [
            'llamada_confirmada' => true,
            'estado_visita' => 'VISITADA',
            'observaciones_visita' => 'Encuesta aplicada en domicilio sin novedades',
        ]);
        $visitaResp->assertStatus(200)
            ->assertJson([
                'success' => true,
                'hoja_ruta_estado' => 'EN_CAMPO',
                'data' => [
                    'id' => $primerDetalle->id,
                    'llamada_confirmada' => true,
                    'estado_visita' => 'VISITADA',
                ],
            ]);

        $this->assertDatabaseHas('solicitudes_encuesta', [
            'id' => $primerDetalle->solicitud_id,
            'estado' => 'VISITADA',
        ]);

        // Marcar las 19 restantes como VISITADA -> ruta pasa a FINALIZADA
        $restantes = HojaRutaDetalle::where('hoja_ruta_id', $hoja->id)
            ->where('id', '!=', $primerDetalle->id)
            ->get();

        foreach ($restantes as $idx => $det) {
            $resp = $this->actingAs($encuestador)->patchJson("/api/encuestador/detalle/{$det->id}/confirmar-llamada", [
                'llamada_confirmada' => true,
                'estado_visita' => 'VISITADA',
            ]);
            $resp->assertStatus(200);
            if ($idx === $restantes->count() - 1) {
                $resp->assertJson(['hoja_ruta_estado' => 'FINALIZADA']);
            }
        }
    }

    /**
     * Req 8: Reporte PDF institucional retorna HTTP 200 application/pdf válido y bloquea no autorizados (403)
     */
    public function test_reporte_pdf_funciona_para_admin_y_calidad_y_bloquea_otros_roles(): void
    {
        $admin = User::where('email', 'admin@cali.gov.co')->firstOrFail();
        $calidad = User::where('email', 'calidad@cali.gov.co')->firstOrFail();
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();

        foreach ([$ventanilla, $enrutador, $encuestador] as $noAutorizado) {
            $this->actingAs($noAutorizado)
                ->getJson('/api/admin/reportes/pdf')
                ->assertStatus(403);
        }

        $respAdmin = $this->actingAs($admin)->get('/api/admin/reportes/pdf?tipo_reporte=consolidado');
        $respAdmin->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $respAdmin->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $respAdmin->getContent());

        $respCalidad = $this->actingAs($calidad)->get('/api/admin/reportes/pdf?tipo_reporte=cumplimiento_15dias&punto_atencion_id=1&preview=1');
        $respCalidad->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $respCalidad->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $respCalidad->getContent());
    }

    /**
     * Req 9: Dashboard analítico retorna métricas reales de BD y respeta control de acceso por roles
     */
    public function test_dashboard_metricas_retorna_datos_reales_y_bloquea_no_autorizados(): void
    {
        $admin = User::where('email', 'admin@cali.gov.co')->firstOrFail();
        $calidad = User::where('email', 'calidad@cali.gov.co')->firstOrFail();
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();

        // Bloqueo 403 para roles no autorizados
        foreach ([$ventanilla, $encuestador] as $noAutorizado) {
            $this->actingAs($noAutorizado)
                ->getJson('/api/dashboard/metricas')
                ->assertStatus(403);
        }

        // Crear una hoja de ruta para validar reflejo en métricas reales
        $this->crearHojaRutaDePrueba($enrutador, $encuestador, 1);

        $respAdmin = $this->actingAs($admin)->getJson('/api/dashboard/metricas');
        $respAdmin->assertStatus(200)
            ->assertJson([
                'success' => true,
                'resumen_estados' => [
                    'total' => 55,
                    'RADICADA' => 35,
                    'EN_RUTA' => 20,
                ],
                'hojas_ruta_resumen' => [
                    'total' => 1,
                    'LISTA_EN_VENTANILLA' => 1,
                ],
            ])
            ->assertJsonStructure([
                'success',
                'filtros',
                'resumen_estados' => ['total', 'RADICADA', 'EN_RUTA', 'ASIGNADA', 'VISITADA', 'ANULADA'],
                'cumplimiento_15_dias' => ['total_evaluables', 'en_plazo', 'por_vencer_3_dias', 'vencidas', 'tasa_cumplimiento_pct'],
                'por_punto_atencion',
                'por_comuna_corregimiento',
                'hojas_ruta_resumen',
                'cargas_encuestadores',
                'tendencia_diaria',
                'mapa_solicitudes',
            ]);

        $this->assertCount(8, $respAdmin->json('por_punto_atencion'));
        $this->assertCount(55, $respAdmin->json('mapa_solicitudes'));
        $this->assertGreaterThan(0, $respAdmin->json('cumplimiento_15_dias.vencidas'));

        // Calidad también accede y puede filtrar por zona
        $respCalidad = $this->actingAs($calidad)->getJson('/api/dashboard/metricas?zona=RURAL');
        $respCalidad->assertStatus(200)
            ->assertJson(['success' => true]);

        foreach ($respCalidad->json('mapa_solicitudes') as $puntoMapa) {
            $this->assertEquals('RURAL', $puntoMapa['zona']);
        }
    }

    /**
     * Radicaciones nocturnas (después de 19:00 Cali / 00:00 UTC) mantienen fecha de Colombia
     */
    public function test_radicacion_nocturna_usa_zona_horaria_america_bogota(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 20, 30, 0, 'America/Bogota'));

        try {
            $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();

            $response = $this->actingAs($ventanilla)->postJson('/api/solicitudes', [
                'nombres_solicitante' => 'Marta',
                'apellidos_solicitante' => 'Salcedo',
                'celular' => '3157778899',
                'direccion' => 'Calle 13B # 85-20',
                'comuna_corregimiento_id' => 17,
                'barrio_id' => 60,
                'latitud' => 3.3768,
                'longitud' => -76.5369,
                'punto_atencion_id' => 1,
            ]);

            $response->assertStatus(201)
                ->assertJson([
                    'success' => true,
                    'data' => [
                        'fecha_limite' => '2026-12-16',
                    ],
                ]);

            $this->assertStringStartsWith('2026-12-01', $response->json('data.fecha_radicacion'));
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Revertir una visita de VISITADA a REPROGRAMADA en estado EN_CAMPO devuelve la solicitud a ASIGNADA
     */
    public function test_revertir_visita_en_campo_actualiza_estado_de_solicitud_a_asignada(): void
    {
        $enrutador = User::where('email', 'enrutador@cali.gov.co')->firstOrFail();
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();
        $encuestador = User::where('email', 'encuestador1@cali.gov.co')->firstOrFail();

        $hojaRuta = $this->crearHojaRutaDePrueba($enrutador, $encuestador, 1);

        $this->actingAs($ventanilla)
            ->putJson("/api/ventanilla/hojas-ruta/{$hojaRuta->id}/entregar")
            ->assertStatus(200);

        // Segunda entrega sobre la misma ruta debe ser rechazada
        $this->actingAs($ventanilla)
            ->putJson("/api/ventanilla/hojas-ruta/{$hojaRuta->id}/entregar")
            ->assertStatus(422);

        $detalle = $hojaRuta->detalles()->firstOrFail();

        // Marcar 1 sola visita como VISITADA (la ruta pasa a EN_CAMPO, no FINALIZADA)
        $this->actingAs($encuestador)
            ->patchJson("/api/encuestador/detalle/{$detalle->id}/confirmar-llamada", [
                'estado_visita' => 'VISITADA',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('hojas_ruta', ['id' => $hojaRuta->id, 'estado' => 'EN_CAMPO']);
        $this->assertDatabaseHas('solicitudes_encuesta', ['id' => $detalle->solicitud_id, 'estado' => 'VISITADA']);

        // Revertir a REPROGRAMADA mientras la ruta sigue EN_CAMPO
        $this->actingAs($encuestador)
            ->patchJson("/api/encuestador/detalle/{$detalle->id}/confirmar-llamada", [
                'estado_visita' => 'REPROGRAMADA',
            ])
            ->assertStatus(200);

        $this->assertDatabaseHas('solicitudes_encuesta', ['id' => $detalle->solicitud_id, 'estado' => 'ASIGNADA']);
    }

    /**
     * Ventanilla toma automáticamente el punto de atención del operador donde se atiende al usuario
     */
    public function test_ventanilla_asigna_punto_atencion_del_operador_que_atiende_al_usuario(): void
    {
        $ventanilla = User::where('email', 'ventanilla17@cali.gov.co')->firstOrFail();

        $response = $this->actingAs($ventanilla)->postJson('/api/solicitudes', [
            'nombres_solicitante' => 'Laura Sofía',
            'apellidos_solicitante' => 'Mina Paredes',
            'celular' => '3164445566',
            'direccion' => 'Calle 13B # 85-20, Pasoancho',
            'comuna_corregimiento_id' => 17,
            'barrio_id' => 60,
            'latitud' => 3.3768,
            'longitud' => -76.5369,
            'punto_atencion_id' => 2,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('solicitudes_encuesta', [
            'id' => $response->json('data.id'),
            'punto_atencion_id' => $ventanilla->punto_atencion_id,
        ]);
    }
}
