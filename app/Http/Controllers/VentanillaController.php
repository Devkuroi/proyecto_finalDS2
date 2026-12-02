<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\SolicitudEncuesta;
use App\Models\ComunaCorregimiento;
use App\Models\BarrioVereda;
use App\Models\PuntoAtencion;
use App\Models\HojaRuta;
use Carbon\Carbon;

class VentanillaController extends Controller
{
    public const MUNICIPIOS_AJENOS = [
        'bogota', 'bogotá', 'medellin', 'medellín', 'barranquilla', 'bucaramanga',
        'cartagena', 'pereira', 'manizales', 'pasto', 'popayan', 'popayán',
        'yumbo', 'jamundi', 'jamundí', 'palmira', 'candelaria', 'buenaventura',
        'tulua', 'tuluá', 'buga', 'cartago', 'armenia', 'ibague', 'ibagué',
        'cúcuta', 'cucuta', 'valledupar', 'villavicencio', 'santa marta',
        'puerto tejada', 'puertotejada', 'villagorgona', 'poblado campestre',
        'acopi', 'arroyohondo', 'dagua', 'la cumbre', 'vijes', 'pradera', 'florida',
    ];

    /**
     * Muestra la vista de radicación en ventanilla con formulario interactivo y Leaflet GIS
     */
    public function index()
    {
        $usuario = Auth::user()->load(['rol', 'puntoAtencion']);

        $comunas = ComunaCorregimiento::orderBy('tipo')
            ->orderByRaw('CASE WHEN numero IS NULL THEN 999 ELSE numero END ASC')
            ->orderBy('nombre')
            ->get();

        $barriosCatalogo = BarrioVereda::orderBy('nombre')
            ->get(['id', 'comuna_corregimiento_id', 'tipo', 'nombre', 'latitud_referencia', 'longitud_referencia']);

        $puntosAtencion = PuntoAtencion::where('activo', 1)
            ->orderByDesc('es_principal')
            ->orderBy('comuna_numero')
            ->get();

        // Punto de atención asignado al operador de ventanilla por defecto
        $puntoAtencionPredeterminado = $usuario->puntoAtencion ?? $puntosAtencion->first();

        // Solicitudes radicadas hoy por este usuario de ventanilla
        $solicitudesHoy = SolicitudEncuesta::with(['barrio', 'comunaCorregimiento', 'puntoAtencion'])
            ->where('usuario_ventanilla_id', $usuario->id)
            ->whereDate('fecha_radicacion', Carbon::today())
            ->orderByDesc('fecha_radicacion')
            ->take(10)
            ->get();

        return view('ventanilla.index', compact('usuario', 'comunas', 'barriosCatalogo', 'puntosAtencion', 'puntoAtencionPredeterminado', 'solicitudesHoy'));
    }

    /**
     * Endpoint API para registrar una nueva solicitud de encuesta domiciliaria (Req 2 y 3)
     */
    public function storeSolicitud(Request $request)
    {
        $validated = $request->validate([
            'nombres_solicitante' => ['required', 'string', 'min:2', 'max:100'],
            'apellidos_solicitante' => ['required', 'string', 'min:2', 'max:100'],
            'celular' => ['required', 'string', 'regex:/^[0-9]{7,15}$/'],
            'direccion' => ['required', 'string', 'min:5', 'max:255'],
            'comuna_corregimiento_id' => ['required', 'integer', 'exists:comunas_corregimientos,id'],
            'barrio_id' => ['required', 'integer', 'exists:barrios_veredas,id'],
            'latitud' => ['required', 'numeric', 'between:3.30000000,3.53000000'],
            'longitud' => ['required', 'numeric', 'between:-76.65000000,-76.46500000'],
            'punto_atencion_id' => ['nullable', 'integer', 'exists:puntos_atencion,id'],
            'observaciones' => ['nullable', 'string', 'max:1000'],
        ], [
            'nombres_solicitante.required' => 'El nombre del solicitante es obligatorio.',
            'apellidos_solicitante.required' => 'Los apellidos del solicitante son obligatorios.',
            'celular.required' => 'El número de celular de contacto es obligatorio.',
            'celular.regex' => 'Ingrese un número de celular válido (entre 7 y 15 dígitos numéricos).',
            'direccion.required' => 'La dirección física del predio es obligatoria.',
            'comuna_corregimiento_id.required' => 'Debe seleccionar una comuna o corregimiento de Cali.',
            'barrio_id.required' => 'Debe seleccionar un barrio o vereda.',
            'latitud.required' => 'Debe georreferenciar el predio en el mapa interactivo (latitud requerida).',
            'latitud.between' => 'La ubicación seleccionada está fuera de Santiago de Cali. Solo se permite georreferenciar predios dentro de Cali.',
            'longitud.required' => 'Debe georreferenciar el predio en el mapa interactivo (longitud requerida).',
            'longitud.between' => 'La ubicación seleccionada está fuera de Santiago de Cali. Solo se permite georreferenciar predios dentro de Cali.',
            'punto_atencion_id.exists' => 'El punto de atención institucional no es válido.',
        ]);

        // Validación estricta de exclusividad geográfica en Santiago de Cali (evita otros municipios)
        if (!self::esCoordenadaExclusivaCali((float)$validated['latitud'], (float)$validated['longitud'])) {
            return response()->json([
                'success' => false,
                'message' => 'La ubicación seleccionada se encuentra fuera del Distrito de Santiago de Cali o en un municipio vecino no permitido (Jamundí, Yumbo, Palmira, Candelaria, Puerto Tejada).',
                'errors' => [
                    'latitud' => ['La coordenada corresponde a otro municipio fuera de Santiago de Cali.'],
                    'longitud' => ['La coordenada corresponde a otro municipio fuera de Santiago de Cali.'],
                ],
            ], 422);
        }

        // Validación estricta de que la dirección corresponda y exista en Cali
        $validacionDireccion = $this->validarDireccionCali($validated['direccion']);
        if (!$validacionDireccion['valida']) {
            return response()->json([
                'success' => false,
                'message' => $validacionDireccion['mensaje'],
                'errors' => [
                    'direccion' => [$validacionDireccion['mensaje']],
                ],
            ], 422);
        }

        // Validación estricta de coherencia territorial:
        // El barrio seleccionado DEBE pertenecer a la comuna/corregimiento elegida
        $barrioValido = BarrioVereda::where('id', $validated['barrio_id'])
            ->where('comuna_corregimiento_id', $validated['comuna_corregimiento_id'])
            ->exists();

        if (!$barrioValido) {
            return response()->json([
                'success' => false,
                'message' => 'Incoherencia territorial: El barrio o vereda seleccionado no pertenece a la comuna o corregimiento indicada.',
                'errors' => [
                    'barrio_id' => ['El barrio no corresponde a la comuna/corregimiento seleccionada.'],
                ],
            ], 422);
        }

        try {
            DB::beginTransaction();

            $ahora = Carbon::now();
            $fechaLimite = $ahora->copy()->addDays(15)->toDateString(); // Política institucional: +15 días calendario
            $fechaCodigo = $ahora->format('Ymd');

            $usuario = Auth::user();
            $puntoAtencionAtencionId = ($usuario && $usuario->punto_atencion_id)
                ? (int) $usuario->punto_atencion_id
                : (int) ($validated['punto_atencion_id'] ?? PuntoAtencion::where('es_principal', true)->value('id') ?? 1);

            $solicitud = new SolicitudEncuesta();
            $solicitud->radicado_codigo = 'TMP-' . bin2hex(random_bytes(8));
            $solicitud->nombres_solicitante = trim($validated['nombres_solicitante']);
            $solicitud->apellidos_solicitante = trim($validated['apellidos_solicitante']);
            $solicitud->celular = trim($validated['celular']);
            $solicitud->direccion = trim($validated['direccion']);
            $solicitud->comuna_corregimiento_id = $validated['comuna_corregimiento_id'];
            $solicitud->barrio_id = $validated['barrio_id'];
            $solicitud->latitud = $validated['latitud'];
            $solicitud->longitud = $validated['longitud'];
            $solicitud->punto_atencion_id = $puntoAtencionAtencionId;
            $solicitud->usuario_ventanilla_id = $usuario?->id ?? 2; // Operador de ventanilla
            $solicitud->fecha_radicacion = $ahora;
            $solicitud->fecha_limite = $fechaLimite;
            $solicitud->estado = 'RADICADA';
            $solicitud->observaciones = $validated['observaciones'] ?? null;
            $solicitud->save();

            $solicitud->radicado_codigo = sprintf('SOL-%s-%04d', $fechaCodigo, $solicitud->id);
            $solicitud->saveQuietly();

            DB::commit();

            $solicitud->load(['barrio', 'comunaCorregimiento', 'puntoAtencion', 'usuarioVentanilla']);

            return response()->json([
                'success' => true,
                'message' => "Solicitud radicada exitosamente bajo el código {$solicitud->radicado_codigo}.",
                'data' => [
                    'id' => $solicitud->id,
                    'radicado_codigo' => $solicitud->radicado_codigo,
                    'solicitante' => $solicitud->nombre_completo,
                    'celular' => $solicitud->celular,
                    'direccion' => $solicitud->direccion,
                    'barrio' => $solicitud->barrio?->nombre,
                    'comuna_corregimiento' => $solicitud->comunaCorregimiento?->nombre,
                    'latitud' => $solicitud->latitud,
                    'longitud' => $solicitud->longitud,
                    'punto_atencion' => $solicitud->puntoAtencion?->nombre,
                    'fecha_radicacion' => $solicitud->fecha_radicacion->format('Y-m-d H:i:s'),
                    'fecha_limite' => $solicitud->fecha_limite->format('Y-m-d'),
                    'dias_restantes' => $solicitud->dias_restantes,
                    'estado' => $solicitud->estado,
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al radicar la solicitud: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Lista las hojas de ruta pendientes de entrega en ventanilla e historial reciente (Req 7)
     */
    public function hojasRutaPendientes(Request $request)
    {
        $usuario = Auth::user();
        $incluirEntregadas = $request->has('incluir_entregadas')
            ? $request->boolean('incluir_entregadas')
            : true;

        $relaciones = [
            'encuestador:id,nombre,email,identificacion,telefono,punto_atencion_id',
            'enrutador:id,nombre,email',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,es_principal',
            'entregadoPorVentanilla:id,nombre,email',
            'detalles.solicitud.barrio',
            'detalles.solicitud.comunaCorregimiento',
        ];

        $aplicarFiltrosSede = function ($query) use ($request, $usuario) {
            if ($request->filled('punto_atencion_id')) {
                $query->where('punto_atencion_id', (int) $request->query('punto_atencion_id'));
            } elseif ($request->boolean('solo_mi_sede') && $usuario->punto_atencion_id) {
                $query->where('punto_atencion_id', $usuario->punto_atencion_id);
            }
        };

        $pendientesQuery = HojaRuta::with($relaciones)
            ->whereIn('estado', ['GENERADA', 'LISTA_EN_VENTANILLA']);
        $aplicarFiltrosSede($pendientesQuery);
        $pendientes = $pendientesQuery
            ->orderBy('fecha_entrega_programada', 'asc')
            ->orderByDesc('fecha_creacion')
            ->get();

        $entregadas = collect();
        if ($incluirEntregadas) {
            $entregadasQuery = HojaRuta::with($relaciones)
                ->whereIn('estado', ['ENTREGADA_ENCUESTADOR', 'EN_CAMPO', 'FINALIZADA']);
            $aplicarFiltrosSede($entregadasQuery);
            $entregadas = $entregadasQuery
                ->orderByDesc('fecha_entrega_real')
                ->orderByDesc('id')
                ->take(30)
                ->get();
        }

        return response()->json([
            'success' => true,
            'mi_sede_id' => $usuario->punto_atencion_id,
            'total_pendientes' => $pendientes->count(),
            'total_entregadas' => $entregadas->count(),
            'pendientes' => $pendientes,
            'entregadas' => $entregadas,
            'data' => $incluirEntregadas ? $pendientes->concat($entregadas)->values() : $pendientes,
        ]);
    }

    /**
     * Registra la entrega formal en ventanilla de una hoja de ruta al encuestador (Req 7)
     */
    public function entregarHojaRuta(Request $request, int $id)
    {
        $validated = $request->validate([
            'observaciones_entrega' => ['nullable', 'string', 'max:1000'],
        ], [
            'observaciones_entrega.max' => 'Las observaciones de entrega no pueden superar los 1000 caracteres.',
        ]);

        $ahora = Carbon::now();
        $observacionesEntrega = isset($validated['observaciones_entrega'])
            ? trim($validated['observaciones_entrega'])
            : '';

        $resultado = DB::transaction(function () use ($id, $ahora, $observacionesEntrega) {
            $hojaRuta = HojaRuta::with('detalles')->where('id', $id)->lockForUpdate()->first();

            if (!$hojaRuta) {
                return ['status' => 404];
            }

            if (!in_array($hojaRuta->estado, ['GENERADA', 'LISTA_EN_VENTANILLA'], true)) {
                return ['status' => 422, 'hoja' => $hojaRuta];
            }

            $observacionesControl = $hojaRuta->observaciones_control;
            if ($observacionesEntrega !== '') {
                $notaEntrega = '[Entrega Ventanilla]: ' . $observacionesEntrega;
                $observacionesControl = $observacionesControl
                    ? $observacionesControl . "\n" . $notaEntrega
                    : $notaEntrega;
            }

            $hojaRuta->update([
                'estado' => 'ENTREGADA_ENCUESTADOR',
                'fecha_entrega_real' => $ahora,
                'entregado_por_ventanilla_id' => Auth::id(),
                'observaciones_control' => $observacionesControl,
            ]);

            $solicitudIds = $hojaRuta->detalles->pluck('solicitud_id')->all();
            if (!empty($solicitudIds)) {
                SolicitudEncuesta::whereIn('id', $solicitudIds)->update([
                    'estado' => 'ASIGNADA',
                    'updated_at' => $ahora,
                ]);
            }

            return ['status' => 200, 'hoja' => $hojaRuta];
        });

        if ($resultado['status'] === 404) {
            return response()->json([
                'success' => false,
                'message' => 'La hoja de ruta solicitada no fue encontrada.',
            ], 404);
        }

        $hojaRuta = $resultado['hoja'];

        if ($resultado['status'] === 422) {
            return response()->json([
                'success' => false,
                'message' => "La hoja de ruta {$hojaRuta->codigo_ruta} no puede entregarse porque su estado actual es {$hojaRuta->estado}.",
                'errors' => [
                    'estado' => ['Solo se pueden entregar hojas de ruta en estado GENERADA o LISTA_EN_VENTANILLA.'],
                ],
            ], 422);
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
            'message' => "Hoja de ruta {$hojaRuta->codigo_ruta} entregada exitosamente al encuestador.",
            'data' => $hojaRuta,
            'comprobante' => [
                'codigo_ruta' => $hojaRuta->codigo_ruta,
                'fecha_entrega_real' => $hojaRuta->fecha_entrega_real->format('Y-m-d H:i:s'),
                'entregado_por' => $hojaRuta->entregadoPorVentanilla?->nombre ?? Auth::user()->nombre,
                'encuestador' => $hojaRuta->encuestador?->nombre,
                'encuestador_identificacion' => $hojaRuta->encuestador?->identificacion,
                'sede' => $hojaRuta->puntoAtencion?->nombre,
                'total_encuestas' => $hojaRuta->total_encuestas,
                'observaciones_entrega' => $observacionesEntrega !== '' ? $observacionesEntrega : null,
            ],
        ]);
    }

    /**
     * Valida que la dirección física ingresada tenga nomenclatura válida y corresponda a Santiago de Cali
     */
    protected function validarDireccionCali(string $direccion): array
    {
        $dir = trim($direccion);
        if (mb_strlen($dir, 'UTF-8') < 5) {
            return [
                'valida' => false,
                'mensaje' => 'La dirección ingresada es demasiado corta para ser válida en Cali.',
            ];
        }

        $dirLower = mb_strtolower($dir, 'UTF-8');

        foreach (self::MUNICIPIOS_AJENOS as $mun) {
            if (preg_match('/\b' . preg_quote($mun, '/') . '\b/u', $dirLower)) {
                return [
                    'valida' => false,
                    'mensaje' => 'La dirección ingresada hace referencia a otro municipio (' . ucfirst($mun) . ') fuera de Santiago de Cali.',
                ];
            }
        }

        // Patrón de nomenclatura urbana de Cali
        // Ej: Calle 13B # 85-20, Cra 100 # 15-30, Av 6 Norte, Diagonal 23, Transversal 5, Mz 4
        $patronUrbano = '/\b(calle|carrera|cra|cll|cl|cr|avenida|av|diagonal|diag|dg|transversal|trans|tv|autopista|circunvalar|callejon|callejón|pasaje|manzana|mz)\b\.?\s+[0-9a-z#\-\s\.]+/iu';

        // Patrón de nomenclatura rural de Cali (Corregimientos: Pance, La Buitrera, Montebello, Felidia, etc.)
        // Ej: Km 12 Vía Vorágine, Vereda San Francisco, Corregimiento Navarro, Sector La Fonda, Finca El Paraíso
        $patronRural = '/\b(km|kilometro|kilómetro|vereda|corregimiento|sector|finca|lote|parcela|parcelacion|parcelación|hacienda|hda|callejon|callejón|via|vía)\b\.?\s+[0-9a-z#\-\s\.]+/iu';

        if (!preg_match($patronUrbano, $dir) && !preg_match($patronRural, $dir)) {
            return [
                'valida' => false,
                'mensaje' => 'La dirección no cuenta con una nomenclatura válida para Santiago de Cali (debe iniciar o contener Calle, Carrera, Avenida, Diagonal, Transversal, Km, Vereda o Corregimiento con su numeración o referencia).',
            ];
        }

        return [
            'valida' => true,
            'mensaje' => 'Dirección válida en Cali.',
        ];
    }

    /**
     * Valida si las coordenadas geográficas caen estrictamente dentro del Distrito de Santiago de Cali
     * y no en municipios limítrofes (Jamundí, Yumbo, Palmira, Candelaria, Puerto Tejada).
     */
    public static function esCoordenadaExclusivaCali(float $lat, float $lng): bool
    {
        // 1. Marco delimitador de Cali
        if ($lat < 3.30000000 || $lat > 3.53000000 || $lng < -76.65000000 || $lng > -76.46500000) {
            return false;
        }

        // 2. Filtro de exclusión de Jamundí / Puerto Tejada (Suroriente y sur del Río Jamundí/Cauca)
        if ($lat < 3.31200000 && $lng > -76.54000000) {
            return false;
        }

        // 3. Filtro de exclusión de Yumbo (Zona norte industrial y urbana por encima de Menga y Paso del Comercio)
        if ($lat > 3.50000000 && $lng > -76.53500000) {
            return false;
        }

        // 4. Filtro de exclusión de Candelaria / Palmira (Franja oriental al otro lado del Río Cauca)
        if ($lng > -76.46800000 && $lat < 3.48000000) {
            return false;
        }

        return true;
    }
}
