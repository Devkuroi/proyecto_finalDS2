<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\SolicitudEncuesta;
use App\Models\PuntoAtencion;
use App\Models\ComunaCorregimiento;
use App\Models\User;
use App\Models\HojaRuta;
use App\Models\HojaRutaDetalle;
use Carbon\Carbon;

class EnrutadorController extends Controller
{
    /**
     * Muestra la vista de Bitácora Diaria del Enrutador con mapa consolidado (Req 4)
     */
    public function index(Request $request)
    {
        $usuario = Auth::user()->load(['rol', 'puntoAtencion']);
        $puntosAtencion = PuntoAtencion::where('activo', 1)->orderBy('comuna_numero')->get();
        $comunas = ComunaCorregimiento::orderBy('nombre')->get();
        $fechaDefecto = Carbon::today()->toDateString();
        $fechaManana = Carbon::tomorrow()->toDateString();

        return view('enrutador.bitacora', compact('usuario', 'puntosAtencion', 'comunas', 'fechaDefecto', 'fechaManana'));
    }

    /**
     * Endpoint API GET /api/enrutador/bitacora-diaria
     * Consulta todas las solicitudes generadas hoy o por fecha consolidando todas las sedes (Req 4)
     */
    public function bitacoraDiaria(Request $request)
    {
        $fechaConsulta = $request->query('fecha', Carbon::today()->toDateString());
        $puntoAtencionId = $request->query('punto_atencion_id');
        $comunaId = $request->query('comuna_id');
        $zona = $request->query('zona');

        $query = SolicitudEncuesta::with([
            'barrio:id,comuna_corregimiento_id,tipo,nombre,codigo_dane',
            'comunaCorregimiento:id,tipo,numero,nombre,zona',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,latitud,longitud,es_principal',
            'usuarioVentanilla:id,nombre,email,identificacion'
        ])
        ->whereDate('fecha_radicacion', $fechaConsulta);

        if ($puntoAtencionId) {
            $query->where('punto_atencion_id', $puntoAtencionId);
        }

        if ($comunaId) {
            $query->where('comuna_corregimiento_id', $comunaId);
        }

        if ($zona) {
            $query->whereHas('comunaCorregimiento', function ($q) use ($zona) {
                $q->where('zona', strtoupper($zona));
            });
        }

        $solicitudes = $query->orderBy('fecha_radicacion', 'asc')->get();

        // Transformar la colección para incluir datos explícitos requeridos por la bitácora
        $solicitudesFormateadas = $solicitudes->map(fn (SolicitudEncuesta $s) => $this->formatearSolicitud($s));

        // Métricas consolidadas del día
        $totalDia = $solicitudesFormateadas->count();
        $urbanas = $solicitudesFormateadas->where('zona', 'URBANA')->count();
        $rurales = $solicitudesFormateadas->where('zona', 'RURAL')->count();

        // Agrupación por Punto de Atención (Comunas 1, 6, 7, 13, 14, 17, 20 y 21)
        $porPuntoAtencion = PuntoAtencion::where('activo', 1)
            ->get()
            ->map(function ($pto) use ($solicitudesFormateadas) {
                $count = $solicitudesFormateadas->where('punto_atencion_id', $pto->id)->count();
                return [
                    'id' => $pto->id,
                    'nombre' => $pto->nombre,
                    'comuna_numero' => $pto->comuna_numero,
                    'es_principal' => $pto->es_principal,
                    'total_radicadas' => $count,
                ];
            });

        return response()->json([
            'success' => true,
            'fecha_consulta' => $fechaConsulta,
            'total_solicitudes' => $totalDia,
            'metricas' => [
                'total' => $totalDia,
                'urbanas' => $urbanas,
                'rurales' => $rurales,
                'vigentes' => $solicitudesFormateadas->where('esta_vencida', false)->count(),
                'vencidas' => $solicitudesFormateadas->where('esta_vencida', true)->count(),
            ],
            'consolidado_puntos_atencion' => $porPuntoAtencion,
            'data' => $solicitudesFormateadas,
        ]);
    }

    /**
     * Endpoint API GET /api/enrutador/encuestadores
     * Lista usuarios activos con rol ENCUESTADOR y su carga actual de hojas de ruta activas (Req 6)
     */
    public function encuestadoresDisponibles()
    {
        $encuestadores = User::with('puntoAtencion:id,nombre,comuna_numero')
            ->where('activo', 1)
            ->whereHas('rol', fn ($q) => $q->whereRaw('UPPER(nombre) = ?', ['ENCUESTADOR']))
            ->withCount([
                'hojasRutaComoEncuestador as hojas_ruta_activas_count' => fn ($q) => $q->whereIn('estado', [
                    'LISTA_EN_VENTANILLA',
                    'ENTREGADA_ENCUESTADOR',
                    'EN_CAMPO',
                ]),
            ])
            ->orderBy('hojas_ruta_activas_count')
            ->orderBy('nombre')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'nombre' => $u->nombre,
                'email' => $u->email,
                'identificacion' => $u->identificacion,
                'telefono' => $u->telefono,
                'punto_atencion_id' => $u->punto_atencion_id,
                'punto_atencion_nombre' => $u->puntoAtencion?->nombre ?? 'Oficina Central',
                'punto_atencion_comuna' => $u->puntoAtencion?->comuna_numero,
                'hojas_ruta_activas_count' => (int) $u->hojas_ruta_activas_count,
            ]);

        return response()->json([
            'success' => true,
            'total' => $encuestadores->count(),
            'data' => $encuestadores,
        ]);
    }

    /**
     * Endpoint API GET /api/enrutador/solicitudes-disponibles
     * Lista solicitudes en estado RADICADA sin hoja de ruta asignada, priorizadas por vencimiento (Req 6)
     */
    public function solicitudesDisponibles(Request $request)
    {
        $query = SolicitudEncuesta::with([
            'barrio:id,comuna_corregimiento_id,tipo,nombre,codigo_dane',
            'comunaCorregimiento:id,tipo,numero,nombre,zona',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,latitud,longitud,es_principal',
            'usuarioVentanilla:id,nombre,email,identificacion',
        ])
        ->where('estado', 'RADICADA')
        ->whereDoesntHave('hojaRutaDetalle');

        if ($request->filled('punto_atencion_id')) {
            $query->where('punto_atencion_id', (int) $request->query('punto_atencion_id'));
        }

        $comunaId = $request->query('comuna_id') ?? $request->query('comuna_corregimiento_id');
        if ($comunaId) {
            $query->where('comuna_corregimiento_id', (int) $comunaId);
        }

        if ($request->filled('zona')) {
            $zona = strtoupper($request->query('zona'));
            $query->whereHas('comunaCorregimiento', fn ($q) => $q->where('zona', $zona));
        }

        $solicitudes = $query->orderBy('fecha_limite', 'asc')
            ->orderBy('fecha_radicacion', 'asc')
            ->get()
            ->map(fn (SolicitudEncuesta $s) => $this->formatearSolicitud($s));

        return response()->json([
            'success' => true,
            'total' => $solicitudes->count(),
            'data' => $solicitudes,
        ]);
    }

    /**
     * Endpoint API GET /api/enrutador/hojas-ruta
     * Lista las hojas de ruta generadas con sus detalles y relaciones (Req 6)
     */
    public function listarHojasRuta(Request $request)
    {
        $query = HojaRuta::with([
            'encuestador:id,nombre,email,identificacion,telefono,punto_atencion_id',
            'enrutador:id,nombre,email',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,es_principal',
            'entregadoPorVentanilla:id,nombre,email',
            'detalles.solicitud.barrio',
            'detalles.solicitud.comunaCorregimiento',
        ]);

        if ($request->filled('estado')) {
            $query->where('estado', strtoupper($request->query('estado')));
        }

        if ($request->filled('encuestador_id')) {
            $query->where('encuestador_id', (int) $request->query('encuestador_id'));
        }

        if ($request->filled('punto_atencion_id')) {
            $query->where('punto_atencion_id', (int) $request->query('punto_atencion_id'));
        }

        $hojas = $query->orderByDesc('fecha_creacion')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'total' => $hojas->count(),
            'data' => $hojas,
        ]);
    }

    /**
     * Endpoint API POST /api/enrutador/hojas-ruta
     * Genera una hoja de ruta con entre 1 y 20 encuestas (Req 6)
     */
    public function storeHojaRuta(Request $request)
    {
        $validated = $request->validate([
            'encuestador_id' => ['required', 'integer', 'exists:usuarios,id'],
            'punto_atencion_id' => ['nullable', 'integer', 'exists:puntos_atencion,id'],
            'fecha_entrega_programada' => ['nullable', 'date', 'after_or_equal:today'],
            'solicitud_ids' => ['required', 'array', 'min:1', 'max:20'],
            'solicitud_ids.*' => ['required', 'integer', 'distinct', 'exists:solicitudes_encuesta,id'],
            'confirmaciones_llamada' => ['nullable', 'array'],
            'confirmaciones_llamada.*' => ['integer'],
            'observaciones_control' => ['nullable', 'string', 'max:1000'],
        ], [
            'encuestador_id.required' => 'Debe seleccionar un encuestador responsable.',
            'encuestador_id.exists' => 'El encuestador seleccionado no existe en el sistema.',
            'punto_atencion_id.exists' => 'El punto de atención seleccionado no es válido.',
            'fecha_entrega_programada.date' => 'La fecha de entrega programada debe ser una fecha válida.',
            'fecha_entrega_programada.after_or_equal' => 'La fecha de entrega programada no puede ser anterior a hoy.',
            'solicitud_ids.required' => 'Debe seleccionar al menos 1 solicitud para conformar la hoja de ruta.',
            'solicitud_ids.array' => 'El listado de solicitudes debe enviarse como un arreglo.',
            'solicitud_ids.min' => 'Debe seleccionar al menos 1 encuesta para generar la hoja de ruta.',
            'solicitud_ids.max' => 'Cada hoja de ruta puede contener como máximo 20 encuestas.',
            'solicitud_ids.*.distinct' => 'No se permiten solicitudes duplicadas dentro de la misma hoja de ruta.',
            'solicitud_ids.*.exists' => 'Una o más solicitudes seleccionadas no existen en la base de datos.',
        ]);

        $encuestador = User::with('rol')->find((int) $validated['encuestador_id']);
        if (!$encuestador || !$encuestador->activo || !$encuestador->esEncuestador()) {
            return response()->json([
                'success' => false,
                'message' => 'El usuario seleccionado no es un encuestador activo válido.',
                'errors' => [
                    'encuestador_id' => ['Debe seleccionar un usuario activo con rol ENCUESTADOR.'],
                ],
            ], 422);
        }

        $solicitudIds = array_values(array_map('intval', $validated['solicitud_ids']));
        $solicitudes = SolicitudEncuesta::with(['comunaCorregimiento', 'hojaRutaDetalle'])
            ->whereIn('id', $solicitudIds)
            ->get()
            ->keyBy('id');

        $noDisponibles = [];
        foreach ($solicitudIds as $sid) {
            $sol = $solicitudes->get($sid);
            if (!$sol || $sol->estado !== 'RADICADA' || $sol->hojaRutaDetalle !== null) {
                $noDisponibles[] = $sol?->radicado_codigo ?? "ID {$sid}";
            }
        }

        if (!empty($noDisponibles)) {
            return response()->json([
                'success' => false,
                'message' => 'Las siguientes solicitudes ya pertenecen a una hoja de ruta o no están en estado RADICADA: ' . implode(', ', $noDisponibles),
                'errors' => [
                    'solicitud_ids' => ['Todas las solicitudes seleccionadas deben estar en estado RADICADA y sin hoja de ruta asignada.'],
                ],
            ], 422);
        }

        $fechaEntregaProgramada = !empty($validated['fecha_entrega_programada'])
            ? Carbon::parse($validated['fecha_entrega_programada'])->toDateString()
            : Carbon::tomorrow()->toDateString();

        $confirmacionesSet = array_map('intval', $validated['confirmaciones_llamada'] ?? []);

        $zonas = $solicitudes->pluck('comunaCorregimiento.zona')
            ->filter()
            ->map(fn ($z) => strtoupper($z))
            ->unique()
            ->values();

        $zonaRuta = 'MIXTA';
        if ($zonas->count() === 1) {
            $zonaRuta = $zonas->first() === 'RURAL' ? 'RURAL' : 'URBANA';
        }

        $fechaLimiteMinima = Carbon::parse($solicitudes->min('fecha_limite'))->toDateString();

        $totalEncuestas = count($solicitudIds);
        $puntoAtencionEntregaId = $encuestador->punto_atencion_id
            ? (int) $encuestador->punto_atencion_id
            : (int) ($validated['punto_atencion_id'] ?? PuntoAtencion::where('es_principal', true)->value('id') ?? 1);

        try {
            $hojaRuta = DB::transaction(function () use (
                $solicitudIds,
                $totalEncuestas,
                $encuestador,
                $puntoAtencionEntregaId,
                $validated,
                $fechaEntregaProgramada,
                $fechaLimiteMinima,
                $zonaRuta,
                $confirmacionesSet
            ) {
                // Revalidar disponibilidad atómica dentro de la transacción
                $disponiblesCount = SolicitudEncuesta::whereIn('id', $solicitudIds)
                    ->where('estado', 'RADICADA')
                    ->whereDoesntHave('hojaRutaDetalle')
                    ->count();

                if ($disponiblesCount !== $totalEncuestas) {
                    throw new \RuntimeException('CONFLICTO_DISPONIBILIDAD');
                }

                $ahora = Carbon::now();
                $fechaCodigo = $ahora->format('Ymd');

                $hoja = HojaRuta::create([
                    'codigo_ruta' => 'TMP-' . bin2hex(random_bytes(8)),
                    'enrutador_id' => Auth::id(),
                    'encuestador_id' => $encuestador->id,
                    'punto_atencion_id' => $puntoAtencionEntregaId,
                    'zona' => $zonaRuta,
                    'total_encuestas' => $totalEncuestas,
                    'fecha_creacion' => $ahora,
                    'fecha_entrega_programada' => $fechaEntregaProgramada,
                    'fecha_limite_minima' => $fechaLimiteMinima,
                    'estado' => 'LISTA_EN_VENTANILLA',
                    'observaciones_control' => $validated['observaciones_control'] ?? null,
                ]);
                $hoja->update(['codigo_ruta' => sprintf('HR-%s-%04d', $fechaCodigo, $hoja->id)]);

                foreach ($solicitudIds as $indice => $solicitudId) {
                    $confirmada = in_array($solicitudId, $confirmacionesSet, true);
                    HojaRutaDetalle::create([
                        'hoja_ruta_id' => $hoja->id,
                        'solicitud_id' => $solicitudId,
                        'orden_visita' => $indice + 1,
                        'llamada_confirmada' => $confirmada,
                        'fecha_confirmacion_llamada' => $confirmada ? $ahora : null,
                        'estado_visita' => $confirmada ? 'CONFIRMADA' : 'PENDIENTE',
                    ]);
                }

                SolicitudEncuesta::whereIn('id', $solicitudIds)->update([
                    'estado' => 'EN_RUTA',
                    'updated_at' => $ahora,
                ]);

                return $hoja;
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'CONFLICTO_DISPONIBILIDAD') {
                return response()->json([
                    'success' => false,
                    'message' => 'Una o más solicitudes fueron asignadas simultáneamente. Recargue la lista e intente nuevamente.',
                    'errors' => [
                        'solicitud_ids' => ['Las solicitudes ya no se encuentran disponibles en estado RADICADA.'],
                    ],
                ], 422);
            }
            throw $e;
        }

        $hojaRuta->load([
            'encuestador:id,nombre,email,identificacion,telefono,punto_atencion_id',
            'enrutador:id,nombre,email',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,es_principal',
            'entregadoPorVentanilla:id,nombre,email',
            'detalles.solicitud.barrio',
            'detalles.solicitud.comunaCorregimiento',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Hoja de ruta {$hojaRuta->codigo_ruta} generada exitosamente con {$totalEncuestas} " . ($totalEncuestas === 1 ? 'encuesta.' : 'encuestas.'),
            'data' => $hojaRuta,
        ], 201);
    }

    /**
     * Formatea una solicitud con los campos requeridos por la bitácora y el módulo de enrutamiento
     */
    protected function formatearSolicitud(SolicitudEncuesta $s): array
    {
        return [
            'id' => $s->id,
            'radicado_codigo' => $s->radicado_codigo,
            'solicitante' => $s->nombre_completo,
            'nombres' => $s->nombres_solicitante,
            'apellidos' => $s->apellidos_solicitante,
            'celular' => $s->celular,
            'direccion' => $s->direccion,
            'comuna_corregimiento_id' => $s->comuna_corregimiento_id,
            'comuna_nombre' => $s->comunaCorregimiento?->nombre ?? 'N/D',
            'comuna_numero' => $s->comunaCorregimiento?->numero,
            'zona' => $s->comunaCorregimiento?->zona ?? 'URBANA',
            'barrio_id' => $s->barrio_id,
            'barrio_nombre' => $s->barrio?->nombre ?? 'N/D',
            'latitud' => (float) $s->latitud,
            'longitud' => (float) $s->longitud,
            'punto_atencion_id' => $s->punto_atencion_id,
            'punto_atencion_nombre' => $s->puntoAtencion?->nombre ?? 'N/D',
            'punto_atencion_comuna' => $s->puntoAtencion?->comuna_numero,
            'usuario_ventanilla' => $s->usuarioVentanilla?->nombre ?? 'N/D',
            'fecha_radicacion' => $s->fecha_radicacion->format('Y-m-d H:i:s'),
            'hora_radicacion' => $s->fecha_radicacion->format('h:i A'),
            'fecha_limite' => $s->fecha_limite->format('Y-m-d'),
            'dias_restantes' => $s->dias_restantes,
            'esta_vencida' => $s->esta_vencida,
            'estado' => $s->estado,
            'observaciones' => $s->observaciones,
        ];
    }
}
