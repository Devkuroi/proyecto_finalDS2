<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\SolicitudEncuesta;
use App\Models\ComunaCorregimiento;
use App\Models\PuntoAtencion;
use App\Models\HojaRuta;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Dashboard general o vista específica según el rol autenticado
     */
    public function index(Request $request)
    {
        $usuario = Auth::user()->load(['rol', 'puntoAtencion']);
        $rolNombre = strtoupper($usuario->rol->nombre);

        // Si es Ventanilla o Enrutador, redirigir a su módulo operativo de Entrega 1
        if ($rolNombre === 'VENTANILLA') {
            return redirect()->route('ventanilla.index');
        }

        if ($rolNombre === 'ENRUTADOR') {
            return redirect()->route('enrutador.bitacora');
        }

        $puntosAtencion = PuntoAtencion::where('activo', 1)
            ->orderByDesc('es_principal')
            ->orderBy('comuna_numero')
            ->get();

        $vista = $rolNombre === 'ENCUESTADOR'
            ? (view()->exists('dashboard.encuestador') ? 'dashboard.encuestador' : 'dashboard.placeholder')
            : (view()->exists('dashboard.admin') ? 'dashboard.admin' : 'dashboard.placeholder');

        $data = compact('usuario', 'rolNombre', 'puntosAtencion');
        if ($vista === 'dashboard.placeholder') {
            $data['stats'] = [
                'total_sedes' => $puntosAtencion->count(),
                'total_solicitudes_hoy' => SolicitudEncuesta::whereDate('fecha_radicacion', Carbon::today())->count(),
                'total_historico' => SolicitudEncuesta::count(),
                'total_usuarios' => User::count(),
            ];
        }

        return view($vista, $data);
    }

    /**
     * Endpoint API GET /api/dashboard/metricas
     * Analítica en tiempo real sobre BD para Administrador y Calidad (Req 9)
     */
    public function metricas(Request $request)
    {
        $request->validate([
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'punto_atencion_id' => ['nullable', 'integer', 'exists:puntos_atencion,id'],
            'zona' => ['nullable', 'string', 'in:URBANA,RURAL,urbana,rural'],
        ], [
            'fecha_inicio.date' => 'La fecha de inicio debe ser una fecha válida.',
            'fecha_fin.date' => 'La fecha de fin debe ser una fecha válida.',
            'punto_atencion_id.exists' => 'El punto de atención seleccionado no existe.',
            'zona.in' => 'La zona debe ser URBANA o RURAL.',
        ]);

        $analytics = $this->buildAnalyticsData($request);

        return response()->json([
            'success' => true,
            'filtros' => $analytics['filtros'],
            'resumen_estados' => $analytics['resumen_estados'],
            'cumplimiento_15_dias' => $analytics['cumplimiento_15_dias'],
            'por_punto_atencion' => $analytics['por_punto_atencion'],
            'por_comuna_corregimiento' => $analytics['por_comuna_corregimiento'],
            'hojas_ruta_resumen' => $analytics['hojas_ruta_resumen'],
            'cargas_encuestadores' => $analytics['cargas_encuestadores'],
            'tendencia_diaria' => $analytics['tendencia_diaria'],
            'mapa_solicitudes' => $analytics['mapa_solicitudes'],
        ]);
    }

    /**
     * Endpoint API GET /api/admin/reportes/pdf
     * Genera informe institucional PDF consolidado con DomPDF (Req 8)
     */
    public function descargarPdf(Request $request)
    {
        $request->validate([
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'punto_atencion_id' => ['nullable', 'integer', 'exists:puntos_atencion,id'],
            'zona' => ['nullable', 'string', 'in:URBANA,RURAL,urbana,rural'],
            'tipo_reporte' => ['nullable', 'string', 'in:consolidado,cumplimiento_15dias,hojas_ruta,rendimiento_sedes'],
        ], [
            'fecha_inicio.date' => 'La fecha de inicio debe ser válida.',
            'fecha_fin.date' => 'La fecha de fin debe ser válida.',
            'punto_atencion_id.exists' => 'El punto de atención no existe.',
            'tipo_reporte.in' => 'Tipo de reporte no válido.',
        ]);

        $tipoReporte = $request->query('tipo_reporte', 'consolidado');
        $analytics = $this->buildAnalyticsData($request, true);
        $usuario = Auth::user()->load('rol');

        $puntoFiltrado = $request->filled('punto_atencion_id')
            ? PuntoAtencion::find((int) $request->query('punto_atencion_id'))
            : null;

        $titulos = [
            'consolidado' => 'Informe Consolidado de Gestión y Georreferenciación de Encuestas',
            'cumplimiento_15dias' => 'Informe de Cumplimiento: Política Institucional de 15 Días',
            'hojas_ruta' => 'Informe Operativo de Hojas de Ruta y Asignación en Campo',
            'rendimiento_sedes' => 'Informe de Rendimiento por Punto de Atención (Red Cali)',
        ];

        $reportData = [
            'tituloInforme' => $titulos[$tipoReporte] ?? $titulos['consolidado'],
            'tipoReporte' => $tipoReporte,
            'fechaGeneracion' => Carbon::now()->format('Y-m-d H:i:s'),
            'generadoPor' => $usuario,
            'puntoFiltrado' => $puntoFiltrado,
            'filtros' => $analytics['filtros'],
            'resumenEstados' => $analytics['resumen_estados'],
            'cumplimiento15Dias' => $analytics['cumplimiento_15_dias'],
            'porPuntoAtencion' => $analytics['por_punto_atencion'],
            'porComunaCorregimiento' => $analytics['por_comuna_corregimiento'],
            'hojasRutaResumen' => $analytics['hojas_ruta_resumen'],
            'cargasEncuestadores' => $analytics['cargas_encuestadores'],
            'hojasRuta' => $analytics['hojas_ruta_coleccion'],
            'solicitudes' => $analytics['solicitudes_coleccion'],
        ];

        $pdf = Pdf::loadView('reports.pdf_consolidado', $reportData)
            ->setPaper('letter', 'portrait');

        $filename = sprintf('reporte-encuestas-cali-%s-%s.pdf', $tipoReporte, Carbon::now()->format('Ymd-His'));

        if ($request->boolean('preview')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }

    /**
     * Construye las métricas reales desde BD mediante agregaciones SQL (con límite de filas en mapas y PDF)
     */
    protected function buildAnalyticsData(Request $request, bool $incluirColecciones = false): array
    {
        $fechaInicio = $request->query('fecha_inicio');
        $fechaFin = $request->query('fecha_fin');
        $puntoAtencionId = $request->filled('punto_atencion_id')
            ? (int) $request->query('punto_atencion_id')
            : null;
        $zona = $request->filled('zona') ? strtoupper($request->query('zona')) : null;

        $hoyStr = Carbon::today()->toDateString();
        $en3DiasStr = Carbon::today()->addDays(3)->toDateString();

        $aplicarFiltrosSolicitudes = function ($query, string $alias = 'solicitudes_encuesta') use ($fechaInicio, $fechaFin, $puntoAtencionId, $zona) {
            if ($fechaInicio) {
                $query->whereDate("{$alias}.fecha_radicacion", '>=', $fechaInicio);
            }
            if ($fechaFin) {
                $query->whereDate("{$alias}.fecha_radicacion", '<=', $fechaFin);
            }
            if ($puntoAtencionId) {
                $query->where("{$alias}.punto_atencion_id", $puntoAtencionId);
            }
            if ($zona) {
                $query->whereExists(function ($sub) use ($alias, $zona) {
                    $sub->selectRaw('1')
                        ->from('comunas_corregimientos')
                        ->whereColumn('comunas_corregimientos.id', "{$alias}.comuna_corregimiento_id")
                        ->where('comunas_corregimientos.zona', $zona);
                });
            }
        };

        $solBase = DB::table('solicitudes_encuesta');
        $aplicarFiltrosSolicitudes($solBase);

        // 1 y 2. Resumen por estado y cumplimiento de 15 días en una sola agregación SQL
        $totalesRow = (clone $solBase)->selectRaw("
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN estado = 'RADICADA' THEN 1 ELSE 0 END), 0) AS radicadas,
            COALESCE(SUM(CASE WHEN estado = 'EN_RUTA' THEN 1 ELSE 0 END), 0) AS en_ruta,
            COALESCE(SUM(CASE WHEN estado = 'ASIGNADA' THEN 1 ELSE 0 END), 0) AS asignadas,
            COALESCE(SUM(CASE WHEN estado = 'VISITADA' THEN 1 ELSE 0 END), 0) AS visitadas,
            COALESCE(SUM(CASE WHEN estado = 'ANULADA' THEN 1 ELSE 0 END), 0) AS anuladas,
            COALESCE(SUM(CASE WHEN estado <> 'ANULADA' THEN 1 ELSE 0 END), 0) AS evaluables,
            COALESCE(SUM(CASE WHEN estado <> 'ANULADA' AND (estado = 'VISITADA' OR fecha_limite > ?) THEN 1 ELSE 0 END), 0) AS en_plazo,
            COALESCE(SUM(CASE WHEN estado <> 'ANULADA' AND estado <> 'VISITADA' AND fecha_limite BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS por_vencer_3_dias,
            COALESCE(SUM(CASE WHEN estado <> 'ANULADA' AND estado <> 'VISITADA' AND fecha_limite < ? THEN 1 ELSE 0 END), 0) AS vencidas
        ", [$en3DiasStr, $hoyStr, $en3DiasStr, $hoyStr])->first();

        $resumenEstados = [
            'total' => (int) ($totalesRow->total ?? 0),
            'RADICADA' => (int) ($totalesRow->radicadas ?? 0),
            'EN_RUTA' => (int) ($totalesRow->en_ruta ?? 0),
            'ASIGNADA' => (int) ($totalesRow->asignadas ?? 0),
            'VISITADA' => (int) ($totalesRow->visitadas ?? 0),
            'ANULADA' => (int) ($totalesRow->anuladas ?? 0),
        ];

        $totalEvaluables = (int) ($totalesRow->evaluables ?? 0);
        $vencidas = (int) ($totalesRow->vencidas ?? 0);
        $cumplimiento15Dias = [
            'total_evaluables' => $totalEvaluables,
            'en_plazo' => (int) ($totalesRow->en_plazo ?? 0),
            'por_vencer_3_dias' => (int) ($totalesRow->por_vencer_3_dias ?? 0),
            'vencidas' => $vencidas,
            'tasa_cumplimiento_pct' => $totalEvaluables > 0
                ? round((($totalEvaluables - $vencidas) / $totalEvaluables) * 100, 2)
                : 100.0,
        ];

        // 3. Por punto de atención (8 sedes activas)
        $statsPorSede = (clone $solBase)
            ->selectRaw("
                punto_atencion_id,
                COUNT(*) AS total_solicitudes,
                COALESCE(SUM(CASE WHEN estado = 'RADICADA' THEN 1 ELSE 0 END), 0) AS radicadas,
                COALESCE(SUM(CASE WHEN estado = 'EN_RUTA' THEN 1 ELSE 0 END), 0) AS en_ruta,
                COALESCE(SUM(CASE WHEN estado = 'ASIGNADA' THEN 1 ELSE 0 END), 0) AS asignadas,
                COALESCE(SUM(CASE WHEN estado = 'VISITADA' THEN 1 ELSE 0 END), 0) AS visitadas,
                COALESCE(SUM(CASE WHEN estado <> 'ANULADA' AND estado <> 'VISITADA' AND fecha_limite BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) AS por_vencer,
                COALESCE(SUM(CASE WHEN estado <> 'ANULADA' AND estado <> 'VISITADA' AND fecha_limite < ? THEN 1 ELSE 0 END), 0) AS vencidas
            ", [$hoyStr, $en3DiasStr, $hoyStr])
            ->groupBy('punto_atencion_id')
            ->get()
            ->keyBy('punto_atencion_id');

        $sedes = PuntoAtencion::where('activo', 1)
            ->orderByDesc('es_principal')
            ->orderBy('comuna_numero')
            ->get();

        $porPuntoAtencion = $sedes->map(function (PuntoAtencion $sede) use ($statsPorSede) {
            $fila = $statsPorSede->get($sede->id);

            return [
                'id' => $sede->id,
                'nombre' => $sede->nombre,
                'codigo' => $sede->codigo,
                'comuna_numero' => $sede->comuna_numero,
                'es_principal' => (bool) $sede->es_principal,
                'total_solicitudes' => (int) ($fila->total_solicitudes ?? 0),
                'radicadas' => (int) ($fila->radicadas ?? 0),
                'en_ruta' => (int) ($fila->en_ruta ?? 0),
                'asignadas' => (int) ($fila->asignadas ?? 0),
                'visitadas' => (int) ($fila->visitadas ?? 0),
                'por_vencer' => (int) ($fila->por_vencer ?? 0),
                'vencidas' => (int) ($fila->vencidas ?? 0),
            ];
        })->values();

        // 4. Por comuna o corregimiento
        $comunaRows = DB::table('solicitudes_encuesta as s')
            ->join('comunas_corregimientos as cc', 'cc.id', '=', 's.comuna_corregimiento_id')
            ->selectRaw("
                s.comuna_corregimiento_id,
                cc.nombre,
                cc.tipo,
                cc.numero,
                cc.zona,
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN s.estado = 'RADICADA' THEN 1 ELSE 0 END), 0) AS radicadas,
                COALESCE(SUM(CASE WHEN s.estado = 'VISITADA' THEN 1 ELSE 0 END), 0) AS visitadas,
                COALESCE(SUM(CASE WHEN s.estado NOT IN ('VISITADA', 'ANULADA') AND s.fecha_limite < ? THEN 1 ELSE 0 END), 0) AS vencidas
            ", [$hoyStr]);
        $aplicarFiltrosSolicitudes($comunaRows, 's');
        $porComunaCorregimiento = $comunaRows
            ->groupBy('s.comuna_corregimiento_id', 'cc.nombre', 'cc.tipo', 'cc.numero', 'cc.zona')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'comuna_corregimiento_id' => (int) $row->comuna_corregimiento_id,
                'nombre' => $row->nombre,
                'tipo' => $row->tipo,
                'numero' => $row->numero !== null ? (int) $row->numero : null,
                'zona' => $row->zona,
                'total' => (int) $row->total,
                'radicadas' => (int) $row->radicadas,
                'visitadas' => (int) $row->visitadas,
                'vencidas' => (int) $row->vencidas,
            ])
            ->values();

        // 5. Hojas de ruta (agregado SQL)
        $aplicarFiltrosHojas = function ($query, string $alias = 'hojas_ruta') use ($fechaInicio, $fechaFin, $puntoAtencionId, $zona) {
            if ($fechaInicio) {
                $query->whereDate("{$alias}.fecha_creacion", '>=', $fechaInicio);
            }
            if ($fechaFin) {
                $query->whereDate("{$alias}.fecha_creacion", '<=', $fechaFin);
            }
            if ($puntoAtencionId) {
                $query->where("{$alias}.punto_atencion_id", $puntoAtencionId);
            }
            if ($zona) {
                $query->where("{$alias}.zona", $zona);
            }
        };

        $hojasBase = DB::table('hojas_ruta');
        $aplicarFiltrosHojas($hojasBase);
        $hojaStatsRow = (clone $hojasBase)->selectRaw("
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN estado = 'GENERADA' THEN 1 ELSE 0 END), 0) AS generada,
            COALESCE(SUM(CASE WHEN estado = 'LISTA_EN_VENTANILLA' THEN 1 ELSE 0 END), 0) AS lista_en_ventanilla,
            COALESCE(SUM(CASE WHEN estado = 'ENTREGADA_ENCUESTADOR' THEN 1 ELSE 0 END), 0) AS entregada_encuestador,
            COALESCE(SUM(CASE WHEN estado = 'EN_CAMPO' THEN 1 ELSE 0 END), 0) AS en_campo,
            COALESCE(SUM(CASE WHEN estado = 'FINALIZADA' THEN 1 ELSE 0 END), 0) AS finalizada
        ")->first();

        $hojasRutaResumen = [
            'total' => (int) ($hojaStatsRow->total ?? 0),
            'GENERADA' => (int) ($hojaStatsRow->generada ?? 0),
            'LISTA_EN_VENTANILLA' => (int) ($hojaStatsRow->lista_en_ventanilla ?? 0),
            'ENTREGADA_ENCUESTADOR' => (int) ($hojaStatsRow->entregada_encuestador ?? 0),
            'EN_CAMPO' => (int) ($hojaStatsRow->en_campo ?? 0),
            'FINALIZADA' => (int) ($hojaStatsRow->finalizada ?? 0),
        ];

        // 6. Cargas de encuestadores (agregados SQL)
        $cargasPorEnc = (clone $hojasBase)
            ->selectRaw("
                encuestador_id,
                COUNT(*) AS total_hojas_ruta,
                COALESCE(SUM(CASE WHEN estado IN ('GENERADA', 'LISTA_EN_VENTANILLA') THEN 1 ELSE 0 END), 0) AS rutas_pendientes_ventanilla,
                COALESCE(SUM(CASE WHEN estado IN ('ENTREGADA_ENCUESTADOR', 'EN_CAMPO') THEN 1 ELSE 0 END), 0) AS rutas_activas_campo,
                COALESCE(SUM(CASE WHEN estado = 'FINALIZADA' THEN 1 ELSE 0 END), 0) AS rutas_finalizadas,
                COALESCE(SUM(total_encuestas), 0) AS total_encuestas_asignadas
            ")
            ->groupBy('encuestador_id')
            ->get()
            ->keyBy('encuestador_id');

        $visitadasPorEncQuery = DB::table('hoja_ruta_detalle as d')
            ->join('hojas_ruta as hr', 'hr.id', '=', 'd.hoja_ruta_id')
            ->where('d.estado_visita', 'VISITADA');
        $aplicarFiltrosHojas($visitadasPorEncQuery, 'hr');
        $visitadasPorEnc = $visitadasPorEncQuery
            ->selectRaw('hr.encuestador_id, COUNT(*) AS visitadas')
            ->groupBy('hr.encuestador_id')
            ->pluck('visitadas', 'hr.encuestador_id');

        $encuestadores = User::with('puntoAtencion:id,nombre,comuna_numero')
            ->where('activo', 1)
            ->whereHas('rol', fn ($q) => $q->whereRaw('UPPER(nombre) = ?', ['ENCUESTADOR']))
            ->orderBy('nombre')
            ->get();

        $cargasEncuestadores = $encuestadores->map(function (User $enc) use ($cargasPorEnc, $visitadasPorEnc) {
            $fila = $cargasPorEnc->get($enc->id);

            return [
                'id' => $enc->id,
                'nombre' => $enc->nombre,
                'email' => $enc->email,
                'punto_atencion_nombre' => $enc->puntoAtencion?->nombre ?? 'Oficina Central',
                'total_hojas_ruta' => (int) ($fila->total_hojas_ruta ?? 0),
                'rutas_pendientes_ventanilla' => (int) ($fila->rutas_pendientes_ventanilla ?? 0),
                'rutas_activas_campo' => (int) ($fila->rutas_activas_campo ?? 0),
                'rutas_finalizadas' => (int) ($fila->rutas_finalizadas ?? 0),
                'total_encuestas_asignadas' => (int) ($fila->total_encuestas_asignadas ?? 0),
                'total_encuestas_visitadas' => (int) ($visitadasPorEnc[$enc->id] ?? 0),
            ];
        })->values();

        // 7. Tendencia diaria (agregado SQL)
        $tendenciaQuery = DB::table('solicitudes_encuesta as s')
            ->join('comunas_corregimientos as cc', 'cc.id', '=', 's.comuna_corregimiento_id')
            ->selectRaw("
                DATE(s.fecha_radicacion) AS fecha,
                COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN cc.zona = 'URBANA' THEN 1 ELSE 0 END), 0) AS urbanas,
                COALESCE(SUM(CASE WHEN cc.zona = 'RURAL' THEN 1 ELSE 0 END), 0) AS rurales,
                COALESCE(SUM(CASE WHEN s.estado = 'VISITADA' THEN 1 ELSE 0 END), 0) AS visitadas
            ");
        $aplicarFiltrosSolicitudes($tendenciaQuery, 's');
        $tendenciaDiaria = $tendenciaQuery
            ->groupByRaw('DATE(s.fecha_radicacion)')
            ->orderBy('fecha')
            ->get()
            ->map(fn ($row) => [
                'fecha' => $row->fecha,
                'total' => (int) $row->total,
                'urbanas' => (int) $row->urbanas,
                'rurales' => (int) $row->rurales,
                'visitadas' => (int) $row->visitadas,
            ])
            ->values();

        // 8. Puntos para mapa georreferenciado (limitado a 500 recientes)
        $mapaQuery = SolicitudEncuesta::with([
            'barrio:id,comuna_corregimiento_id,tipo,nombre',
            'comunaCorregimiento:id,tipo,numero,nombre,zona',
            'puntoAtencion:id,nombre,codigo,comuna_numero,es_principal',
        ]);
        $aplicarFiltrosSolicitudes($mapaQuery);
        $mapaSolicitudes = $mapaQuery
            ->orderByDesc('fecha_radicacion')
            ->limit(500)
            ->get()
            ->map(function (SolicitudEncuesta $s) {
                return [
                    'id' => $s->id,
                    'radicado_codigo' => $s->radicado_codigo,
                    'solicitante' => $s->nombre_completo,
                    'direccion' => $s->direccion,
                    'barrio' => $s->barrio?->nombre ?? 'N/D',
                    'comuna' => $s->comunaCorregimiento?->nombre ?? 'N/D',
                    'zona' => $s->comunaCorregimiento?->zona ?? 'URBANA',
                    'latitud' => (float) $s->latitud,
                    'longitud' => (float) $s->longitud,
                    'punto_atencion_id' => $s->punto_atencion_id,
                    'punto_atencion' => $s->puntoAtencion?->nombre ?? 'N/D',
                    'estado' => $s->estado,
                    'fecha_radicacion' => $s->fecha_radicacion->format('Y-m-d H:i:s'),
                    'fecha_limite' => $s->fecha_limite->format('Y-m-d'),
                    'dias_restantes' => $s->dias_restantes,
                    'esta_vencida' => $s->esta_vencida,
                ];
            })
            ->values();

        // 9. Colecciones para PDF (solo cuando se descarga informe)
        $hojasRuta = collect();
        $solicitudes = collect();
        if ($incluirColecciones) {
            $hojasDetalleQuery = HojaRuta::with([
                'encuestador:id,nombre,email,identificacion',
                'puntoAtencion:id,nombre,comuna_numero',
                'detalles:id,hoja_ruta_id,solicitud_id,estado_visita,llamada_confirmada',
            ]);
            $aplicarFiltrosHojas($hojasDetalleQuery);
            $hojasRuta = $hojasDetalleQuery->orderByDesc('fecha_creacion')->orderByDesc('id')->limit(50)->get();

            $solicitudesDetalleQuery = SolicitudEncuesta::with([
                'barrio:id,comuna_corregimiento_id,tipo,nombre',
                'comunaCorregimiento:id,tipo,numero,nombre,zona',
                'puntoAtencion:id,nombre,codigo,comuna_numero,es_principal',
            ]);
            $aplicarFiltrosSolicitudes($solicitudesDetalleQuery);
            $solicitudes = $solicitudesDetalleQuery->orderByDesc('fecha_radicacion')->limit(60)->get();
        }

        return [
            'filtros' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'punto_atencion_id' => $puntoAtencionId,
                'zona' => $zona,
            ],
            'resumen_estados' => $resumenEstados,
            'cumplimiento_15_dias' => $cumplimiento15Dias,
            'por_punto_atencion' => $porPuntoAtencion,
            'por_comuna_corregimiento' => $porComunaCorregimiento,
            'hojas_ruta_resumen' => $hojasRutaResumen,
            'cargas_encuestadores' => $cargasEncuestadores,
            'tendencia_diaria' => $tendenciaDiaria,
            'mapa_solicitudes' => $mapaSolicitudes,
            'hojas_ruta_coleccion' => $hojasRuta,
            'solicitudes_coleccion' => $solicitudes,
        ];
    }
}
