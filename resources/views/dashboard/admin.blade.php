@extends('layouts.app')

@section('title', 'Dashboard Analítico - ' . $rolNombre)

@push('styles')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6"
     x-data="adminDashboardApp()"
     x-init="initDashboard()">

    <!-- Encabezado Institucional con Rol Visible (Compatible con Entrega1ViewsTest) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="flex items-center space-x-4">
            <div class="w-14 h-14 rounded-lg bg-cali-darkblue text-cali-gold flex items-center justify-center text-2xl shadow-sm border border-slate-700 shrink-0">
                @if($rolNombre === 'CALIDAD')
                    <i class="fa-solid fa-award"></i>
                @else
                    <i class="fa-solid fa-chart-pie"></i>
                @endif
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-xl font-black text-slate-900">Tablero Analítico y Control Territorial</h1>
                    <span class="px-2.5 py-1 rounded-md text-xs font-black uppercase tracking-wider bg-slate-900 text-amber-400 border border-amber-400/30">
                        {{ $rolNombre }}
                    </span>
                </div>
                <p class="text-xs text-slate-700 font-medium mt-1">
                    Funcionario: <strong class="text-slate-900">{{ $usuario->nombre }}</strong> |
                    {{ $usuario->puntoAtencion ? $usuario->puntoAtencion->nombre : 'Oficina Principal Cali' }} |
                    Seguimiento política de 15 días y red de 8 sedes
                </p>
            </div>
        </div>

        <button type="button" @click="cargarMetricas()" :disabled="cargando"
            class="min-h-11 px-4 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold transition disabled:opacity-50 inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
            <i class="fa-solid fa-rotate" :class="cargando ? 'fa-spin' : ''"></i>
            <span>Actualizar Analítica</span>
        </button>
    </div>

    <!-- Barra de Filtros Analíticos + Módulo de Informes PDF (Req 8) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 mb-6 space-y-5">
        <!-- Filtros -->
        <form @submit.prevent="cargarMetricas()" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label for="filtroFechaInicio" class="block text-xs font-bold text-slate-800 mb-1">Fecha Inicio</label>
                <input id="filtroFechaInicio" type="date" x-model="filtros.fecha_inicio"
                    class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
            </div>

            <div>
                <label for="filtroFechaFin" class="block text-xs font-bold text-slate-800 mb-1">Fecha Fin</label>
                <input id="filtroFechaFin" type="date" x-model="filtros.fecha_fin"
                    class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
            </div>

            <div>
                <label for="filtroSedeAdmin" class="block text-xs font-bold text-slate-800 mb-1">Punto de Atención</label>
                <select id="filtroSedeAdmin" x-model="filtros.punto_atencion_id"
                    class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <option value="">-- Todas las 8 sedes --</option>
                    @foreach($puntosAtencion as $pto)
                        <option value="{{ $pto->id }}">{{ $pto->nombre }} {{ $pto->es_principal ? '(Principal)' : '' }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="filtroZonaAdmin" class="block text-xs font-bold text-slate-800 mb-1">Zona</label>
                <select id="filtroZonaAdmin" x-model="filtros.zona"
                    class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <option value="">-- Todas las zonas --</option>
                    <option value="URBANA">URBANA</option>
                    <option value="RURAL">RURAL</option>
                </select>
            </div>

            <div>
                <button type="submit" :disabled="cargando"
                    class="w-full min-h-11 px-4 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold transition disabled:opacity-50 inline-flex items-center justify-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <i class="fa-solid fa-filter"></i>
                    <span>Aplicar filtros</span>
                </button>
            </div>

            <div>
                <button type="button" @click="limpiarFiltros()"
                    class="w-full min-h-11 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold transition inline-flex items-center justify-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <i class="fa-solid fa-eraser"></i>
                    <span>Limpiar</span>
                </button>
            </div>
        </form>

        <!-- Barra de Generación de Informes PDF -->
        <div class="pt-4 border-t border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3 bg-slate-50 p-4 rounded-lg border border-slate-200">
            <div class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-lg bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-file-pdf text-base"></i>
                </div>
                <div>
                    <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Módulo de Informes Oficiales en PDF</h2>
                    <p class="text-xs text-slate-600">Genera reportes institucionales aplicando los filtros de fecha, sede y zona actuales.</p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                <label for="tipoReportePdf" class="sr-only">Tipo de informe PDF</label>
                <select id="tipoReportePdf" x-model="tipoReporte"
                    class="min-h-11 text-xs font-semibold rounded-lg border border-slate-300 px-3 py-2 bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <option value="consolidado">Informe Consolidado General</option>
                    <option value="cumplimiento_15dias">Cumplimiento Política 15 Días</option>
                    <option value="hojas_ruta">Operativo Hojas de Ruta</option>
                    <option value="rendimiento_sedes">Rendimiento por Sedes (8 CALIs)</option>
                </select>

                <a :href="urlReportePdf(false)"
                   class="min-h-11 px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold inline-flex items-center justify-center space-x-1.5 transition focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <i class="fa-solid fa-download"></i>
                    <span>Descargar PDF</span>
                </a>

                <a :href="urlReportePdf(true)" target="_blank" rel="noopener noreferrer"
                   class="min-h-11 px-4 py-2 rounded-lg bg-white hover:bg-slate-100 text-slate-900 border border-slate-300 text-xs font-bold inline-flex items-center justify-center space-x-1.5 transition focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <i class="fa-solid fa-eye"></i>
                    <span>Vista previa PDF</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Estado Error -->
    <div x-show="errorCarga" x-cloak class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="alert">
        <div class="flex items-center space-x-2 text-xs font-semibold">
            <i class="fa-solid fa-circle-exclamation text-rose-700 text-base"></i>
            <span x-text="errorCarga"></span>
        </div>
        <button type="button" @click="cargarMetricas()"
            class="min-h-11 px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
            Reintentar
        </button>
    </div>

    <!-- Estado Cargando -->
    <div x-show="cargando" class="bg-white rounded-xl border border-slate-200 p-12 text-center text-xs text-slate-700 font-semibold mb-6">
        <i class="fa-solid fa-spinner fa-spin text-cali-blue text-2xl mb-2 block"></i>
        Calculando indicadores territoriales y gráficas en tiempo real...
    </div>

    <!-- Contenido Analítico Principal -->
    <div x-show="!cargando && !errorCarga" class="space-y-6">

        <!-- KPIs Principales (Req 9) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Total Solicitudes -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Total Solicitudes</span>
                    <i class="fa-solid fa-clipboard-list text-cali-blue text-base"></i>
                </div>
                <div class="text-3xl font-black text-slate-900 font-mono" x-text="resumenEstados.total">0</div>
                <div class="text-xs text-slate-600 mt-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span>Radicadas: <strong class="text-slate-900" x-text="resumenEstados.RADICADA">0</strong></span>
                    <span>En ruta: <strong class="text-slate-900" x-text="resumenEstados.EN_RUTA">0</strong></span>
                    <span>Visitadas: <strong class="text-emerald-700" x-text="resumenEstados.VISITADA">0</strong></span>
                </div>
            </div>

            <!-- Cumplimiento Meta 15 Días -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Cumplimiento 15 Días</span>
                    <i class="fa-solid fa-clock text-emerald-700 text-base"></i>
                </div>
                <div class="text-3xl font-black font-mono"
                     :class="cumplimiento15.tasa_cumplimiento_pct >= 80 ? 'text-emerald-700' : 'text-rose-700'"
                     x-text="cumplimiento15.tasa_cumplimiento_pct + '%'">100%</div>
                <div class="text-xs text-slate-600 mt-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span>En plazo: <strong class="text-emerald-700" x-text="cumplimiento15.en_plazo">0</strong></span>
                    <span>Por vencer: <strong class="text-amber-700" x-text="cumplimiento15.por_vencer_3_dias">0</strong></span>
                    <span>Vencidas: <strong class="text-rose-700" x-text="cumplimiento15.vencidas">0</strong></span>
                </div>
            </div>

            <!-- Hojas de Ruta -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Hojas de Ruta</span>
                    <i class="fa-solid fa-route text-cali-blue text-base"></i>
                </div>
                <div class="text-3xl font-black text-cali-blue font-mono" x-text="hojasRutaResumen.total">0</div>
                <div class="text-xs text-slate-600 mt-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span>En ventanilla: <strong class="text-amber-800" x-text="hojasRutaResumen.LISTA_EN_VENTANILLA + hojasRutaResumen.GENERADA">0</strong></span>
                    <span>En campo: <strong class="text-sky-800" x-text="hojasRutaResumen.ENTREGADA_ENCUESTADOR + hojasRutaResumen.EN_CAMPO">0</strong></span>
                    <span>Finalizadas: <strong class="text-emerald-700" x-text="hojasRutaResumen.FINALIZADA">0</strong></span>
                </div>
            </div>

            <!-- Ejecución en Campo / Cobertura -->
            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-200">
                <div class="flex items-center justify-between text-slate-600 mb-1">
                    <span class="text-xs font-bold uppercase tracking-wider">Ejecución en Campo</span>
                    <i class="fa-solid fa-house-circle-check text-emerald-700 text-base"></i>
                </div>
                <div class="text-3xl font-black text-slate-900 font-mono" x-text="resumenEstados.VISITADA">0</div>
                <div class="text-xs text-slate-600 mt-2">
                    Asignadas: <strong class="text-slate-900" x-text="resumenEstados.ASIGNADA">0</strong> |
                    Sedes activas: <strong class="text-cali-blue">{{ $puntosAtencion->count() }}</strong>
                </div>
            </div>
        </div>

        <!-- Estado Vacío cuando no hay datos en el filtro -->
        <div x-show="resumenEstados.total === 0 && hojasRutaResumen.total === 0" x-cloak
             class="bg-white rounded-xl border border-slate-200 p-8 text-center text-xs text-slate-600">
            <i class="fa-solid fa-chart-simple text-3xl text-slate-600 mb-2 block"></i>
            No se encontraron registros para el rango de fechas o filtros seleccionados. Ajuste los filtros y presione "Aplicar filtros".
        </div>

        <!-- 4 Gráficos Interactivos con Chart.js -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">1. Solicitudes por Estado</h3>
                <div class="h-64 relative">
                    <canvas id="chartEstados" aria-label="Gráfico de solicitudes por estado"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">2. Cumplimiento del Plazo de 15 Días</h3>
                <div class="h-64 relative">
                    <canvas id="chartCumplimiento" aria-label="Gráfico de cumplimiento del plazo de 15 días"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">3. Solicitudes por Punto de Atención (8 Sedes Cali)</h3>
                <div class="h-64 relative">
                    <canvas id="chartSedes" aria-label="Gráfico de solicitudes por punto de atención"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                <h3 class="text-sm font-bold text-slate-900 mb-3">4. Distribución Territorial por Comuna / Corregimiento</h3>
                <div class="h-64 relative">
                    <canvas id="chartComunas" aria-label="Gráfico de distribución por comuna o corregimiento"></canvas>
                </div>
            </div>
        </div>

        <!-- Mapa Consolidado #mapaAdmin -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-3 border-b border-slate-100 gap-2">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-map-location-dot text-cali-blue text-base"></i>
                    <span class="text-sm font-bold text-slate-900">Mapa Georreferenciado Consolidado (8 Sedes y Solicitudes)</span>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700">
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-amber-500 mr-1.5 border border-white"></span>Sede Principal</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-cali-blue mr-1.5 border border-white"></span>CALIs Zonales</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-emerald-600 mr-1.5 border border-white"></span>Visitada</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-sky-600 mr-1.5 border border-white"></span>En plazo</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-amber-600 mr-1.5 border border-white"></span>Por vencer</span>
                    <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-rose-600 mr-1.5 border border-white"></span>Vencida</span>
                </div>
            </div>

            <div id="mapaAdmin" class="w-full h-[460px] rounded-lg border border-slate-300 shadow-inner z-10" style="height: 460px; min-height: 400px;" aria-label="Mapa consolidado administrativo"></div>
        </div>

        <!-- Tabla de Cargas de Encuestadores -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Cargas Operativas de Encuestadores</h3>
                    <p class="text-xs text-slate-600">Distribución de rutas pendientes, activas en campo y encuestas visitadas.</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-cali-blue border border-blue-200"
                      x-text="cargasEncuestadores.length + ' encuestadores'"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700" aria-label="Cargas de encuestadores">
                    <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                        <tr>
                            <th class="py-3 px-3">Encuestador</th>
                            <th class="py-3 px-3">Sede Asignada</th>
                            <th class="py-3 px-3 text-center">Pendientes Ventanilla</th>
                            <th class="py-3 px-3 text-center">Activas en Campo</th>
                            <th class="py-3 px-3 text-center">Finalizadas</th>
                            <th class="py-3 px-3 text-center">Encuestas Asignadas</th>
                            <th class="py-3 px-3 text-center">Encuestas Visitadas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="enc in cargasEncuestadores" :key="enc.id">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-slate-900" x-text="enc.nombre"></div>
                                    <div class="text-[11px] text-slate-600" x-text="enc.email"></div>
                                </td>
                                <td class="py-2.5 px-3 text-slate-800" x-text="enc.punto_atencion_nombre"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-amber-800" x-text="enc.rutas_pendientes_ventanilla"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-cali-blue" x-text="enc.rutas_activas_campo"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-700" x-text="enc.rutas_finalizadas"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-900" x-text="enc.total_encuestas_asignadas"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-700" x-text="enc.total_encuestas_visitadas"></td>
                            </tr>
                        </template>
                        <tr x-show="cargasEncuestadores.length === 0">
                            <td colspan="7" class="text-center py-6 text-slate-600">
                                No hay encuestadores activos registrados.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabla de Rendimiento por Punto de Atención (8 Sedes) -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Rendimiento por Punto de Atención (Red 8 Sedes Cali)</h3>
                    <p class="text-xs text-slate-600">Consolidado de radicación, enrutamiento y cumplimiento de plazo por sede.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700" aria-label="Rendimiento por sede">
                    <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                        <tr>
                            <th class="py-3 px-3">Punto de Atención</th>
                            <th class="py-3 px-3 text-center">Comuna</th>
                            <th class="py-3 px-3 text-center">Total</th>
                            <th class="py-3 px-3 text-center">Radicadas</th>
                            <th class="py-3 px-3 text-center">En Ruta</th>
                            <th class="py-3 px-3 text-center">Asignadas</th>
                            <th class="py-3 px-3 text-center">Visitadas</th>
                            <th class="py-3 px-3 text-center">Por Vencer</th>
                            <th class="py-3 px-3 text-center">Vencidas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="sede in porPuntoAtencion" :key="sede.id">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-3 font-semibold text-slate-900">
                                    <span x-text="sede.nombre"></span>
                                    <span x-show="sede.es_principal" class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-900 border border-amber-300">Principal</span>
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono" x-text="'Comuna ' + sede.comuna_numero"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-slate-900" x-text="sede.total_solicitudes"></td>
                                <td class="py-2.5 px-3 text-center font-mono" x-text="sede.radicadas"></td>
                                <td class="py-2.5 px-3 text-center font-mono" x-text="sede.en_ruta"></td>
                                <td class="py-2.5 px-3 text-center font-mono" x-text="sede.asignadas"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-emerald-700" x-text="sede.visitadas"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-amber-800" x-text="sede.por_vencer"></td>
                                <td class="py-2.5 px-3 text-center font-mono font-bold text-rose-700" x-text="sede.vencidas"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function adminDashboardApp() {
    return {
        filtros: {
            fecha_inicio: '',
            fecha_fin: '',
            punto_atencion_id: '',
            zona: '',
        },
        tipoReporte: 'consolidado',
        cargando: false,
        errorCarga: null,

        puntosAtencion: @json($puntosAtencion),
        resumenEstados: { total: 0, RADICADA: 0, EN_RUTA: 0, ASIGNADA: 0, VISITADA: 0, ANULADA: 0 },
        cumplimiento15: { total_evaluables: 0, en_plazo: 0, por_vencer_3_dias: 0, vencidas: 0, tasa_cumplimiento_pct: 100 },
        hojasRutaResumen: { total: 0, GENERADA: 0, LISTA_EN_VENTANILLA: 0, ENTREGADA_ENCUESTADOR: 0, EN_CAMPO: 0, FINALIZADA: 0 },
        porPuntoAtencion: [],
        porComuna: [],
        cargasEncuestadores: [],
        mapaSolicitudes: [],

        mapa: null,
        markersLayer: null,
        charts: {
            estados: null,
            cumplimiento: null,
            sedes: null,
            comunas: null,
        },

        initDashboard() {
            this.cargarMetricas();
        },

        urlReportePdf(preview) {
            const params = new URLSearchParams();
            params.set('tipo_reporte', this.tipoReporte);
            if (this.filtros.fecha_inicio) params.set('fecha_inicio', this.filtros.fecha_inicio);
            if (this.filtros.fecha_fin) params.set('fecha_fin', this.filtros.fecha_fin);
            if (this.filtros.punto_atencion_id) params.set('punto_atencion_id', this.filtros.punto_atencion_id);
            if (this.filtros.zona) params.set('zona', this.filtros.zona);
            if (preview) params.set('preview', '1');
            return `/api/admin/reportes/pdf?${params.toString()}`;
        },

        limpiarFiltros() {
            this.filtros = {
                fecha_inicio: '',
                fecha_fin: '',
                punto_atencion_id: '',
                zona: '',
            };
            this.cargarMetricas();
        },

        async cargarMetricas() {
            this.cargando = true;
            this.errorCarga = null;
            try {
                const params = new URLSearchParams();
                if (this.filtros.fecha_inicio) params.set('fecha_inicio', this.filtros.fecha_inicio);
                if (this.filtros.fecha_fin) params.set('fecha_fin', this.filtros.fecha_fin);
                if (this.filtros.punto_atencion_id) params.set('punto_atencion_id', this.filtros.punto_atencion_id);
                if (this.filtros.zona) params.set('zona', this.filtros.zona);

                const res = await fetch(`/api/dashboard/metricas?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();

                if (!res.ok || !payload.success) {
                    this.errorCarga = payload.message || 'No fue posible cargar las métricas del tablero.';
                    return;
                }

                this.resumenEstados = payload.resumen_estados || this.resumenEstados;
                this.cumplimiento15 = payload.cumplimiento_15_dias || this.cumplimiento15;
                this.hojasRutaResumen = payload.hojas_ruta_resumen || this.hojasRutaResumen;
                this.porPuntoAtencion = payload.por_punto_atencion || [];
                this.porComuna = payload.por_comuna_corregimiento || [];
                this.cargasEncuestadores = payload.cargas_encuestadores || [];
                this.mapaSolicitudes = payload.mapa_solicitudes || [];

                this.$nextTick(() => {
                    this.renderizarGraficas();
                    this.asegurarMapa();
                    this.actualizarMapaSolicitudes();
                });
            } catch (err) {
                console.error('Error cargando métricas:', err);
                this.errorCarga = 'Error de conexión al consultar las métricas analíticas.';
            } finally {
                this.cargando = false;
            }
        },

        destruirChart(key) {
            if (this.charts[key]) {
                this.charts[key].destroy();
                this.charts[key] = null;
            }
        },

        renderizarGraficas() {
            if (typeof Chart === 'undefined') return;

            // 1. Solicitudes por Estado
            this.destruirChart('estados');
            const ctxEstados = document.getElementById('chartEstados');
            if (ctxEstados) {
                this.charts.estados = new Chart(ctxEstados, {
                    type: 'bar',
                    data: {
                        labels: ['RADICADA', 'EN_RUTA', 'ASIGNADA', 'VISITADA', 'ANULADA'],
                        datasets: [{
                            label: 'Solicitudes',
                            data: [
                                this.resumenEstados.RADICADA,
                                this.resumenEstados.EN_RUTA,
                                this.resumenEstados.ASIGNADA,
                                this.resumenEstados.VISITADA,
                                this.resumenEstados.ANULADA,
                            ],
                            backgroundColor: ['#0284C7', '#D97706', '#003366', '#00875A', '#64748B'],
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }

            // 2. Cumplimiento 15 Días
            this.destruirChart('cumplimiento');
            const ctxCumpl = document.getElementById('chartCumplimiento');
            if (ctxCumpl) {
                this.charts.cumplimiento = new Chart(ctxCumpl, {
                    type: 'doughnut',
                    data: {
                        labels: ['En plazo (>3 días o visitada)', 'Por vencer (<=3 días)', 'Vencidas'],
                        datasets: [{
                            data: [
                                this.cumplimiento15.en_plazo,
                                this.cumplimiento15.por_vencer_3_dias,
                                this.cumplimiento15.vencidas,
                            ],
                            backgroundColor: ['#00875A', '#D97706', '#DE350B'],
                            borderWidth: 2,
                            borderColor: '#FFFFFF',
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'bottom' } }
                    }
                });
            }

            // 3. Por Punto de Atención (8 Sedes)
            this.destruirChart('sedes');
            const ctxSedes = document.getElementById('chartSedes');
            if (ctxSedes) {
                this.charts.sedes = new Chart(ctxSedes, {
                    type: 'bar',
                    data: {
                        labels: this.porPuntoAtencion.map(s => s.nombre),
                        datasets: [{
                            label: 'Total Solicitudes',
                            data: this.porPuntoAtencion.map(s => s.total_solicitudes),
                            backgroundColor: this.porPuntoAtencion.map(s => s.es_principal ? '#D4AF37' : '#003366'),
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }

            // 4. Distribución Territorial por Comuna / Corregimiento (Top 10)
            this.destruirChart('comunas');
            const ctxComunas = document.getElementById('chartComunas');
            if (ctxComunas) {
                const top10 = this.porComuna.slice(0, 10);
                this.charts.comunas = new Chart(ctxComunas, {
                    type: 'bar',
                    data: {
                        labels: top10.map(c => c.nombre),
                        datasets: [{
                            label: 'Solicitudes',
                            data: top10.map(c => c.total),
                            backgroundColor: '#005599',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            }
        },

        asegurarMapa() {
            const container = document.getElementById('mapaAdmin');
            if (!container) return;

            if (!this.mapa) {
                this.mapa = L.map('mapaAdmin', {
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

        colorSolicitudMapa(sol) {
            if (sol.estado === 'VISITADA') return '#00875A';
            if (sol.esta_vencida && sol.estado !== 'ANULADA') return '#DE350B';
            if (sol.dias_restantes <= 3 && sol.dias_restantes >= 0) return '#D97706';
            if (sol.estado === 'EN_RUTA' || sol.estado === 'ASIGNADA') return '#005599';
            return '#0284C7';
        },

        actualizarMapaSolicitudes() {
            if (!this.markersLayer || !this.mapa) return;
            this.markersLayer.clearLayers();
            const bounds = [];

            this.mapaSolicitudes.forEach((sol) => {
                if (!sol.latitud || !sol.longitud) return;
                bounds.push([sol.latitud, sol.longitud]);
                const color = this.colorSolicitudMapa(sol);

                const icon = L.divIcon({
                    className: 'pin-admin-solicitud',
                    html: `<div style="background-color: ${color}; width: 16px; height: 16px; border-radius: 50%; border: 2px solid #ffffff; box-shadow: 0 1px 3px rgba(0,0,0,0.35);"></div>`,
                    iconSize: [16, 16],
                    iconAnchor: [8, 8]
                });

                const marker = L.marker([sol.latitud, sol.longitud], { icon: icon }).addTo(this.markersLayer);
                marker.bindPopup(`
                    <div class="text-xs p-1 min-w-[190px]">
                        <span class="font-mono font-bold text-cali-blue block">${window.CaliGIS.escaparHtml(sol.radicado_codigo)}</span>
                        <div class="font-bold text-slate-900 mt-0.5">${window.CaliGIS.escaparHtml(sol.solicitante)}</div>
                        <div class="text-slate-700">${window.CaliGIS.escaparHtml(sol.direccion)}</div>
                        <div class="text-slate-600 text-[11px]">${window.CaliGIS.escaparHtml(sol.comuna)} - ${window.CaliGIS.escaparHtml(sol.barrio)}</div>
                        <div class="mt-1.5 pt-1 border-t border-slate-200 flex justify-between items-center">
                            <span class="font-bold text-slate-800">${sol.dias_restantes} d</span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-900">${window.CaliGIS.escaparHtml(sol.estado)}</span>
                        </div>
                    </div>
                `);
            });

            if (bounds.length > 0) {
                this.mapa.fitBounds(bounds, { padding: [35, 35], maxZoom: 14 });
            }
        }
    };
}
</script>
@endpush
