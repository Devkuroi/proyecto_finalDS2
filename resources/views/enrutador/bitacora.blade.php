@extends('layouts.app')

@section('title', 'Bitácora Diaria del Enrutador')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6"
     x-data="bitacoraApp()"
     x-init="initBitacora()"
     @keydown.escape.window="if (modalDetalleRuta) cerrarModalDetalle()">

    <!-- Encabezado de la Bitácora Diaria -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 mb-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 rounded-lg bg-cali-darkblue text-cali-gold flex items-center justify-center text-xl shadow-sm shrink-0">
                <i class="fa-solid fa-route"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-900">Bitácora Diaria del Enrutador</h1>
                <p class="text-xs text-slate-600 font-medium mt-0.5">
                    Coordinador Logístico: <strong class="text-slate-800">{{ $usuario->nombre }}</strong> |
                    Consolidación territorial y conformación de hojas de ruta (hasta 20 encuestas)
                </p>
            </div>
        </div>

        <!-- Selector de Fecha y Botón de Recarga (Pestaña Bitácora) -->
        <div x-show="tabActiva === 'bitacora'" class="flex items-center space-x-2 bg-slate-50 p-2 rounded-lg border border-slate-200">
            <div class="flex items-center space-x-1.5 text-xs text-slate-700">
                <i class="fa-solid fa-calendar-day text-cali-blue"></i>
                <label for="filtroFecha" class="font-bold">Fecha:</label>
            </div>
            <input id="filtroFecha" type="date" x-model="filtros.fecha" @change="consultarBitacora()"
                class="min-h-11 text-xs font-semibold rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
            <button type="button" @click="consultarBitacora()" :disabled="cargando"
                class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white transition disabled:opacity-50 inline-flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-amber-400"
                title="Actualizar Datos de Bitácora"
                aria-label="Actualizar Datos de Bitácora">
                <i class="fa-solid fa-rotate" :class="cargando ? 'fa-spin' : ''"></i>
            </button>
        </div>

        <!-- Botón de Recarga (Pestaña Hojas de Ruta) -->
        <div x-show="tabActiva === 'rutas'" x-cloak class="flex items-center space-x-2">
            <button type="button" @click="cargarDatosRutas()" :disabled="cargandoDisponibles || cargandoHojasRuta"
                class="min-h-11 px-4 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold transition disabled:opacity-50 inline-flex items-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
                <i class="fa-solid fa-rotate" :class="(cargandoDisponibles || cargandoHojasRuta) ? 'fa-spin' : ''"></i>
                <span>Actualizar Bandeja</span>
            </button>
        </div>
    </div>

    <!-- Navegación por Pestañas (ARIA tablist/tab, mínimo 44px) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-1.5 mb-6 flex flex-col sm:flex-row gap-1.5" role="tablist" aria-label="Secciones del Enrutador">
        <button type="button"
                role="tab"
                id="tab-bitacora"
                aria-controls="panel-bitacora"
                :aria-selected="tabActiva === 'bitacora' ? 'true' : 'false'"
                @click="cambiarTab('bitacora')"
                class="min-h-11 flex-1 px-4 py-2.5 rounded-lg text-xs font-bold transition inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400"
                :class="tabActiva === 'bitacora' ? 'bg-cali-blue text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100'">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>Bitácora Diaria y Mapa</span>
        </button>

        <button type="button"
                role="tab"
                id="tab-rutas"
                aria-controls="panel-rutas"
                :aria-selected="tabActiva === 'rutas' ? 'true' : 'false'"
                @click="cambiarTab('rutas')"
                class="min-h-11 flex-1 px-4 py-2.5 rounded-lg text-xs font-bold transition inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400"
                :class="tabActiva === 'rutas' ? 'bg-cali-blue text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100'">
            <i class="fa-solid fa-clipboard-check"></i>
            <span>Hojas de Ruta</span>
            <span class="px-2 py-0.5 rounded-md text-[11px] font-mono"
                  :class="tabActiva === 'rutas' ? 'bg-white/20 text-white' : 'bg-blue-100 text-cali-blue'"
                  x-text="hojasRuta.length">0</span>
        </button>
    </div>

    <!-- ===================================================================== -->
    <!-- PESTAÑA 1: BITÁCORA DIARIA Y MAPA CONSOLIDADO                         -->
    <!-- ===================================================================== -->
    <section id="panel-bitacora" role="tabpanel" aria-labelledby="tab-bitacora" x-show="tabActiva === 'bitacora'">

        <!-- Tarjetas de Métricas Consolidadas del Día (KPIs) -->
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Total Día</span>
                    <i class="fa-solid fa-clipboard-list text-cali-blue"></i>
                </div>
                <div class="text-2xl font-black text-slate-900" x-text="metricas.total">0</div>
                <div class="text-xs text-slate-600 font-medium mt-1">Consolidado general</div>
            </div>

            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Zona Urbana</span>
                    <i class="fa-solid fa-city text-emerald-700"></i>
                </div>
                <div class="text-2xl font-black text-emerald-700" x-text="metricas.urbanas">0</div>
                <div class="text-xs text-slate-600 font-medium mt-1">Sector urbano</div>
            </div>

            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Zona Rural</span>
                    <i class="fa-solid fa-mountain-sun text-amber-700"></i>
                </div>
                <div class="text-2xl font-black text-amber-700" x-text="metricas.rurales">0</div>
                <div class="text-xs text-slate-600 font-medium mt-1">Sector rural</div>
            </div>

            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">En Tiempo</span>
                    <i class="fa-solid fa-clock text-sky-700"></i>
                </div>
                <div class="text-2xl font-black text-sky-700" x-text="metricas.vigentes">0</div>
                <div class="text-xs text-slate-600 font-medium mt-1">Dentro del plazo</div>
            </div>

            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-200 col-span-2 sm:col-span-1">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Vencidas</span>
                    <i class="fa-solid fa-triangle-exclamation text-rose-700"></i>
                </div>
                <div class="text-2xl font-black text-rose-700" x-text="metricas.vencidas">0</div>
                <div class="text-xs text-slate-600 font-medium mt-1">Fuera de plazo</div>
            </div>
        </div>

        <!-- Filtros de Búsqueda y Consolidación por Sede -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="filtroSede" class="block text-xs font-bold text-slate-800 uppercase mb-1">Punto de Atención</label>
                    <select id="filtroSede" x-model="filtros.punto_atencion_id" @change="consultarBitacora()"
                        class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cali-blue text-slate-900">
                        <option value="">-- Todos los puntos de atención --</option>
                        @foreach($puntosAtencion as $pto)
                            <option value="{{ $pto->id }}">
                                {{ $pto->nombre }} {{ $pto->es_principal ? '(Principal)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="filtroZona" class="block text-xs font-bold text-slate-800 uppercase mb-1">Zona</label>
                    <select id="filtroZona" x-model="filtros.zona" @change="consultarBitacora()"
                        class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 focus:outline-none focus:ring-2 focus:ring-cali-blue text-slate-900">
                        <option value="">-- Todas las zonas --</option>
                        <option value="URBANA">Zona urbana</option>
                        <option value="RURAL">Zona rural</option>
                    </select>
                </div>

                <div>
                    <label for="filtroTexto" class="block text-xs font-bold text-slate-800 uppercase mb-1">Búsqueda Rápida</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-600">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </div>
                        <input id="filtroTexto" type="text" x-model="busquedaTexto"
                            class="w-full min-h-11 pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-300 bg-white placeholder-slate-600 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue"
                            placeholder="Radicado, nombre, dirección...">
                    </div>
                </div>
            </div>
        </div>

        <!-- Estado de Error en Bitácora -->
        <div x-show="errorBitacora" x-cloak class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="alert">
            <div class="flex items-center space-x-2 text-xs font-semibold">
                <i class="fa-solid fa-circle-exclamation text-rose-700 text-base"></i>
                <span x-text="errorBitacora"></span>
            </div>
            <button type="button" @click="consultarBitacora()"
                class="min-h-11 px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold transition focus:outline-none focus:ring-2 focus:ring-amber-400">
                Reintentar
            </button>
        </div>

        <!-- Sección de Mapa Consolidado y Tabla en Tiempo Real -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-6">
            <div class="lg:col-span-12 bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-3 border-b border-slate-100 gap-2">
                    <div class="flex items-center space-x-2">
                        <i class="fa-solid fa-map text-cali-blue text-base"></i>
                        <span class="text-sm font-semibold text-slate-900">Mapa consolidado de Cali (8 Sedes Oficiales y Solicitudes)</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700">
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-amber-500 mr-1.5 border border-white"></span>Sede Principal (Comuna 17)</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-cali-blue mr-1.5 border border-white"></span>CALIs Zonales (7 sedes)</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-emerald-600 mr-1.5 border border-white"></span>Solicitud Urbana</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-amber-700 mr-1.5 border border-white"></span>Solicitud Rural</span>
                    </div>
                </div>

                <div id="mapaBitacora" class="w-full h-[460px] rounded-lg border border-slate-300 shadow-inner z-10" style="height: 460px; min-height: 400px;" aria-label="Mapa consolidado de solicitudes"></div>
            </div>

            <!-- Tabla Detallada de la Bitácora Diaria -->
            <div class="lg:col-span-12 bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-4 border-b border-slate-100 gap-2">
                    <div>
                        <span class="text-xs text-slate-700 font-semibold">
                            Mostrando <strong x-text="solicitudesFiltradas.length"></strong> registros del día
                        </span>
                    </div>
                </div>

                <!-- Estado Cargando -->
                <div x-show="cargando" class="py-10 text-center text-xs text-slate-700 font-semibold">
                    <i class="fa-solid fa-spinner fa-spin text-cali-blue text-xl mb-2 block"></i>
                    Consultando bitácora diaria...
                </div>

                <div x-show="!cargando" class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700" aria-label="Tabla de bitácora diaria de solicitudes">
                        <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase tracking-wider text-[11px]">
                            <tr>
                                <th class="py-3 px-3">Radicado</th>
                                <th class="py-3 px-3">Hora</th>
                                <th class="py-3 px-3">Solicitante</th>
                                <th class="py-3 px-3">Teléfono</th>
                                <th class="py-3 px-3">Comuna / Corregimiento</th>
                                <th class="py-3 px-3">Barrio / Vereda</th>
                                <th class="py-3 px-3">Dirección</th>
                                <th class="py-3 px-3">Punto de atención</th>
                                <th class="py-3 px-3 text-center">Días Restantes</th>
                                <th class="py-3 px-3 text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="item in solicitudesFiltradas" :key="item.id">
                                <tr class="hover:bg-slate-50 transition cursor-pointer focus:outline-none focus:bg-blue-50 focus:ring-2 focus:ring-inset focus:ring-cali-blue"
                                    tabindex="0"
                                    role="button"
                                    @click="enfocarEnMapa(item)"
                                    @keydown.enter="enfocarEnMapa(item)"
                                    @keydown.space.prevent="enfocarEnMapa(item)"
                                    :aria-label="'Ver ubicación de ' + item.radicado_codigo + ' en el mapa'">
                                    <td class="py-3 px-3 font-mono font-bold text-cali-blue">
                                        <span class="bg-blue-50 px-2 py-0.5 rounded border border-blue-200" x-text="item.radicado_codigo"></span>
                                    </td>
                                    <td class="py-3 px-3 font-mono text-slate-700" x-text="item.hora_radicacion"></td>
                                    <td class="py-3 px-3 font-semibold text-slate-900" x-text="item.solicitante"></td>
                                    <td class="py-3 px-3 font-mono text-slate-700" x-text="item.celular"></td>
                                    <td class="py-3 px-3">
                                        <span class="font-medium text-slate-900" x-text="item.comuna_nombre"></span>
                                        <span class="block text-[11px]" :class="item.zona === 'RURAL' ? 'text-amber-800 font-bold' : 'text-slate-600'" x-text="item.zona"></span>
                                    </td>
                                    <td class="py-3 px-3 font-medium text-slate-800" x-text="item.barrio_nombre"></td>
                                    <td class="py-3 px-3 text-slate-700 truncate max-w-45" :title="item.direccion" x-text="item.direccion"></td>
                                    <td class="py-3 px-3">
                                        <span class="text-[11px] font-semibold text-slate-900" x-text="item.punto_atencion_nombre"></span>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2 py-1 rounded-md text-[11px] font-bold"
                                              :class="item.dias_restantes > 5 ? 'bg-emerald-100 text-emerald-900 border border-emerald-300' : 'bg-rose-100 text-rose-900 border border-rose-300'"
                                              x-text="item.dias_restantes + ' días'"></span>
                                    </td>
                                    <td class="py-3 px-3 text-center">
                                        <span class="px-2.5 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900 border border-blue-200"
                                              x-text="item.estado"></span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="solicitudesFiltradas.length === 0">
                                <td colspan="10" class="text-center py-8 text-slate-600">
                                    <i class="fa-solid fa-inbox text-3xl mb-2 text-slate-600 block"></i>
                                    No se encontraron solicitudes que coincidan con la fecha o filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- PESTAÑA 2: CONSTRUCTOR DE HOJAS DE RUTA (20 ENCUESTAS)                -->
    <!-- ===================================================================== -->
    <section id="panel-rutas" role="tabpanel" aria-labelledby="tab-rutas" x-show="tabActiva === 'rutas'" x-cloak>

        <!-- Barra Prominente de Progreso de Selección (X / 20) -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 mb-6">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                        <div class="flex items-center space-x-2">
                            <span class="text-sm font-bold text-slate-900">
                                Seleccionadas: <span class="font-mono text-base text-cali-blue" x-text="seleccionadas.length">0</span> / 20 máx.
                            </span>
                            <span class="px-2.5 py-0.5 rounded-md text-xs font-bold border"
                                  :class="seleccionadas.length >= 1 ? 'bg-emerald-100 text-emerald-900 border-emerald-300' : 'bg-amber-100 text-amber-900 border-amber-300'"
                                  x-text="seleccionadas.length >= 1 ? ('Lista con ' + seleccionadas.length + (seleccionadas.length === 1 ? ' encuesta' : ' encuestas')) : 'Seleccione al menos 1 encuesta'"></span>
                        </div>
                        <span class="text-xs font-semibold text-slate-700" x-text="Math.round((seleccionadas.length / 20) * 100) + '% de capacidad'"></span>
                    </div>
                    <div class="w-full h-3 bg-slate-200 rounded-md overflow-hidden" role="progressbar" :aria-valuenow="seleccionadas.length" aria-valuemin="0" aria-valuemax="20">
                        <div class="h-full transition-all duration-200"
                             :class="seleccionadas.length >= 1 ? 'bg-cali-green' : 'bg-cali-blue'"
                             :style="'width: ' + Math.min(100, (seleccionadas.length / 20) * 100) + '%'"></div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            @click="autoSeleccionar20()"
                            :disabled="cargandoDisponibles || solicitudesDisponibles.length === 0"
                            class="min-h-11 px-4 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold transition disabled:bg-slate-300 disabled:text-slate-700 disabled:cursor-not-allowed inline-flex items-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span>Auto-seleccionar grupo cercano (10 km)</span>
                    </button>

                    <button type="button"
                            @click="limpiarSeleccion()"
                            :disabled="seleccionadas.length === 0"
                            class="min-h-11 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold transition disabled:opacity-50 inline-flex items-center space-x-2 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                        <i class="fa-solid fa-eraser"></i>
                        <span>Limpiar selección</span>
                    </button>
                </div>
            </div>

            <!-- Aviso informativo de auto-selección -->
            <div x-show="avisoSeleccion" x-cloak class="mt-3 p-3 rounded-lg bg-blue-50 border border-blue-200 text-xs text-cali-blue font-semibold flex items-center justify-between">
                <span x-text="avisoSeleccion"></span>
                <button type="button" @click="avisoSeleccion = null" class="min-h-11 min-w-11 px-2 text-cali-blue hover:text-cali-darkblue font-bold" aria-label="Cerrar aviso">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <!-- Grid Principal del Constructor: Tabla de Disponibles (8 cols) + Formulario Lateral (4 cols) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start mb-8">

            <!-- Columna Izquierda: Solicitudes Disponibles -->
            <div class="lg:col-span-8 bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-200">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Solicitudes Disponibles (Estado RADICADA)</h2>
                        <p class="text-xs text-slate-600">Priorizadas por fecha límite de 15 días. Seleccione entre 1 y 20 solicitudes.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-slate-100 text-slate-800 border border-slate-300"
                          x-text="solicitudesDisponibles.length + ' disponibles'"></span>
                </div>

                <!-- Filtros de Disponibles -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                    <div>
                        <label for="rutaFiltroSede" class="block text-xs font-bold text-slate-800 mb-1">Punto de Atención</label>
                        <select id="rutaFiltroSede" x-model="rutasFiltros.punto_atencion_id" @change="cargarSolicitudesDisponibles()"
                            class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                            <option value="">-- Todos los puntos de atención --</option>
                            @foreach($puntosAtencion as $pto)
                                <option value="{{ $pto->id }}">{{ $pto->nombre }} {{ $pto->es_principal ? '(Principal)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="rutaFiltroZona" class="block text-xs font-bold text-slate-800 mb-1">Zona</label>
                        <select id="rutaFiltroZona" x-model="rutasFiltros.zona" @change="cargarSolicitudesDisponibles()"
                            class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                            <option value="">-- Todas las zonas --</option>
                            <option value="URBANA">URBANA</option>
                            <option value="RURAL">RURAL</option>
                        </select>
                    </div>
                </div>

                <!-- Estado Error Disponibles -->
                <div x-show="errorDisponibles" x-cloak class="mb-4 p-4 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 flex items-center justify-between gap-3" role="alert">
                    <span class="text-xs font-semibold" x-text="errorDisponibles"></span>
                    <button type="button" @click="cargarSolicitudesDisponibles()"
                        class="min-h-11 px-3 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold">
                        Reintentar
                    </button>
                </div>

                <!-- Estado Cargando Disponibles -->
                <div x-show="cargandoDisponibles" class="py-10 text-center text-xs text-slate-700 font-semibold">
                    <i class="fa-solid fa-spinner fa-spin text-cali-blue text-xl mb-2 block"></i>
                    Cargando solicitudes disponibles...
                </div>

                <!-- Tabla de Solicitudes Disponibles -->
                <div x-show="!cargandoDisponibles && !errorDisponibles" class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-700" aria-label="Solicitudes disponibles para hoja de ruta">
                        <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                            <tr>
                                <th class="py-3 px-2.5 w-14 text-center">Elegir</th>
                                <th class="py-3 px-2.5">Radicado</th>
                                <th class="py-3 px-2.5">Solicitante / Teléfono</th>
                                <th class="py-3 px-2.5">Territorio y Dirección</th>
                                <th class="py-3 px-2.5 text-center">Plazo 15 días</th>
                                <th class="py-3 px-2.5 text-center">Llamada Confirmada</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="sol in solicitudesDisponibles" :key="sol.id">
                                <tr class="transition" :class="estaSeleccionada(sol.id) ? 'bg-blue-50/70' : 'hover:bg-slate-50'">
                                    <td class="py-2 px-2.5 text-center">
                                        <label class="min-h-11 min-w-11 inline-flex items-center justify-center cursor-pointer">
                                            <input type="checkbox"
                                                   :checked="estaSeleccionada(sol.id)"
                                                   :disabled="!estaSeleccionada(sol.id) && seleccionadas.length >= 20"
                                                   @change="toggleSeleccion(sol.id)"
                                                   :aria-label="'Seleccionar solicitud ' + sol.radicado_codigo"
                                                   class="w-5 h-5 rounded border-slate-400 text-cali-blue focus:ring-2 focus:ring-cali-blue cursor-pointer disabled:opacity-40">
                                        </label>
                                    </td>
                                    <td class="py-2.5 px-2.5">
                                        <span class="font-mono font-bold text-cali-blue block" x-text="sol.radicado_codigo"></span>
                                        <span class="text-[11px] text-slate-600" x-text="sol.punto_atencion_nombre"></span>
                                    </td>
                                    <td class="py-2.5 px-2.5">
                                        <div class="font-semibold text-slate-900" x-text="sol.solicitante"></div>
                                        <div class="font-mono text-[11px] text-slate-700" x-text="sol.celular"></div>
                                    </td>
                                    <td class="py-2.5 px-2.5">
                                        <div class="font-semibold text-slate-800">
                                            <span x-text="sol.comuna_nombre"></span> - <span x-text="sol.barrio_nombre"></span>
                                        </div>
                                        <div class="text-slate-600 truncate max-w-52" :title="sol.direccion" x-text="sol.direccion"></div>
                                    </td>
                                    <td class="py-2.5 px-2.5 text-center">
                                        <template x-if="sol.dias_restantes < 0">
                                            <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold bg-rose-100 text-rose-900 border border-rose-300">
                                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                                <span x-text="'Vencida (' + sol.dias_restantes + ' d)'"></span>
                                            </span>
                                        </template>
                                        <template x-if="sol.dias_restantes >= 0 && sol.dias_restantes <= 3">
                                            <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold bg-rose-100 text-rose-900 border border-rose-300">
                                                <i class="fa-solid fa-clock mr-1"></i>
                                                <span x-text="'Urgente: ' + sol.dias_restantes + ' d'"></span>
                                            </span>
                                        </template>
                                        <template x-if="sol.dias_restantes > 3">
                                            <span class="inline-flex items-center px-2 py-1 rounded-md text-[11px] font-bold border"
                                                  :class="sol.dias_restantes <= 6 ? 'bg-amber-100 text-amber-900 border-amber-300' : 'bg-emerald-100 text-emerald-900 border-emerald-300'"
                                                  x-text="sol.dias_restantes + ' días'"></span>
                                        </template>
                                    </td>
                                    <td class="py-2 px-2.5 text-center">
                                        <label class="min-h-11 inline-flex items-center justify-center space-x-1.5 px-2 cursor-pointer"
                                               :class="!estaSeleccionada(sol.id) ? 'opacity-40 cursor-not-allowed' : ''">
                                            <input type="checkbox"
                                                   :disabled="!estaSeleccionada(sol.id)"
                                                   :checked="tieneLlamadaConfirmada(sol.id)"
                                                   @change="toggleConfirmacionLlamada(sol.id)"
                                                   :aria-label="'Llamada confirmada para ' + sol.radicado_codigo"
                                                   class="w-4 h-4 rounded border-slate-400 text-emerald-700 focus:ring-2 focus:ring-emerald-600">
                                            <span class="text-[11px] font-semibold text-slate-700">Sí</span>
                                        </label>
                                    </td>
                                </tr>
                            </template>

                            <tr x-show="solicitudesDisponibles.length === 0">
                                <td colspan="6" class="text-center py-8 text-slate-600">
                                    <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-600 block"></i>
                                    No hay solicitudes disponibles en estado RADICADA con los filtros actuales.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Columna Derecha: Formulario de Control para Generar Hoja de Ruta -->
            <div class="lg:col-span-4 bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <h2 class="text-base font-bold text-slate-900 pb-3 mb-4 border-b border-slate-200 flex items-center space-x-2">
                    <i class="fa-solid fa-file-signature text-cali-blue"></i>
                    <span>Control de Hoja de Ruta</span>
                </h2>

                <!-- Mensajes de Resultado -->
                <div x-show="mensajeRutaExito" x-cloak class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-900 text-xs font-semibold" role="status">
                    <i class="fa-solid fa-circle-check mr-1.5 text-emerald-700"></i>
                    <span x-text="mensajeRutaExito"></span>
                </div>

                <div x-show="errorCrearRuta" x-cloak class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold" role="alert">
                    <i class="fa-solid fa-circle-exclamation mr-1.5 text-rose-700"></i>
                    <span x-text="errorCrearRuta"></span>
                </div>

                <form @submit.prevent="crearHojaRuta()" class="space-y-4">
                    <div>
                        <label for="rutaEncuestador" class="block text-xs font-bold text-slate-800 mb-1">
                            Encuestador Responsable *
                        </label>
                        <select id="rutaEncuestador" x-model="formRuta.encuestador_id" @change="alCambiarEncuestador()" required
                            class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                            <option value="">-- Seleccione encuestador --</option>
                            <template x-for="enc in encuestadores" :key="enc.id">
                                <option :value="enc.id"
                                    x-text="enc.nombre + ' (' + enc.punto_atencion_nombre + ' - ' + enc.hojas_ruta_activas_count + ' activas)'"></option>
                            </template>
                        </select>
                        <div x-show="errorEncuestadores" x-cloak class="mt-1 text-xs text-rose-700 flex items-center justify-between">
                            <span x-text="errorEncuestadores"></span>
                            <button type="button" @click="cargarEncuestadores()" class="underline font-bold">Reintentar</button>
                        </div>
                    </div>

                    <div>
                        <label for="rutaSedeEntrega" class="block text-xs font-bold text-slate-800 mb-1">
                            Punto de Atención de Entrega
                        </label>
                        <select id="rutaSedeEntrega" x-model="formRuta.punto_atencion_id" disabled aria-readonly="true"
                            class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-100 text-slate-800 cursor-not-allowed">
                            <option value="">-- Se asigna según el encuestador --</option>
                            @foreach($puntosAtencion as $pto)
                                <option value="{{ $pto->id }}">{{ $pto->nombre }} {{ $pto->es_principal ? '(Principal)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="rutaFechaEntrega" class="block text-xs font-bold text-slate-800 mb-1">
                            Fecha Programada de Entrega *
                        </label>
                        <input id="rutaFechaEntrega" type="date" x-model="formRuta.fecha_entrega_programada" :min="fechaHoy" required
                            class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    </div>

                    <div>
                        <label for="rutaObservaciones" class="block text-xs font-bold text-slate-800 mb-1">
                            Observaciones de Control
                        </label>
                        <textarea id="rutaObservaciones" x-model="formRuta.observaciones_control" rows="3"
                            class="w-full text-xs rounded-lg border border-slate-300 px-3 py-2 text-slate-900 placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-cali-blue"
                            placeholder="Indicaciones de ruta, prioridad o verificación previa..."></textarea>
                    </div>

                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                        <div class="flex justify-between">
                            <span>Encuestas seleccionadas:</span>
                            <strong class="font-mono" :class="seleccionadas.length >= 1 ? 'text-emerald-700' : 'text-rose-700'" x-text="seleccionadas.length + ' / 20 máx.'"></strong>
                        </div>
                        <div class="flex justify-between">
                            <span>Llamadas confirmadas:</span>
                            <strong class="font-mono text-slate-900" x-text="confirmacionesLlamada.length"></strong>
                        </div>
                    </div>

                    <button type="submit"
                            :disabled="seleccionadas.length < 1 || seleccionadas.length > 20 || !formRuta.encuestador_id || !formRuta.punto_atencion_id || guardandoRuta"
                            class="w-full min-h-11 py-3 px-4 rounded-lg font-bold text-xs text-white bg-cali-green hover:bg-emerald-800 disabled:bg-slate-300 disabled:text-slate-700 disabled:cursor-not-allowed transition flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <span x-show="!guardandoRuta" class="inline-flex items-center space-x-2">
                            <i class="fa-solid fa-route"></i>
                            <span>Generar Hoja de Ruta</span>
                        </span>
                        <span x-show="guardandoRuta" x-cloak class="inline-flex items-center space-x-2">
                            <i class="fa-solid fa-spinner fa-spin"></i>
                            <span>Generando hoja de ruta...</span>
                        </span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabla de Hojas de Ruta Generadas -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Hojas de Ruta Generadas</h2>
                    <p class="text-xs text-slate-600">Control de rutas enviadas a ventanilla, entregadas y en campo (meta 15 días).</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-cali-blue border border-blue-200"
                      x-text="hojasRuta.length + ' hojas de ruta'"></span>
            </div>

            <div x-show="errorHojasRuta" x-cloak class="mb-4 p-4 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 flex items-center justify-between gap-3" role="alert">
                <span class="text-xs font-semibold" x-text="errorHojasRuta"></span>
                <button type="button" @click="cargarHojasRuta()" class="min-h-11 px-3 py-2 rounded-lg bg-rose-700 text-white text-xs font-bold">
                    Reintentar
                </button>
            </div>

            <div x-show="cargandoHojasRuta" class="py-10 text-center text-xs text-slate-700 font-semibold">
                <i class="fa-solid fa-spinner fa-spin text-cali-blue text-xl mb-2 block"></i>
                Cargando hojas de ruta generadas...
            </div>

            <div x-show="!cargandoHojasRuta && !errorHojasRuta" class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700" aria-label="Listado de hojas de ruta generadas">
                    <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                        <tr>
                            <th class="py-3 px-3">Código Ruta</th>
                            <th class="py-3 px-3">Encuestador</th>
                            <th class="py-3 px-3">Sede de Entrega</th>
                            <th class="py-3 px-3 text-center">Zona</th>
                            <th class="py-3 px-3 text-center">Entrega Programada</th>
                            <th class="py-3 px-3 text-center">Fecha Límite Mínima</th>
                            <th class="py-3 px-3 text-center">Estado</th>
                            <th class="py-3 px-3 text-center">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="hr in hojasRuta" :key="hr.id">
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-3 font-mono font-bold text-cali-blue" x-text="hr.codigo_ruta"></td>
                                <td class="py-3 px-3 font-semibold text-slate-900" x-text="hr.encuestador ? hr.encuestador.nombre : 'N/D'"></td>
                                <td class="py-3 px-3 text-slate-800" x-text="hr.punto_atencion ? hr.punto_atencion.nombre : 'N/D'"></td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-800 border border-slate-300" x-text="hr.zona"></span>
                                </td>
                                <td class="py-3 px-3 text-center font-mono" x-text="formatearFecha(hr.fecha_entrega_programada)"></td>
                                <td class="py-3 px-3 text-center font-mono font-bold text-rose-700" x-text="formatearFecha(hr.fecha_limite_minima)"></td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold border"
                                          :class="claseEstadoRuta(hr.estado)"
                                          x-text="hr.estado"></span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <button type="button" @click="abrirModalDetalle(hr)"
                                        class="min-h-11 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold transition focus:outline-none focus:ring-2 focus:ring-cali-blue">
                                        <i class="fa-solid fa-eye mr-1"></i><span x-text="'Ver (' + (hr.total_encuestas ?? (hr.detalles ? hr.detalles.length : 0)) + ')'"></span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="hojasRuta.length === 0">
                            <td colspan="8" class="text-center py-8 text-slate-600">
                                <i class="fa-solid fa-route text-3xl mb-2 text-slate-600 block"></i>
                                Aún no se han generado hojas de ruta.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- Modal de Detalle de Hoja de Ruta (Accesible con Escape) -->
    <div x-show="modalDetalleRuta" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="tituloDetalleRuta">
        <div class="bg-white rounded-xl max-w-4xl w-full p-6 shadow-md border border-slate-200 max-h-[90vh] flex flex-col" @click.outside="cerrarModalDetalle()">
            <div class="flex items-start justify-between pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h3 id="tituloDetalleRuta" class="text-lg font-bold text-slate-900">
                        Detalle de Hoja de Ruta: <span class="font-mono text-cali-blue" x-text="rutaSeleccionada?.codigo_ruta"></span>
                    </h3>
                    <p class="text-xs text-slate-600 mt-1">
                        Encuestador: <strong x-text="rutaSeleccionada?.encuestador?.nombre || 'N/D'"></strong> |
                        Sede de entrega: <strong x-text="rutaSeleccionada?.punto_atencion?.nombre || 'N/D'"></strong> |
                        Zona: <strong x-text="rutaSeleccionada?.zona || 'N/D'"></strong>
                    </p>
                </div>
                <button type="button" @click="cerrarModalDetalle()"
                    class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-cali-blue"
                    aria-label="Cerrar detalle de hoja de ruta">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="overflow-y-auto flex-1">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                        <tr>
                            <th class="py-2.5 px-2.5">#</th>
                            <th class="py-2.5 px-2.5">Radicado</th>
                            <th class="py-2.5 px-2.5">Solicitante</th>
                            <th class="py-2.5 px-2.5">Celular</th>
                            <th class="py-2.5 px-2.5">Dirección y Barrio</th>
                            <th class="py-2.5 px-2.5 text-center">Llamada</th>
                            <th class="py-2.5 px-2.5 text-center">Estado Visita</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="det in (rutaSeleccionada?.detalles || [])" :key="det.id">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2 px-2.5 font-mono font-bold text-slate-900" x-text="det.orden_visita"></td>
                                <td class="py-2 px-2.5 font-mono font-bold text-cali-blue" x-text="det.solicitud?.radicado_codigo"></td>
                                <td class="py-2 px-2.5 font-semibold text-slate-900" x-text="det.solicitud?.nombre_completo"></td>
                                <td class="py-2 px-2.5 font-mono" x-text="det.solicitud?.celular"></td>
                                <td class="py-2 px-2.5">
                                    <div x-text="det.solicitud?.direccion"></div>
                                    <div class="text-[11px] text-slate-600" x-text="(det.solicitud?.comuna_corregimiento?.nombre || '') + ' - ' + (det.solicitud?.barrio?.nombre || '')"></div>
                                </td>
                                <td class="py-2 px-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold"
                                          :class="det.llamada_confirmada ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-100 text-slate-700'"
                                          x-text="det.llamada_confirmada ? 'Confirmada' : 'Pendiente'"></span>
                                </td>
                                <td class="py-2 px-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900" x-text="det.estado_visita"></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div class="pt-4 mt-4 border-t border-slate-200 flex justify-end">
                <button type="button" @click="cerrarModalDetalle()"
                    class="min-h-11 px-5 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function bitacoraApp() {
    const fechaManana = '{{ $fechaManana }}';
    const fechaHoy = '{{ $fechaDefecto }}';

    return {
        tabActiva: 'bitacora',
        fechaHoy: fechaHoy,

        // Estado Bitácora Diaria
        filtros: {
            fecha: '{{ $fechaDefecto }}',
            punto_atencion_id: '',
            zona: '',
        },
        busquedaTexto: '',
        cargando: false,
        errorBitacora: null,
        solicitudes: [],
        metricas: {
            total: 0,
            urbanas: 0,
            rurales: 0,
            vigentes: 0,
            vencidas: 0
        },
        puntosAtencion: @json($puntosAtencion),
        mapa: null,
        markersLayer: null,

        // Estado Hojas de Ruta (20 Encuestas)
        rutasFiltros: {
            punto_atencion_id: '',
            zona: '',
        },
        solicitudesDisponibles: [],
        cargandoDisponibles: false,
        errorDisponibles: null,

        encuestadores: [],
        errorEncuestadores: null,

        hojasRuta: [],
        cargandoHojasRuta: false,
        errorHojasRuta: null,
        rutasCargadasInicialmente: false,

        seleccionadas: [],
        confirmacionesLlamada: [],
        avisoSeleccion: null,

        formRuta: {
            encuestador_id: '',
            punto_atencion_id: '',
            fecha_entrega_programada: fechaManana,
            observaciones_control: '',
        },
        sedePrincipalId: '{{ $puntosAtencion->firstWhere("es_principal", true)?->id ?? ($puntosAtencion->first()?->id ?? 1) }}',
        guardandoRuta: false,
        mensajeRutaExito: null,
        errorCrearRuta: null,

        modalDetalleRuta: false,
        rutaSeleccionada: null,

        get solicitudesFiltradas() {
            if (!this.busquedaTexto.trim()) {
                return this.solicitudes;
            }
            const q = this.busquedaTexto.toLowerCase();
            return this.solicitudes.filter(s =>
                (s.radicado_codigo || '').toLowerCase().includes(q) ||
                (s.solicitante || '').toLowerCase().includes(q) ||
                (s.direccion || '').toLowerCase().includes(q) ||
                (s.barrio_nombre || '').toLowerCase().includes(q) ||
                (s.comuna_nombre || '').toLowerCase().includes(q)
            );
        },

        initBitacora() {
            this.initMapa();
            this.consultarBitacora();
            this.cargarHojasRuta();
        },

        cambiarTab(tab) {
            this.tabActiva = tab;
            if (tab === 'bitacora') {
                window.CaliGIS.redimensionar(this.mapa, 250);
            } else if (tab === 'rutas' && !this.rutasCargadasInicialmente) {
                this.cargarDatosRutas();
            }
        },

        initMapa() {
            const boundsCali = window.CaliGIS.getBoundsCali();

            this.mapa = L.map('mapaBitacora', {
                maxBounds: boundsCali,
                maxBoundsViscosity: 1.0,
                minZoom: 11
            }).setView(window.CaliGIS.CALI_CENTER, 12);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors | Alcaldía de Cali',
                maxZoom: 19
            }).addTo(this.mapa);

            window.CaliGIS.redimensionar(this.mapa, 250);
            window.CaliGIS.dibujarSedesEstaticas(this.mapa, this.puntosAtencion);
            this.markersLayer = L.layerGroup().addTo(this.mapa);
        },

        async consultarBitacora() {
            this.cargando = true;
            this.errorBitacora = null;
            try {
                const params = new URLSearchParams(this.filtros);
                const response = await fetch(`/api/enrutador/bitacora-diaria?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await response.json();

                if (response.ok && data.success) {
                    this.solicitudes = data.data;
                    this.metricas = data.metricas;
                    this.actualizarMapaPines();
                } else {
                    this.errorBitacora = data.message || 'No fue posible consultar la bitácora diaria.';
                }
            } catch (err) {
                console.error('Error al consultar bitácora diaria:', err);
                this.errorBitacora = 'Error de conexión al consultar la bitácora diaria.';
            } finally {
                this.cargando = false;
            }
        },

        actualizarMapaPines() {
            if (!this.markersLayer) return;
            this.markersLayer.clearLayers();
            const bounds = [];

            this.solicitudes.forEach(s => {
                if (s.latitud && s.longitud) {
                    bounds.push([s.latitud, s.longitud]);

                    const solicitudIcon = L.divIcon({
                        className: 'pin-solicitud',
                        html: `<div style="background-color: ${s.zona === 'RURAL' ? '#B45309' : '#00875A'}; width: 22px; height: 22px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 2px 4px rgba(0,0,0,0.3); color: #ffffff; font-size: 10px;"><i class="fa-solid fa-house"></i></div>`,
                        iconSize: [22, 22],
                        iconAnchor: [11, 11]
                    });

                    const marker = L.marker([s.latitud, s.longitud], { icon: solicitudIcon }).addTo(this.markersLayer);
                    marker.bindPopup(`
                        <div class="text-xs p-1">
                            <span class="font-mono font-bold text-cali-blue text-xs block">${window.CaliGIS.escaparHtml(s.radicado_codigo)}</span>
                            <div class="font-bold text-slate-900 mt-1">${window.CaliGIS.escaparHtml(s.solicitante)}</div>
                            <div class="text-slate-700">${window.CaliGIS.escaparHtml(s.direccion)}</div>
                            <div class="text-slate-600 text-[11px] mt-0.5">${window.CaliGIS.escaparHtml(s.comuna_nombre)} - ${window.CaliGIS.escaparHtml(s.barrio_nombre)} (${window.CaliGIS.escaparHtml(s.zona)})</div>
                            <div class="flex items-center justify-between mt-2 pt-1.5 border-t border-slate-200">
                                <span class="font-bold text-rose-700">${s.dias_restantes} días restantes</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-900 border border-blue-200">${window.CaliGIS.escaparHtml(s.estado)}</span>
                            </div>
                        </div>
                    `);
                }
            });

            if (bounds.length > 0 && this.mapa) {
                this.mapa.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
            }
        },

        enfocarEnMapa(solicitud) {
            if (solicitud.latitud && solicitud.longitud && this.mapa) {
                this.mapa.setView([solicitud.latitud, solicitud.longitud], 16);
                window.scrollTo({ top: 300, behavior: 'smooth' });
            }
        },

        // -----------------------------------------------------------------
        // CONSTRUCTOR DE HOJAS DE RUTA (20 ENCUESTAS)
        // -----------------------------------------------------------------
        async cargarDatosRutas() {
            this.rutasCargadasInicialmente = true;
            await Promise.all([
                this.cargarSolicitudesDisponibles(),
                this.cargarEncuestadores(),
                this.cargarHojasRuta()
            ]);
        },

        async cargarSolicitudesDisponibles() {
            this.cargandoDisponibles = true;
            this.errorDisponibles = null;
            try {
                const params = new URLSearchParams();
                if (this.rutasFiltros.punto_atencion_id) {
                    params.set('punto_atencion_id', this.rutasFiltros.punto_atencion_id);
                }
                if (this.rutasFiltros.zona) {
                    params.set('zona', this.rutasFiltros.zona);
                }
                const res = await fetch(`/api/enrutador/solicitudes-disponibles?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();
                if (res.ok && payload.success) {
                    this.solicitudesDisponibles = payload.data || [];
                    const idsDisponibles = new Set(this.solicitudesDisponibles.map(s => s.id));
                    this.seleccionadas = this.seleccionadas.filter(id => idsDisponibles.has(id));
                    this.confirmacionesLlamada = this.confirmacionesLlamada.filter(id => this.seleccionadas.includes(id));
                } else {
                    this.errorDisponibles = payload.message || 'No se pudieron cargar las solicitudes disponibles.';
                }
            } catch (err) {
                console.error('Error cargando disponibles:', err);
                this.errorDisponibles = 'Error de conexión al cargar solicitudes disponibles.';
            } finally {
                this.cargandoDisponibles = false;
            }
        },

        async cargarEncuestadores() {
            this.errorEncuestadores = null;
            try {
                const res = await fetch('/api/enrutador/encuestadores', {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();
                if (res.ok && payload.success) {
                    this.encuestadores = payload.data || [];
                } else {
                    this.errorEncuestadores = 'Error al cargar encuestadores.';
                }
            } catch (err) {
                console.error('Error cargando encuestadores:', err);
                this.errorEncuestadores = 'Error de red al cargar encuestadores.';
            }
        },

        async cargarHojasRuta() {
            this.cargandoHojasRuta = true;
            this.errorHojasRuta = null;
            try {
                const res = await fetch('/api/enrutador/hojas-ruta', {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();
                if (res.ok && payload.success) {
                    this.hojasRuta = payload.data || [];
                } else {
                    this.errorHojasRuta = payload.message || 'No se pudieron cargar las hojas de ruta.';
                }
            } catch (err) {
                console.error('Error cargando hojas de ruta:', err);
                this.errorHojasRuta = 'Error de conexión al consultar hojas de ruta.';
            } finally {
                this.cargandoHojasRuta = false;
            }
        },

        estaSeleccionada(id) {
            return this.seleccionadas.includes(id);
        },

        tieneLlamadaConfirmada(id) {
            return this.confirmacionesLlamada.includes(id);
        },

        toggleSeleccion(id) {
            this.avisoSeleccion = null;
            if (this.estaSeleccionada(id)) {
                this.seleccionadas = this.seleccionadas.filter(item => item !== id);
                this.confirmacionesLlamada = this.confirmacionesLlamada.filter(item => item !== id);
            } else {
                if (this.seleccionadas.length >= 20) return;
                this.seleccionadas.push(id);
            }
        },

        toggleConfirmacionLlamada(id) {
            if (!this.estaSeleccionada(id)) return;
            if (this.tieneLlamadaConfirmada(id)) {
                this.confirmacionesLlamada = this.confirmacionesLlamada.filter(item => item !== id);
            } else {
                this.confirmacionesLlamada.push(id);
            }
        },

        limpiarSeleccion() {
            this.seleccionadas = [];
            this.confirmacionesLlamada = [];
            this.avisoSeleccion = null;
        },

        distanciaKm(a, b) {
            const lat1 = parseFloat(a?.latitud);
            const lng1 = parseFloat(a?.longitud);
            const lat2 = parseFloat(b?.latitud);
            const lng2 = parseFloat(b?.longitud);
            if ([lat1, lng1, lat2, lng2].some(Number.isNaN)) return Infinity;

            const toRad = (deg) => deg * (Math.PI / 180);
            const dLat = toRad(lat2 - lat1);
            const dLng = toRad(lng2 - lng1);
            const sinLat = Math.sin(dLat / 2);
            const sinLng = Math.sin(dLng / 2);
            const h = sinLat * sinLat + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * sinLng * sinLng;
            return 2 * 6371 * Math.asin(Math.sqrt(h));
        },

        autoSeleccionar20() {
            this.avisoSeleccion = null;
            const RADIO_MAX_KM = 10;
            const lista = [...this.solicitudesDisponibles];
            if (lista.length === 0) return;

            const conCoords = lista.filter(s => !Number.isNaN(parseFloat(s.latitud)) && !Number.isNaN(parseFloat(s.longitud)));
            if (conCoords.length === 0) {
                const respaldo = lista.slice(0, 20);
                this.seleccionadas = respaldo.map(s => s.id);
                this.confirmacionesLlamada = this.confirmacionesLlamada.filter(id => this.seleccionadas.includes(id));
                this.avisoSeleccion = `Se seleccionaron ${respaldo.length} solicitudes disponibles (sin coordenadas geográficas registradas).`;
                return;
            }

            let mejorGrupo = [];
            let mejorPuntaje = -Infinity;

            for (const ancla of conCoords) {
                const cercanos = conCoords
                    .map(cand => ({ sol: cand, dist: this.distanciaKm(ancla, cand) }))
                    .filter(item => item.dist <= RADIO_MAX_KM)
                    .sort((a, b) => (a.dist - b.dist) || ((a.sol.dias_restantes ?? 99) - (b.sol.dias_restantes ?? 99)) || (a.sol.id - b.sol.id));

                const grupo = [];
                let sumaDist = 0;

                for (const item of cercanos) {
                    if (grupo.length >= 20) break;
                    // Garantiza que todas las solicitudes del grupo estén a <= 10 km entre sí
                    if (grupo.every(miembro => this.distanciaKm(miembro, item.sol) <= RADIO_MAX_KM)) {
                        grupo.push(item.sol);
                        sumaDist += item.dist;
                    }
                }

                const avgDist = grupo.length > 0 ? (sumaDist / grupo.length) : RADIO_MAX_KM;
                const minDias = Math.min(...grupo.map(g => g.dias_restantes ?? 15));
                const puntaje = (grupo.length * 2.0) - (avgDist * 0.5) - (Math.max(-5, minDias) * 0.4);

                if (puntaje > mejorPuntaje) {
                    mejorPuntaje = puntaje;
                    mejorGrupo = grupo;
                }
            }

            // Ordenar el grupo elegido por recorrido cercano empezando por el plazo más próximo
            const pendientes = [...mejorGrupo].sort((a, b) => ((a.dias_restantes ?? 99) - (b.dias_restantes ?? 99)) || (a.id - b.id));
            const ordenada = [pendientes.shift()];
            while (pendientes.length > 0) {
                const ultimo = ordenada[ordenada.length - 1];
                let idxCercano = 0;
                let distCercana = Infinity;
                for (let i = 0; i < pendientes.length; i++) {
                    const d = this.distanciaKm(ultimo, pendientes[i]);
                    if (d < distCercana) {
                        distCercana = d;
                        idxCercano = i;
                    }
                }
                ordenada.push(pendientes.splice(idxCercano, 1)[0]);
            }

            let distMaxGrupo = 0;
            for (let i = 0; i < ordenada.length; i++) {
                for (let j = i + 1; j < ordenada.length; j++) {
                    const d = this.distanciaKm(ordenada[i], ordenada[j]);
                    if (d > distMaxGrupo) distMaxGrupo = d;
                }
            }

            this.seleccionadas = ordenada.map(s => s.id);
            this.confirmacionesLlamada = this.confirmacionesLlamada.filter(id => this.seleccionadas.includes(id));
            this.avisoSeleccion = `Se auto-seleccionaron ${ordenada.length} solicitudes ubicadas dentro de ${RADIO_MAX_KM} km entre sí (distancia máxima del grupo: ${distMaxGrupo.toFixed(1)} km).`;
        },

        alCambiarEncuestador() {
            const enc = this.encuestadores.find(e => String(e.id) === String(this.formRuta.encuestador_id));
            if (!enc) {
                this.formRuta.punto_atencion_id = '';
                return;
            }
            this.formRuta.punto_atencion_id = enc.punto_atencion_id
                ? String(enc.punto_atencion_id)
                : String(this.sedePrincipalId);
        },

        async crearHojaRuta() {
            this.errorCrearRuta = null;
            this.mensajeRutaExito = null;

            if (this.seleccionadas.length < 1 || this.seleccionadas.length > 20) {
                this.errorCrearRuta = 'Debe seleccionar entre 1 y 20 solicitudes para generar la hoja de ruta.';
                return;
            }

            this.guardandoRuta = true;
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const res = await fetch('/api/enrutador/hojas-ruta', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({
                        encuestador_id: parseInt(this.formRuta.encuestador_id, 10),
                        punto_atencion_id: parseInt(this.formRuta.punto_atencion_id, 10),
                        fecha_entrega_programada: this.formRuta.fecha_entrega_programada,
                        solicitud_ids: this.seleccionadas,
                        confirmaciones_llamada: this.confirmacionesLlamada,
                        observaciones_control: this.formRuta.observaciones_control || null,
                    })
                });

                const payload = await res.json();

                if (!res.ok || !payload.success) {
                    if (payload.errors) {
                        this.errorCrearRuta = Object.values(payload.errors).flat().join(' ');
                    } else {
                        this.errorCrearRuta = payload.message || 'No fue posible generar la hoja de ruta.';
                    }
                    return;
                }

                this.mensajeRutaExito = payload.message || 'Hoja de ruta generada exitosamente.';
                this.seleccionadas = [];
                this.confirmacionesLlamada = [];
                this.formRuta.observaciones_control = '';
                this.avisoSeleccion = null;

                await Promise.all([
                    this.cargarSolicitudesDisponibles(),
                    this.cargarEncuestadores(),
                    this.cargarHojasRuta()
                ]);
            } catch (err) {
                console.error('Error creando hoja de ruta:', err);
                this.errorCrearRuta = 'Error de red al intentar generar la hoja de ruta.';
            } finally {
                this.guardandoRuta = false;
            }
        },

        abrirModalDetalle(hr) {
            this.rutaSeleccionada = hr;
            this.modalDetalleRuta = true;
        },

        cerrarModalDetalle() {
            this.modalDetalleRuta = false;
        },

        formatearFecha(valor) {
            if (!valor) return 'N/D';
            return String(valor).substring(0, 10);
        },

        claseEstadoRuta(estado) {
            const mapa = {
                'GENERADA': 'bg-slate-100 text-slate-800 border-slate-300',
                'LISTA_EN_VENTANILLA': 'bg-amber-100 text-amber-900 border-amber-300',
                'ENTREGADA_ENCUESTADOR': 'bg-blue-100 text-blue-900 border-blue-300',
                'EN_CAMPO': 'bg-sky-100 text-sky-900 border-sky-300',
                'FINALIZADA': 'bg-emerald-100 text-emerald-900 border-emerald-300',
            };
            return mapa[estado] || 'bg-slate-100 text-slate-800 border-slate-300';
        }
    };
}
</script>
@endpush
