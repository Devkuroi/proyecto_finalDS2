@extends('layouts.app')

@section('title', 'Panel del Encuestador - Mis Rutas')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6"
     x-data="encuestadorApp()"
     x-init="initEncuestador()"
     @keydown.escape.window="if (modalObservacion) modalObservacion = false">

    <!-- Tarjeta de Identidad del Encuestador (Compatible con Entrega1ViewsTest) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 rounded-lg bg-cali-darkblue text-cali-gold flex items-center justify-center text-2xl shadow-sm border border-slate-700 shrink-0">
                <i class="fa-solid fa-clipboard-user"></i>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-black text-slate-900">{{ $usuario->nombre }}</h1>
                    <span class="px-2.5 py-1 rounded-md text-xs font-black uppercase tracking-wider bg-slate-900 text-amber-400 border border-amber-400/30">
                        {{ $rolNombre }}
                    </span>
                </div>
                <div class="text-xs text-slate-700 font-medium mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span><i class="fa-solid fa-envelope mr-1 text-slate-600"></i>{{ $usuario->email }}</span>
                    <span><i class="fa-solid fa-id-card mr-1 text-slate-600"></i>CC: {{ $usuario->identificacion }}</span>
                    <span><i class="fa-solid fa-building mr-1 text-slate-600"></i>{{ $usuario->puntoAtencion ? $usuario->puntoAtencion->nombre : 'Oficina Central' }}</span>
                </div>
            </div>
        </div>

        <button type="button" @click="cargarMisRutas()" :disabled="cargando"
            class="min-h-11 px-4 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold transition disabled:opacity-50 inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
            <i class="fa-solid fa-rotate" :class="cargando ? 'fa-spin' : ''"></i>
            <span>Actualizar Mis Rutas</span>
        </button>
    </div>

    <!-- Estado Error -->
    <div x-show="errorCarga" x-cloak class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="alert">
        <div class="flex items-center space-x-2 text-xs font-semibold">
            <i class="fa-solid fa-circle-exclamation text-rose-700 text-base"></i>
            <span x-text="errorCarga"></span>
        </div>
        <button type="button" @click="cargarMisRutas()"
            class="min-h-11 px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
            Reintentar
        </button>
    </div>

    <!-- Aviso de Rutas Pendientes de Recoger en Ventanilla -->
    <div x-show="!cargando && pendientesEnVentanilla.length > 0" x-cloak
         class="mb-6 bg-amber-50 border border-amber-300 rounded-xl p-4 text-amber-950" role="status">
        <div class="flex items-start space-x-3">
            <i class="fa-solid fa-bell text-amber-700 text-lg mt-0.5 shrink-0"></i>
            <div class="flex-1">
                <h2 class="text-sm font-bold text-amber-950">
                    Tiene <span x-text="pendientesEnVentanilla.length"></span> hoja(s) de ruta listas en ventanilla para recoger
                </h2>
                <p class="text-xs text-amber-900 mt-0.5">
                    Acérquese en la mañana siguiente al punto de atención indicado para reclamar su carpeta física y activar la ruta en campo:
                </p>
                <div class="mt-2.5 grid grid-cols-1 md:grid-cols-2 gap-2">
                    <template x-for="pend in pendientesEnVentanilla" :key="pend.id">
                        <div class="p-3 rounded-lg bg-white border border-amber-200 text-xs space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-mono font-bold text-cali-blue" x-text="pend.codigo_ruta"></span>
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-900" x-text="pend.estado"></span>
                            </div>
                            <div class="font-semibold text-slate-900">
                                <i class="fa-solid fa-building mr-1 text-slate-600"></i>
                                <span x-text="pend.punto_atencion?.nombre || 'Sede asignada'"></span>
                            </div>
                            <div class="text-slate-700" x-text="pend.punto_atencion?.direccion || ''"></div>
                            <div class="text-slate-700">
                                Entrega programada: <strong class="font-mono" x-text="formatearFecha(pend.fecha_entrega_programada)"></strong>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- Estado Cargando -->
    <div x-show="cargando" class="bg-white rounded-xl border border-slate-200 p-10 text-center text-xs text-slate-700 font-semibold mb-6">
        <i class="fa-solid fa-spinner fa-spin text-cali-blue text-2xl mb-2 block"></i>
        Cargando sus hojas de ruta asignadas...
    </div>

    <!-- Estado Vacío (Sin rutas entregadas aún) -->
    <div x-show="!cargando && !errorCarga && rutasEntregadas.length === 0" x-cloak
         class="bg-white rounded-xl border border-slate-200 p-8 text-center mb-6">
        <i class="fa-solid fa-route text-4xl text-slate-600 mb-3 block"></i>
        <h2 class="text-base font-bold text-slate-900">No tiene hojas de ruta entregadas en campo actualmente</h2>
        <p class="text-xs text-slate-600 mt-1 max-w-lg mx-auto">
            Cuando el funcionario de ventanilla registre la entrega física de su hoja de ruta, aparecerán aquí las 20 encuestas georreferenciadas y sus datos de contacto.
        </p>
    </div>

    <!-- Contenido Operativo de Hoja de Ruta Seleccionada -->
    <div x-show="!cargando && rutasEntregadas.length > 0" x-cloak class="space-y-6">

        <!-- Selector de Ruta y Resumen de Control -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 mb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Panel Operativo de Ruta Asignada</h2>
                    <p class="text-xs text-slate-600">Gestione confirmaciones telefónicas, visitas domiciliarias y ubicación de los 20 predios.</p>
                </div>

                <div class="w-full lg:w-80">
                    <label for="selectorRutaActiva" class="block text-xs font-bold text-slate-800 mb-1">Hoja de Ruta Activa</label>
                    <select id="selectorRutaActiva" x-model="rutaActivaId" @change="seleccionarRuta()"
                        class="w-full min-h-11 text-xs font-semibold rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                        <template x-for="r in rutasEntregadas" :key="r.id">
                            <option :value="String(r.id)" x-text="r.codigo_ruta + ' (' + r.estado + ' - ' + r.zona + ')'"></option>
                        </template>
                    </select>
                </div>
            </div>

            <!-- Tarjetas Resumen de la Ruta -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-slate-600 font-semibold block">Código Ruta</span>
                    <span class="font-mono font-bold text-sm text-cali-blue" x-text="rutaActual?.codigo_ruta"></span>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-slate-600 font-semibold block">Sede de Entrega</span>
                    <span class="font-bold text-slate-900" x-text="rutaActual?.punto_atencion?.nombre || 'N/D'"></span>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-slate-600 font-semibold block">Entrega Real</span>
                    <span class="font-mono font-bold text-slate-900" x-text="formatearFecha(rutaActual?.fecha_entrega_real)"></span>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-slate-600 font-semibold block">Fecha Límite Mín.</span>
                    <span class="font-mono font-bold text-rose-700" x-text="formatearFecha(rutaActual?.fecha_limite_minima)"></span>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-slate-600 font-semibold block">Llamadas Confirmadas</span>
                    <span class="font-mono font-black text-base text-cali-blue" x-text="totalLlamadasConfirmadas + ' / ' + detallesActuales.length"></span>
                </div>
                <div class="p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-slate-600 font-semibold block">Encuestas Visitadas</span>
                    <span class="font-mono font-black text-base text-emerald-700" x-text="totalVisitadas + ' / ' + detallesActuales.length"></span>
                </div>
            </div>
        </div>

        <!-- Feedback de actualización de detalle -->
        <div x-show="mensajeAccion" x-cloak class="p-3 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-semibold flex items-center justify-between" role="status">
            <span><i class="fa-solid fa-circle-check mr-1.5 text-emerald-700"></i><span x-text="mensajeAccion"></span></span>
            <button type="button" @click="mensajeAccion = null" class="min-h-11 min-w-11 px-2 text-emerald-800" aria-label="Cerrar notificación">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div x-show="errorAccion" x-cloak class="p-3 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold flex items-center justify-between" role="alert">
            <span><i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-700"></i><span x-text="errorAccion"></span></span>
            <button type="button" @click="errorAccion = null" class="min-h-11 min-w-11 px-2 text-rose-800" aria-label="Cerrar error">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <!-- Mapa Interactivo de la Hoja de Ruta (20 Pines Numerados + 8 Sedes Estáticas) -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-3 border-b border-slate-100 gap-2">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-map-location-dot text-cali-blue text-base"></i>
                    <span class="text-sm font-semibold text-slate-900">Mapa de Ruta en Campo (Pines 1 al 20 y 8 Sedes de Cali)</span>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700">
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-amber-500 mr-1.5 border border-white"></span>Sede Principal</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-cali-blue mr-1.5 border border-white"></span>CALIs Zonales</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-rose-600 mr-1.5 border border-white"></span>Pendiente</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-sky-600 mr-1.5 border border-white"></span>Confirmada</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-emerald-600 mr-1.5 border border-white"></span>Visitada</span>
                </div>
            </div>

            <div id="mapaEncuestador" class="w-full h-[460px] rounded-lg border border-slate-300 shadow-inner z-10" style="height: 460px; min-height: 400px;" aria-label="Mapa de encuestas asignadas al encuestador"></div>
        </div>

        <!-- Tabla Operativa de las 20 Encuestas -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Listado Operativo de 20 Encuestas</h3>
                    <p class="text-xs text-slate-600">Confirme la llamada previa antes de la visita y actualice el estado al finalizar cada encuesta.</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-cali-blue border border-blue-200"
                      x-text="detallesActuales.length + ' encuestas en ruta'"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700" aria-label="Encuestas de la hoja de ruta">
                    <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                        <tr>
                            <th class="py-3 px-2.5 text-center">Orden #</th>
                            <th class="py-3 px-2.5">Radicado</th>
                            <th class="py-3 px-2.5">Solicitante</th>
                            <th class="py-3 px-2.5">Celular y Llamada</th>
                            <th class="py-3 px-2.5">Dirección y Barrio / Comuna</th>
                            <th class="py-3 px-2.5 text-center">Días Restantes</th>
                            <th class="py-3 px-2.5">Estado de Visita</th>
                            <th class="py-3 px-2.5 text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="det in detallesActuales" :key="det.id">
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-2.5 text-center">
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-cali-blue text-white font-mono font-bold text-xs"
                                          x-text="det.orden_visita"></span>
                                </td>
                                <td class="py-3 px-2.5 font-mono font-bold text-cali-blue" x-text="det.solicitud?.radicado_codigo"></td>
                                <td class="py-3 px-2.5 font-semibold text-slate-900" x-text="det.solicitud?.nombre_completo"></td>
                                <td class="py-3 px-2.5">
                                    <div class="flex flex-col space-y-1.5">
                                        <a :href="'tel:' + (det.solicitud?.celular || '')"
                                           class="inline-flex items-center space-x-1 font-mono font-bold text-cali-blue hover:underline focus:outline-none focus:ring-2 focus:ring-cali-blue rounded">
                                            <i class="fa-solid fa-phone text-[11px]"></i>
                                            <span x-text="det.solicitud?.celular"></span>
                                        </a>
                                        <button type="button"
                                                @click="toggleConfirmarLlamada(det)"
                                                :disabled="actualizandoDetalleId === det.id"
                                                class="min-h-11 px-3 py-1.5 rounded-lg text-[11px] font-bold border transition inline-flex items-center justify-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-amber-400"
                                                :class="det.llamada_confirmada ? 'bg-emerald-100 text-emerald-900 border-emerald-300 hover:bg-emerald-200' : 'bg-white text-slate-800 border-slate-300 hover:bg-slate-100'">
                                            <i class="fa-solid" :class="det.llamada_confirmada ? 'fa-phone-volume text-emerald-700' : 'fa-phone-slash text-slate-600'"></i>
                                            <span x-text="det.llamada_confirmada ? 'Llamada Confirmada' : 'Confirmar llamada'"></span>
                                        </button>
                                    </div>
                                </td>
                                <td class="py-3 px-2.5">
                                    <div class="font-semibold text-slate-900" x-text="det.solicitud?.direccion"></div>
                                    <div class="text-[11px] text-slate-600">
                                        <span x-text="det.solicitud?.barrio?.nombre || 'N/D'"></span> -
                                        <span x-text="det.solicitud?.comuna_corregimiento?.nombre || 'N/D'"></span>
                                    </div>
                                </td>
                                <td class="py-3 px-2.5 text-center">
                                    <span class="px-2 py-1 rounded-md text-[11px] font-bold border"
                                          :class="(det.solicitud?.dias_restantes ?? 15) <= 3 ? 'bg-rose-100 text-rose-900 border-rose-300' : 'bg-emerald-100 text-emerald-900 border-emerald-300'"
                                          x-text="(det.solicitud?.dias_restantes ?? 0) + ' días'"></span>
                                </td>
                                <td class="py-3 px-2.5">
                                    <select :value="det.estado_visita"
                                            @change="cambiarEstadoVisita(det, $event.target.value)"
                                            :disabled="actualizandoDetalleId === det.id"
                                            :aria-label="'Estado de visita encuesta ' + det.orden_visita"
                                            class="min-h-11 text-xs font-bold rounded-lg border border-slate-300 px-2.5 py-1.5 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                                        <option value="PENDIENTE">PENDIENTE</option>
                                        <option value="CONFIRMADA">CONFIRMADA</option>
                                        <option value="VISITADA">VISITADA</option>
                                        <option value="REPROGRAMADA">REPROGRAMADA</option>
                                        <option value="NO_LOCALIZADA">NO_LOCALIZADA</option>
                                    </select>
                                </td>
                                <td class="py-3 px-2.5 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button"
                                                @click="enfocarEncuesta(det)"
                                                title="Ver ubicación en mapa"
                                                aria-label="Ver ubicación en mapa"
                                                class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-cali-blue">
                                            <i class="fa-solid fa-location-dot"></i>
                                        </button>
                                        <button type="button"
                                                @click="abrirModalObservacion(det)"
                                                title="Registrar observación de visita"
                                                aria-label="Registrar observación de visita"
                                                class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-cali-blue border border-blue-200 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-cali-blue">
                                            <i class="fa-solid fa-comment-dots"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal de Observaciones de Visita (Accesible con Escape) -->
    <div x-show="modalObservacion" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="tituloModalObs">
        <div class="bg-white rounded-xl max-w-md w-full p-6 shadow-md border border-slate-200" @click.outside="modalObservacion = false">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                <h2 id="tituloModalObs" class="text-base font-bold text-slate-900">
                    Observación de Visita #<span x-text="detalleEnEdicion?.orden_visita"></span>
                </h2>
                <button type="button" @click="modalObservacion = false"
                    class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold"
                    aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="mb-4">
                <label for="campoObsVisita" class="block text-xs font-bold text-slate-800 mb-1">
                    Notas de llamada o visita en campo
                </label>
                <textarea id="campoObsVisita" x-model="textoObservacion" rows="3"
                    class="w-full text-xs rounded-lg border border-slate-300 px-3 py-2 text-slate-900 placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-cali-blue"
                    placeholder="Ej. Ciudadano confirmó disponibilidad en jornada de la tarde..."></textarea>
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" @click="modalObservacion = false"
                    class="min-h-11 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold">
                    Cancelar
                </button>
                <button type="button" @click="guardarObservacion()" :disabled="actualizandoDetalleId !== null"
                    class="min-h-11 px-5 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                    Guardar Nota
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function encuestadorApp() {
    return {
        cargando: false,
        errorCarga: null,
        rutasEntregadas: [],
        pendientesEnVentanilla: [],
        rutaActivaId: '',
        puntosAtencion: @json($puntosAtencion),

        mapa: null,
        markersLayer: null,
        markersPorDetalleId: {},

        actualizandoDetalleId: null,
        mensajeAccion: null,
        errorAccion: null,

        modalObservacion: false,
        detalleEnEdicion: null,
        textoObservacion: '',

        get rutaActual() {
            return this.rutasEntregadas.find(r => String(r.id) === String(this.rutaActivaId)) || null;
        },

        get detallesActuales() {
            return this.rutaActual && Array.isArray(this.rutaActual.detalles)
                ? this.rutaActual.detalles
                : [];
        },

        get totalLlamadasConfirmadas() {
            return this.detallesActuales.filter(d => Boolean(d.llamada_confirmada)).length;
        },

        get totalVisitadas() {
            return this.detallesActuales.filter(d => d.estado_visita === 'VISITADA').length;
        },

        initEncuestador() {
            this.cargarMisRutas();
        },

        async cargarMisRutas() {
            this.cargando = true;
            this.errorCarga = null;
            try {
                const res = await fetch('/api/encuestador/mis-rutas', {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();

                if (!res.ok || !payload.success) {
                    this.errorCarga = payload.message || 'No se pudieron consultar sus hojas de ruta.';
                    return;
                }

                this.rutasEntregadas = payload.data || [];
                this.pendientesEnVentanilla = payload.pendientes_en_ventanilla || [];

                if (this.rutasEntregadas.length > 0) {
                    const sigueExistiendo = this.rutasEntregadas.some(r => String(r.id) === String(this.rutaActivaId));
                    if (!sigueExistiendo) {
                        this.rutaActivaId = String(this.rutasEntregadas[0].id);
                    }
                    this.$nextTick(() => {
                        this.asegurarMapaInicializado();
                        this.dibujarPinesRuta();
                    });
                }
            } catch (err) {
                console.error('Error cargando rutas del encuestador:', err);
                this.errorCarga = 'Error de conexión al consultar sus hojas de ruta.';
            } finally {
                this.cargando = false;
            }
        },

        asegurarMapaInicializado() {
            const container = document.getElementById('mapaEncuestador');
            if (!container) return;

            if (!this.mapa) {
                this.mapa = L.map('mapaEncuestador', {
                    maxBounds: window.CaliGIS.getBoundsCali(),
                    maxBoundsViscosity: 1.0,
                    minZoom: 11
                }).setView(window.CaliGIS.CALI_CENTER, 12);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors | Alcaldía de Cali',
                    maxZoom: 19
                }).addTo(this.mapa);

                window.CaliGIS.dibujarSedesEstaticas(this.mapa, this.puntosAtencion);
                this.markersLayer = L.layerGroup().addTo(this.mapa);
            }

            window.CaliGIS.redimensionar(this.mapa, 250);
        },

        seleccionarRuta() {
            this.$nextTick(() => {
                this.asegurarMapaInicializado();
                this.dibujarPinesRuta();
            });
        },

        colorPorEstado(estado) {
            const colores = {
                'VISITADA': '#00875A',
                'CONFIRMADA': '#005599',
                'REPROGRAMADA': '#B45309',
                'NO_LOCALIZADA': '#B45309',
                'PENDIENTE': '#DE350B',
            };
            return colores[estado] || '#DE350B';
        },

        dibujarPinesRuta() {
            if (!this.markersLayer || !this.mapa) return;
            this.markersLayer.clearLayers();
            this.markersPorDetalleId = {};

            const bounds = [];

            this.detallesActuales.forEach((det) => {
                const sol = det.solicitud;
                if (!sol || !sol.latitud || !sol.longitud) return;

                const lat = parseFloat(sol.latitud);
                const lng = parseFloat(sol.longitud);
                if (Number.isNaN(lat) || Number.isNaN(lng)) return;

                bounds.push([lat, lng]);
                const color = this.colorPorEstado(det.estado_visita);

                const pinIcon = L.divIcon({
                    className: 'pin-orden-encuestador',
                    html: `<div style="background-color: ${color}; width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.35); color: #ffffff; font-size: 11px; font-weight: 800;">${det.orden_visita}</div>`,
                    iconSize: [26, 26],
                    iconAnchor: [13, 13]
                });

                const marker = L.marker([lat, lng], { icon: pinIcon }).addTo(this.markersLayer);
                marker.bindPopup(`
                    <div class="text-xs p-1 min-w-[200px]">
                        <div class="flex items-center justify-between mb-1">
                            <span class="font-bold text-cali-blue">Visita #${det.orden_visita}</span>
                            <span class="font-mono text-[11px] font-bold text-slate-700">${window.CaliGIS.escaparHtml(sol.radicado_codigo)}</span>
                        </div>
                        <div class="font-bold text-slate-900">${window.CaliGIS.escaparHtml(sol.nombre_completo)}</div>
                        <div class="text-slate-700 mt-0.5">${window.CaliGIS.escaparHtml(sol.direccion)}</div>
                        <div class="text-slate-600 text-[11px]">${window.CaliGIS.escaparHtml(sol.barrio?.nombre || '')}</div>
                        <div class="mt-1.5 pt-1 border-t border-slate-200 flex justify-between items-center">
                            <span class="font-mono text-cali-blue font-semibold">${window.CaliGIS.escaparHtml(sol.celular)}</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-900">${window.CaliGIS.escaparHtml(det.estado_visita)}</span>
                        </div>
                    </div>
                `);
                this.markersPorDetalleId[det.id] = marker;
            });

            if (bounds.length > 0) {
                this.mapa.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
            }
        },

        enfocarEncuesta(det) {
            const sol = det.solicitud;
            if (!sol || !sol.latitud || !sol.longitud || !this.mapa) return;
            this.mapa.setView([sol.latitud, sol.longitud], 16);
            const marker = this.markersPorDetalleId[det.id];
            if (marker) {
                marker.openPopup();
            }
            window.scrollTo({ top: 260, behavior: 'smooth' });
        },

        async toggleConfirmarLlamada(det) {
            await this.actualizarDetalle(det, {
                llamada_confirmada: !det.llamada_confirmada
            });
        },

        async cambiarEstadoVisita(det, nuevoEstado) {
            await this.actualizarDetalle(det, {
                estado_visita: nuevoEstado
            });
        },

        abrirModalObservacion(det) {
            this.detalleEnEdicion = det;
            this.textoObservacion = det.observaciones_visita || '';
            this.modalObservacion = true;
        },

        async guardarObservacion() {
            if (!this.detalleEnEdicion) return;
            await this.actualizarDetalle(this.detalleEnEdicion, {
                observaciones_visita: this.textoObservacion
            });
            this.modalObservacion = false;
        },

        async actualizarDetalle(det, bodyData) {
            this.actualizandoDetalleId = det.id;
            this.errorAccion = null;
            this.mensajeAccion = null;
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const res = await fetch(`/api/encuestador/detalle/${det.id}/confirmar-llamada`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(bodyData)
                });
                const payload = await res.json();

                if (!res.ok || !payload.success) {
                    this.errorAccion = payload.message || 'No se pudo actualizar el seguimiento de la encuesta.';
                    return;
                }

                const actualizado = payload.data;
                Object.assign(det, actualizado);
                if (this.rutaActual && payload.hoja_ruta_estado) {
                    this.rutaActual.estado = payload.hoja_ruta_estado;
                }

                this.mensajeAccion = payload.message || 'Encuesta actualizada.';
                this.dibujarPinesRuta();
            } catch (err) {
                console.error('Error actualizando detalle:', err);
                this.errorAccion = 'Error de conexión al actualizar la encuesta.';
            } finally {
                this.actualizandoDetalleId = null;
            }
        },

        formatearFecha(val) {
            if (!val) return 'N/D';
            return String(val).substring(0, 10);
        }
    };
}
</script>
@endpush
