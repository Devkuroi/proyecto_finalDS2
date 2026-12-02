<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\HojaRuta;
use App\Models\HojaRutaDetalle;
use Carbon\Carbon;

class EncuestadorController extends Controller
{
    /**
     * Endpoint API GET /api/encuestador/mis-rutas
     * Retorna las hojas de ruta entregadas al encuestador y las pendientes en ventanilla (Req 7)
     */
    public function misRutas(Request $request)
    {
        $usuario = Auth::user();
        $encuestadorId = $usuario->esAdministrador() && $request->filled('encuestador_id')
            ? (int) $request->query('encuestador_id')
            : ($usuario->esAdministrador() ? null : $usuario->id);

        $rutasEntregadasQuery = HojaRuta::with([
            'encuestador:id,nombre,email,identificacion,telefono',
            'enrutador:id,nombre,email',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,latitud,longitud,es_principal',
            'entregadoPorVentanilla:id,nombre,email',
            'detalles.solicitud.barrio',
            'detalles.solicitud.comunaCorregimiento',
        ])->whereIn('estado', ['ENTREGADA_ENCUESTADOR', 'EN_CAMPO', 'FINALIZADA']);

        $pendientesQuery = HojaRuta::with([
            'encuestador:id,nombre,email,identificacion,telefono',
            'enrutador:id,nombre,email',
            'puntoAtencion:id,nombre,codigo,comuna_numero,direccion,latitud,longitud,es_principal',
        ])->whereIn('estado', ['GENERADA', 'LISTA_EN_VENTANILLA']);

        if ($encuestadorId !== null) {
            $rutasEntregadasQuery->where('encuestador_id', $encuestadorId);
            $pendientesQuery->where('encuestador_id', $encuestadorId);
        }

        $rutasEntregadas = $rutasEntregadasQuery
            ->orderByDesc('fecha_entrega_real')
            ->orderByDesc('id')
            ->get();

        $pendientesEnVentanilla = $pendientesQuery
            ->orderBy('fecha_entrega_programada', 'asc')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'success' => true,
            'total_rutas' => $rutasEntregadas->count(),
            'total_pendientes_en_ventanilla' => $pendientesEnVentanilla->count(),
            'data' => $rutasEntregadas,
            'pendientes_en_ventanilla' => $pendientesEnVentanilla,
        ]);
    }

    /**
     * Endpoint API PATCH /api/encuestador/detalle/{detalleId}/confirmar-llamada
     * Permite confirmar llamada previa, registrar observaciones y actualizar estado de visita (Req 7)
     */
    public function confirmarLlamada(Request $request, int $detalleId)
    {
        $detalle = HojaRutaDetalle::with(['hojaRuta', 'solicitud'])->find($detalleId);

        if (!$detalle) {
            return response()->json([
                'success' => false,
                'message' => 'El detalle de hoja de ruta solicitado no existe.',
            ], 404);
        }

        $usuario = Auth::user();
        if (!$usuario->esAdministrador() && (int) $detalle->hojaRuta->encuestador_id !== (int) $usuario->id) {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para modificar una encuesta asignada a otro encuestador.',
            ], 403);
        }

        $validated = $request->validate([
            'llamada_confirmada' => ['nullable', 'boolean'],
            'estado_visita' => ['nullable', 'string', 'in:PENDIENTE,CONFIRMADA,VISITADA,REPROGRAMADA,NO_LOCALIZADA'],
            'observaciones_visita' => ['nullable', 'string', 'max:1000'],
        ], [
            'llamada_confirmada.boolean' => 'El campo llamada_confirmada debe ser verdadero o falso.',
            'estado_visita.in' => 'El estado de visita debe ser PENDIENTE, CONFIRMADA, VISITADA, REPROGRAMADA o NO_LOCALIZADA.',
            'observaciones_visita.max' => 'Las observaciones de la visita no pueden exceder 1000 caracteres.',
        ]);

        $ahora = Carbon::now();

        DB::transaction(function () use ($request, $detalle, $validated, $ahora) {
            $llamadaConfirmada = $request->has('llamada_confirmada')
                ? $request->boolean('llamada_confirmada')
                : $detalle->llamada_confirmada;

            $estadoVisita = $detalle->estado_visita;
            if (!empty($validated['estado_visita'])) {
                $estadoVisita = strtoupper($validated['estado_visita']);
            } elseif ($request->has('llamada_confirmada')) {
                if ($llamadaConfirmada && $detalle->estado_visita === 'PENDIENTE') {
                    $estadoVisita = 'CONFIRMADA';
                } elseif (!$llamadaConfirmada && $detalle->estado_visita === 'CONFIRMADA') {
                    $estadoVisita = 'PENDIENTE';
                }
            }

            $datosActualizar = [
                'llamada_confirmada' => $llamadaConfirmada,
                'fecha_confirmacion_llamada' => $llamadaConfirmada
                    ? ($detalle->fecha_confirmacion_llamada ?? $ahora)
                    : null,
                'estado_visita' => $estadoVisita,
            ];

            if ($request->exists('observaciones_visita')) {
                $datosActualizar['observaciones_visita'] = $validated['observaciones_visita'];
            }

            $detalle->update($datosActualizar);

            $hojaRuta = $detalle->hojaRuta;

            if ($estadoVisita === 'VISITADA') {
                if ($detalle->solicitud && $detalle->solicitud->estado !== 'VISITADA') {
                    $detalle->solicitud->update(['estado' => 'VISITADA']);
                }

                $pendientesDeVisitar = $hojaRuta->detalles()
                    ->where('estado_visita', '!=', 'VISITADA')
                    ->exists();

                $nuevoEstadoRuta = $pendientesDeVisitar ? 'EN_CAMPO' : 'FINALIZADA';
                if ($hojaRuta->estado !== $nuevoEstadoRuta) {
                    $hojaRuta->update(['estado' => $nuevoEstadoRuta]);
                }
            } else {
                if ($detalle->solicitud && $detalle->solicitud->estado === 'VISITADA') {
                    $detalle->solicitud->update(['estado' => 'ASIGNADA']);
                }
                if ($hojaRuta->estado === 'FINALIZADA') {
                    $hojaRuta->update(['estado' => 'EN_CAMPO']);
                }
            }
        });

        $detalle->refresh()->load([
            'hojaRuta:id,codigo_ruta,estado,total_encuestas',
            'solicitud.barrio',
            'solicitud.comunaCorregimiento',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Seguimiento de visita actualizado correctamente.',
            'hoja_ruta_estado' => $detalle->hojaRuta?->estado,
            'data' => $detalle,
        ]);
    }
}
