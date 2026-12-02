@extends('layouts.app')

@section('title', 'Ventanilla de Radicación y Georreferenciación')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6"
     x-data="ventanillaApp()"
     x-init="initApp()"
     @keydown.escape.window="cerrarModalesPorEscape()">

    <h1 class="sr-only">Módulo de Radicación en Ventanilla</h1>

    <!-- Barra de Pestañas Superior (Mínimo 44px, ARIA tablist/tab) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-1.5 mb-6 flex flex-col sm:flex-row gap-1.5" role="tablist" aria-label="Operaciones de Ventanilla">
        <button type="button"
                role="tab"
                id="tab-radicacion"
                aria-controls="panel-radicacion"
                :aria-selected="tabActiva === 'radicacion' ? 'true' : 'false'"
                @click="cambiarTab('radicacion')"
                class="min-h-11 flex-1 px-4 py-2.5 rounded-lg text-xs font-bold transition inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400"
                :class="tabActiva === 'radicacion' ? 'bg-cali-blue text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100'">
            <i class="fa-solid fa-stamp"></i>
            <span>Radicación de Solicitudes</span>
        </button>

        <button type="button"
                role="tab"
                id="tab-entrega"
                aria-controls="panel-entrega"
                :aria-selected="tabActiva === 'entrega' ? 'true' : 'false'"
                @click="cambiarTab('entrega')"
                class="min-h-11 flex-1 px-4 py-2.5 rounded-lg text-xs font-bold transition inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400"
                :class="tabActiva === 'entrega' ? 'bg-cali-blue text-white shadow-sm' : 'text-slate-700 hover:bg-slate-100'">
            <i class="fa-solid fa-hand-holding-hand"></i>
            <span>Entrega de Hojas de Ruta</span>
            <span class="px-2 py-0.5 rounded-md text-[11px] font-mono"
                  :class="tabActiva === 'entrega' ? 'bg-white/20 text-white' : 'bg-amber-100 text-amber-900'"
                  x-text="hojasPendientes.length">0</span>
        </button>
    </div>

    <!-- Modal de Confirmación de Radicado Exitoso (Accesible con Tecla Escape) -->
    <div x-show="modalExito" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 transform scale-95"
         x-transition:enter-end="opacity-100 transform scale-100"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modalTitulo">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-md border border-slate-200" @click.outside="modalExito = false">
            <div class="text-center">
                <div class="w-14 h-14 rounded-full bg-emerald-100 text-emerald-700 mx-auto flex items-center justify-center text-2xl mb-3">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div id="modalTitulo" class="text-lg font-bold text-slate-900">Solicitud Radicada</div>
                <p class="text-xs text-slate-600 mt-1">La solicitud ha sido registrada exitosamente en el sistema.</p>

                <!-- Detalle del Radicado -->
                <div class="mt-4 p-4 bg-slate-50 rounded-lg border border-slate-200 text-left space-y-2 text-xs">
                    <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                        <span class="text-slate-600 font-semibold">Número de Radicado:</span>
                        <span class="font-mono font-bold text-sm text-cali-blue bg-blue-50 px-2 py-0.5 rounded border border-blue-200" x-text="ultimoRadicado.radicado_codigo"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600 font-medium">Solicitante:</span>
                        <span class="font-semibold text-slate-900" x-text="ultimoRadicado.solicitante"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600 font-medium">Dirección:</span>
                        <span class="font-semibold text-slate-900" x-text="ultimoRadicado.direccion"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600 font-medium">Comuna / Barrio:</span>
                        <span class="font-semibold text-slate-900"><span x-text="ultimoRadicado.comuna_corregimiento"></span> - <span x-text="ultimoRadicado.barrio"></span></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-600 font-medium">Fecha Límite:</span>
                        <span class="font-bold text-slate-800" x-text="ultimoRadicado.fecha_limite"></span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-slate-200">
                        <span class="text-slate-600 font-medium">Estado Inicial:</span>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900 border border-blue-200">RADICADA</span>
                    </div>
                </div>

                <div class="mt-5 flex space-x-3">
                    <button type="button" @click="modalExito = false"
                        class="w-full min-h-11 py-2.5 px-4 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white font-bold text-xs shadow-sm transition focus:outline-none focus:ring-2 focus:ring-amber-400">
                        <i class="fa-solid fa-plus mr-1.5"></i> Radicar Siguiente Solicitud
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Confirmación de Entrega de Hoja de Ruta (Accesible con Tecla Escape) -->
    <div x-show="modalConfirmarEntrega" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="tituloModalEntrega">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-md border border-slate-200" @click.outside="modalConfirmarEntrega = false">
            <div class="flex items-start justify-between pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h2 id="tituloModalEntrega" class="text-base font-bold text-slate-900">Confirmar Entrega de Hoja de Ruta</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Verifique la identidad del encuestador antes de entregar la carpeta física.</p>
                </div>
                <button type="button" @click="modalConfirmarEntrega = false"
                    class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-cali-blue"
                    aria-label="Cerrar modal de confirmación">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 text-xs space-y-2 mb-4">
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Código de Ruta:</span>
                    <span class="font-mono font-bold text-cali-blue" x-text="rutaParaEntregar?.codigo_ruta"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Encuestador:</span>
                    <span class="font-bold text-slate-900" x-text="rutaParaEntregar?.encuestador?.nombre || 'N/D'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Identificación:</span>
                    <span class="font-mono text-slate-800" x-text="rutaParaEntregar?.encuestador?.identificacion || 'Sin registro'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Punto de Atención:</span>
                    <span class="font-semibold text-slate-900" x-text="rutaParaEntregar?.punto_atencion?.nombre || 'N/D'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Encuestas incluidas:</span>
                    <span class="font-bold text-emerald-800" x-text="(rutaParaEntregar?.total_encuestas || 20) + ' encuestas'"></span>
                </div>
            </div>

            <div x-show="errorEntrega" x-cloak class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 text-xs font-semibold" role="alert">
                <span x-text="errorEntrega"></span>
            </div>

            <div class="mb-4">
                <label for="observacionesEntregaInput" class="block text-xs font-bold text-slate-800 mb-1">
                    Observaciones de entrega (opcional)
                </label>
                <textarea id="observacionesEntregaInput" x-model="observacionesEntrega" rows="2"
                    class="w-full text-xs rounded-lg border border-slate-300 px-3 py-2 text-slate-900 placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-cali-blue"
                    placeholder="Ej. Carpeta entregada completa con listados y plano..."></textarea>
            </div>

            <div class="flex flex-col sm:flex-row gap-2 justify-end">
                <button type="button" @click="modalConfirmarEntrega = false"
                    class="min-h-11 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    Cancelar
                </button>
                <button type="button" @click="confirmarEntregaRuta()" :disabled="entregandoRuta"
                    class="min-h-11 px-5 py-2 rounded-lg bg-cali-green hover:bg-emerald-800 text-white text-xs font-bold disabled:opacity-50 inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
                    <span x-show="!entregandoRuta"><i class="fa-solid fa-check mr-1.5"></i>Confirmar Entrega</span>
                    <span x-show="entregandoRuta" x-cloak><i class="fa-solid fa-spinner fa-spin mr-1.5"></i>Registrando...</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Comprobante de Entrega en Pantalla (Accesible con Escape e Imprimible) -->
    <div x-show="modalComprobante" x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true"
         aria-labelledby="tituloComprobante">
        <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-md border border-slate-200" @click.outside="modalComprobante = false">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                <div class="flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <div>
                        <h2 id="tituloComprobante" class="text-base font-bold text-slate-900">Comprobante de Entrega en Ventanilla</h2>
                        <p class="text-xs text-slate-600">Alcaldía Distrital de Santiago de Cali</p>
                    </div>
                </div>
                <button type="button" @click="modalComprobante = false"
                    class="min-h-11 min-w-11 px-3 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-cali-blue"
                    aria-label="Cerrar comprobante">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-4 rounded-lg bg-slate-50 border border-slate-200 text-xs space-y-2.5">
                <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                    <span class="text-slate-600 font-semibold">Código de Hoja de Ruta:</span>
                    <span class="font-mono font-bold text-sm text-cali-blue" x-text="comprobanteEntrega?.codigo_ruta"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Fecha y Hora Real:</span>
                    <span class="font-mono font-bold text-slate-900" x-text="comprobanteEntrega?.fecha_entrega_real"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Funcionario Ventanilla:</span>
                    <span class="font-semibold text-slate-900" x-text="comprobanteEntrega?.entregado_por"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Encuestador Receptor:</span>
                    <span class="font-semibold text-slate-900" x-text="comprobanteEntrega?.encuestador"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Cédula Encuestador:</span>
                    <span class="font-mono text-slate-800" x-text="comprobanteEntrega?.encuestador_identificacion || 'N/D'"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Punto de Atención (Sede):</span>
                    <span class="font-semibold text-slate-900" x-text="comprobanteEntrega?.sede"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-600 font-semibold">Cantidad de Encuestas:</span>
                    <span class="font-bold text-emerald-800" x-text="(comprobanteEntrega?.total_encuestas || 20) + ' encuestas'"></span>
                </div>
                <div x-show="comprobanteEntrega?.observaciones_entrega" class="pt-2 border-t border-slate-200">
                    <span class="text-slate-600 font-semibold block mb-0.5">Observaciones:</span>
                    <p class="text-slate-800" x-text="comprobanteEntrega?.observaciones_entrega"></p>
                </div>
            </div>

            <div class="mt-5 flex flex-col sm:flex-row gap-2 justify-end">
                <button type="button" onclick="window.print()"
                    class="min-h-11 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-900 border border-slate-300 text-xs font-bold inline-flex items-center justify-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <i class="fa-solid fa-print"></i>
                    <span>Imprimir Comprobante</span>
                </button>
                <button type="button" @click="modalComprobante = false"
                    class="min-h-11 px-5 py-2 rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold focus:outline-none focus:ring-2 focus:ring-amber-400">
                    Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- PESTAÑA 1: RADICACIÓN DE SOLICITUDES                                  -->
    <!-- ===================================================================== -->
    <section id="panel-radicacion" role="tabpanel" aria-labelledby="tab-radicacion" x-show="tabActiva === 'radicacion'">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Columna Izquierda: Formulario de Radicación -->
            <div class="lg:col-span-5 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-100">
                    <span class="text-sm font-semibold text-slate-800">Datos de la solicitud</span>
                </div>

                <!-- Alertas de Error en Formulario -->
                <div x-show="errorMessage" x-cloak class="p-3 mb-4 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 text-xs" role="alert">
                    <div class="font-bold flex items-center space-x-1.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-700"></i>
                        <span>Verifique los campos requeridos</span>
                    </div>
                    <p x-text="errorMessage" class="mt-1 font-medium"></p>
                </div>

                <form @submit.prevent="guardarSolicitud()" class="space-y-4">

                    <!-- Nombres y Apellidos -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="campoNombres" class="block text-xs font-bold text-slate-800 mb-1">
                                Nombres Solicitante *
                            </label>
                            <input id="campoNombres" type="text" x-model="form.nombres_solicitante" required
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-cali-blue focus:border-cali-blue transition placeholder-slate-600 text-slate-900"
                                placeholder="Ej. Juan Carlos">
                        </div>
                        <div>
                            <label for="campoApellidos" class="block text-xs font-bold text-slate-800 mb-1">
                                Apellidos Solicitante *
                            </label>
                            <input id="campoApellidos" type="text" x-model="form.apellidos_solicitante" required
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-cali-blue focus:border-cali-blue transition placeholder-slate-600 text-slate-900"
                                placeholder="Ej. Restrepo Osorio">
                        </div>
                    </div>

                    <!-- Celular y Punto de Atención -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="campoCelular" class="block text-xs font-bold text-slate-800 mb-1">
                                Celular de Contacto *
                            </label>
                            <input id="campoCelular" type="tel" x-model="form.celular" required pattern="[0-9]{7,15}"
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-cali-blue focus:border-cali-blue transition placeholder-slate-600 text-slate-900 font-mono"
                                placeholder="Ej. 3151234567">
                        </div>
                        <div>
                            <label for="campoPunto" class="block text-xs font-bold text-slate-800 mb-1">
                                Punto de Atención (Sede)
                            </label>
                            <input id="campoPunto" type="text" readonly aria-readonly="true"
                                value="{{ ($puntoAtencionPredeterminado->nombre ?? 'Oficina Central') . (($puntoAtencionPredeterminado->es_principal ?? false) ? ' (Principal)' : '') }}"
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 bg-slate-100 text-slate-800 font-semibold cursor-not-allowed focus:outline-none">
                        </div>
                    </div>

                    <div>
                        <label for="campoDireccion" class="flex text-xs font-bold text-slate-800 mb-1 items-center justify-between">
                            <span>Dirección del solicitante *</span>
                            <span x-show="buscandoDireccion" x-cloak class="text-[11px] text-cali-blue font-semibold">
                                <i class="fa-solid fa-spinner fa-spin mr-1"></i> Verificando en Cali...
                            </span>
                        </label>
                        <div class="flex space-x-2">
                            <input id="campoDireccion" type="text" x-model="form.direccion"
                                @input="validarDireccion()"
                                @input.debounce.700ms="detectarComunaYUbicar(false)"
                                @blur="if (!form.comuna_corregimiento_id && form.direccion.trim().length >= 5) detectarComunaYUbicar(false)"
                                required
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 focus:outline-none focus:ring-2 focus:ring-cali-blue focus:border-cali-blue transition placeholder-slate-600 text-slate-900"
                                placeholder="Ej. Calle 13B # 85-10 Pasoancho / Km 12 Vía Vorágine">
                            <button type="button" @click="detectarComunaYUbicar(true)" title="Verificar dirección y asignar comuna en Cali"
                                class="min-h-11 px-3.5 py-2 bg-cali-blue hover:bg-cali-darkblue text-white text-xs font-bold rounded-lg transition flex items-center space-x-1.5 shrink-0 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <i class="fa-solid fa-magnifying-glass-location"></i>
                                <span class="hidden sm:inline">Ubicar</span>
                            </button>
                        </div>

                        <div x-show="errorDireccion" x-cloak class="mt-1.5 p-2 rounded-md bg-rose-50 border border-rose-200 text-[11px] text-rose-800 font-medium flex items-center space-x-1.5">
                            <i class="fa-solid fa-triangle-exclamation text-rose-600 shrink-0"></i>
                            <span x-text="errorDireccion"></span>
                        </div>

                        <div x-show="direccionVerificada && !errorDireccion" x-cloak class="mt-1 text-[11px] text-emerald-700 font-semibold flex items-center space-x-1">
                            <i class="fa-solid fa-circle-check"></i>
                            <span>Dirección verificada y comuna asignada en Cali</span>
                        </div>
                    </div>

                    <!-- Territorio: Comuna automática (no editable) y Barrio -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-lg border border-slate-200">
                        <div>
                            <label for="campoComuna" class="block text-xs font-bold text-slate-900 mb-1">
                                Comuna o Corregimiento *
                            </label>
                            <select id="campoComuna" x-model="form.comuna_corregimiento_id" disabled aria-readonly="true"
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 bg-slate-100 text-slate-800 cursor-not-allowed">
                                <option value="">-- Se asigna según la dirección --</option>
                                <optgroup label="Zona urbana">
                                    <template x-for="c in comunasUrbanas" :key="c.id">
                                        <option :value="String(c.id)" x-text="c.nombre"></option>
                                    </template>
                                </optgroup>
                                <optgroup label="Zona rural">
                                    <template x-for="corr in corregimientosRurales" :key="corr.id">
                                        <option :value="String(corr.id)" x-text="corr.nombre"></option>
                                    </template>
                                </optgroup>
                            </select>
                            <p class="mt-1 text-[11px] text-slate-600">Se selecciona automáticamente según la dirección.</p>
                        </div>

                        <div>
                            <label for="campoBarrio" class="flex text-xs font-bold text-slate-900 mb-1 items-center justify-between">
                                <span>Barrio o Vereda *</span>
                                <span x-show="cargandoBarrios" x-cloak class="text-[11px] text-cali-blue font-semibold">
                                    <i class="fa-solid fa-spinner fa-spin mr-1"></i> Cargando...
                                </span>
                            </label>
                            <select id="campoBarrio" x-model="form.barrio_id" :disabled="!form.comuna_corregimiento_id || cargandoBarrios" required
                                class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2.5 bg-white focus:outline-none focus:ring-2 focus:ring-cali-blue focus:border-cali-blue transition disabled:bg-slate-100 disabled:text-slate-600 text-slate-900">
                                <option value="">-- Seleccione barrio/vereda --</option>
                                <template x-for="b in barriosDisponibles" :key="b.id">
                                    <option :value="String(b.id)" x-text="b.nombre + ' (' + b.tipo + ')'"></option>
                                </template>
                            </select>

                            <div x-show="errorBarrios" x-cloak class="mt-1 text-[11px] text-rose-700 flex items-center justify-between">
                                <span>Error cargando barrios.</span>
                                <button type="button" @click="cargarBarrios()" class="text-cali-blue font-bold underline hover:text-cali-darkblue">Reintentar</button>
                            </div>
                        </div>
                    </div>

                    <!-- Observaciones -->
                    <div>
                        <label for="campoObservaciones" class="block text-xs font-bold text-slate-800 mb-1">
                            Observaciones (opcional)
                        </label>
                        <textarea id="campoObservaciones" x-model="form.observaciones" rows="2"
                            class="w-full text-xs rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-cali-blue focus:border-cali-blue transition placeholder-slate-600 text-slate-900"
                            placeholder="Detalles de acceso, referencias físicas o condición de vulnerabilidad..."></textarea>
                    </div>

                    <!-- Botón de Envío accesible (Mínimo 44px) -->
                    <div class="pt-2">
                        <button type="submit" :disabled="guardando || !tieneCoordenadas || !form.comuna_corregimiento_id || !form.barrio_id"
                            class="w-full min-h-11 py-3 px-4 rounded-lg font-bold text-xs text-white bg-emerald-700 hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-amber-400 focus:ring-offset-2 shadow-sm transition disabled:bg-slate-300 disabled:text-slate-700 disabled:cursor-not-allowed flex items-center justify-center space-x-2">
                            <span x-show="!guardando" class="flex items-center">
                                <i class="fa-solid fa-stamp mr-2 text-sm"></i>
                                Radicar Solicitud
                            </span>
                            <span x-show="guardando" x-cloak class="flex items-center">
                                <i class="fa-solid fa-spinner fa-spin mr-2"></i> Guardando solicitud...
                            </span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Columna Derecha: Mapa Interactivo Leaflet + Solicitudes del día -->
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 mb-3 border-b border-slate-100 gap-2">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-map-location-dot text-cali-blue text-base"></i>
                            <span class="text-sm font-semibold text-slate-800">Mapa de Cali (8 Sedes Oficiales y Predio)</span>
                        </div>

                        <div class="flex items-center space-x-2">
                            <button type="button" @click="centrarEnCali()" title="Centrar mapa en la ciudad"
                                class="min-h-11 px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 transition flex items-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                                <i class="fa-solid fa-crosshairs text-slate-600"></i>
                                <span class="hidden sm:inline">Centrar ciudad</span>
                            </button>
                            <button type="button" @click="centrarEnSede()" title="Centrar mapa en mi sede"
                                class="min-h-11 px-3 py-1.5 text-xs font-semibold rounded-lg bg-cali-blue hover:bg-cali-darkblue text-white transition flex items-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <i class="fa-solid fa-building"></i>
                                <span class="hidden sm:inline">Mi Sede</span>
                            </button>
                        </div>
                    </div>

                    <!-- Convenciones del mapa -->
                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700 mb-3 bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                        <span class="font-bold text-slate-900">Convenciones:</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-amber-500 mr-1.5 border border-white shadow-sm"></span>Sede Principal (Comuna 17)</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-cali-blue mr-1.5 border border-white shadow-sm"></span>CALIs Zonales (7 sedes)</span>
                        <span class="inline-flex items-center"><span class="w-3 h-3 rounded-full bg-rose-600 mr-1.5 border border-white shadow-sm"></span>Ubicación seleccionada</span>
                    </div>

                    <div x-show="errorUbicacion" x-cloak class="mb-3 p-2.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 text-xs flex items-center space-x-2" role="alert">
                        <i class="fa-solid fa-circle-xmark text-rose-700 text-base shrink-0"></i>
                        <span x-text="errorUbicacion" class="font-semibold"></span>
                    </div>

                    <div id="mapaVentanilla" class="w-full h-[460px] rounded-lg border border-slate-300 shadow-inner z-10" style="height: 460px; min-height: 400px;" aria-label="Mapa interactivo de radicación"></div>
                </div>

                <!-- Tabla de Solicitudes Radicadas Recientemente -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-2">
                            <i class="fa-solid fa-list-check text-cali-blue"></i>
                            <span class="text-xs font-semibold text-slate-700">Solicitudes del día</span>
                        </div>
                        <span class="text-xs font-bold text-cali-blue bg-blue-50 px-2.5 py-0.5 rounded-md border border-blue-200"
                              x-text="solicitudesRecientes.length + ' registradas'"></span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-slate-700">
                            <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200">
                                <tr>
                                    <th class="py-2.5 px-3">Radicado</th>
                                    <th class="py-2.5 px-3">Solicitante</th>
                                    <th class="py-2.5 px-3">Comuna / Barrio</th>
                                    <th class="py-2.5 px-3">Dirección</th>
                                    <th class="py-2.5 px-3">Fecha Límite</th>
                                    <th class="py-2.5 px-3 text-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="item in solicitudesRecientes" :key="item.id">
                                    <tr class="hover:bg-slate-50 transition">
                                        <td class="py-2.5 px-3 font-mono font-bold text-cali-blue" x-text="item.radicado_codigo"></td>
                                        <td class="py-2.5 px-3 font-semibold text-slate-900" x-text="item.nombres_solicitante + ' ' + item.apellidos_solicitante"></td>
                                        <td class="py-2.5 px-3">
                                            <span x-text="item.comuna_corregimiento ? item.comuna_corregimiento.nombre : 'Comuna ' + item.comuna_corregimiento_id"></span>
                                            <span class="text-slate-600">/</span>
                                            <span class="text-slate-800 font-medium" x-text="item.barrio ? item.barrio.nombre : ''"></span>
                                        </td>
                                        <td class="py-2.5 px-3 truncate max-w-37.5" :title="item.direccion" x-text="item.direccion"></td>
                                        <td class="py-2.5 px-3 font-semibold text-rose-700">
                                            <span x-text="item.fecha_limite ? item.fecha_limite.substring(0, 10) : '+15 días'"></span>
                                        </td>
                                        <td class="py-2.5 px-3 text-center">
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900 border border-blue-200" x-text="item.estado"></span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="solicitudesRecientes.length === 0">
                                    <td colspan="6" class="text-center py-5 text-slate-600 text-xs">
                                        No hay solicitudes radicadas aún en esta sesión.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ===================================================================== -->
    <!-- PESTAÑA 2: ENTREGA DE HOJAS DE RUTA A ENCUESTADORES                   -->
    <!-- ===================================================================== -->
    <section id="panel-entrega" role="tabpanel" aria-labelledby="tab-entrega" x-show="tabActiva === 'entrega'" x-cloak>

        <!-- Filtros de Sede -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 mb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        @click="filtroEntrega.solo_mi_sede = true; filtroEntrega.punto_atencion_id = ''; cargarHojasEntrega()"
                        class="min-h-11 px-4 py-2 rounded-lg text-xs font-bold border transition focus:outline-none focus:ring-2 focus:ring-cali-blue"
                        :class="filtroEntrega.solo_mi_sede && !filtroEntrega.punto_atencion_id ? 'bg-cali-blue text-white border-cali-blue' : 'bg-slate-50 text-slate-800 border-slate-300 hover:bg-slate-100'">
                    Solo mi sede
                </button>
                <button type="button"
                        @click="filtroEntrega.solo_mi_sede = false; filtroEntrega.punto_atencion_id = ''; cargarHojasEntrega()"
                        class="min-h-11 px-4 py-2 rounded-lg text-xs font-bold border transition focus:outline-none focus:ring-2 focus:ring-cali-blue"
                        :class="!filtroEntrega.solo_mi_sede && !filtroEntrega.punto_atencion_id ? 'bg-cali-blue text-white border-cali-blue' : 'bg-slate-50 text-slate-800 border-slate-300 hover:bg-slate-100'">
                    Todas las sedes
                </button>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-end gap-2 flex-1 md:max-w-md">
                <div class="flex-1">
                    <label for="filtroEntregaSede" class="block text-xs font-bold text-slate-800 mb-1">Filtrar por Punto de Atención</label>
                    <select id="filtroEntregaSede" x-model="filtroEntrega.punto_atencion_id" @change="filtroEntrega.solo_mi_sede = false; cargarHojasEntrega()"
                        class="w-full min-h-11 text-xs rounded-lg border border-slate-300 px-3 py-2 bg-slate-50 text-slate-900 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                        <option value="">-- Todas las sedes --</option>
                        @foreach($puntosAtencion as $pto)
                            <option value="{{ $pto->id }}">{{ $pto->nombre }} {{ $pto->es_principal ? '(Principal)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="button" @click="cargarHojasEntrega()" :disabled="cargandoHojasEntrega"
                    class="min-h-11 px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300 text-xs font-bold inline-flex items-center justify-center space-x-1.5 focus:outline-none focus:ring-2 focus:ring-cali-blue">
                    <i class="fa-solid fa-rotate" :class="cargandoHojasEntrega ? 'fa-spin' : ''"></i>
                    <span>Actualizar</span>
                </button>
            </div>
        </div>

        <!-- Estado Error Carga Hojas de Ruta -->
        <div x-show="errorHojasEntrega" x-cloak class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-300 text-rose-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3" role="alert">
            <div class="flex items-center space-x-2 text-xs font-semibold">
                <i class="fa-solid fa-circle-exclamation text-rose-700 text-base"></i>
                <span x-text="errorHojasEntrega"></span>
            </div>
            <button type="button" @click="cargarHojasEntrega()"
                class="min-h-11 px-4 py-2 rounded-lg bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold">
                Reintentar
            </button>
        </div>

        <!-- Estado Cargando -->
        <div x-show="cargandoHojasEntrega" class="bg-white rounded-xl border border-slate-200 p-10 text-center text-xs text-slate-700 font-semibold mb-6">
            <i class="fa-solid fa-spinner fa-spin text-cali-blue text-xl mb-2 block"></i>
            Consultando hojas de ruta programadas para entrega...
        </div>

        <!-- Hojas de Ruta Pendientes de Entrega -->
        <div x-show="!cargandoHojasEntrega && !errorHojasEntrega" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 mb-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 mb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Hojas de Ruta Pendientes de Entrega</h2>
                    <p class="text-xs text-slate-600">Paquetes de 20 encuestas listos en ventanilla para entrega al encuestador.</p>
                </div>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300"
                      x-text="hojasPendientes.length + ' pendientes'"></span>
            </div>

            <div x-show="hojasPendientes.length === 0" class="text-center py-8 text-xs text-slate-600">
                <i class="fa-solid fa-inbox text-3xl mb-2 text-slate-600 block"></i>
                No hay hojas de ruta pendientes de entrega para el filtro seleccionado.
            </div>

            <div x-show="hojasPendientes.length > 0" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <template x-for="hr in hojasPendientes" :key="hr.id">
                    <article class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <div>
                                    <span class="font-mono font-bold text-sm text-cali-blue block" x-text="hr.codigo_ruta"></span>
                                    <span class="text-[11px] font-semibold text-slate-600" x-text="hr.estado"></span>
                                </div>
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-blue-100 text-blue-900 border border-blue-200"
                                      x-text="(hr.total_encuestas || 20) + ' encuestas'"></span>
                            </div>

                            <div class="space-y-1.5 text-xs text-slate-700">
                                <div>
                                    <span class="font-bold text-slate-800">Encuestador:</span>
                                    <span class="font-semibold text-slate-900" x-text="hr.encuestador ? hr.encuestador.nombre : 'N/D'"></span>
                                    <span class="font-mono text-slate-600" x-text="hr.encuestador?.identificacion ? ('(CC ' + hr.encuestador.identificacion + ')') : ''"></span>
                                </div>
                                <div>
                                    <span class="font-bold text-slate-800">Punto de atención:</span>
                                    <span x-text="hr.punto_atencion ? hr.punto_atencion.nombre : 'N/D'"></span>
                                </div>
                                <div class="flex flex-wrap gap-x-4 gap-y-1">
                                    <span>
                                        <strong class="text-slate-800">Entrega programada:</strong>
                                        <span class="font-mono" x-text="formatearFecha(hr.fecha_entrega_programada)"></span>
                                    </span>
                                    <span>
                                        <strong class="text-slate-800">Zona:</strong>
                                        <span x-text="hr.zona"></span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 flex justify-end">
                            <button type="button" @click="abrirModalEntrega(hr)"
                                class="w-full sm:w-auto min-h-11 px-4 py-2 rounded-lg bg-cali-green hover:bg-emerald-800 text-white text-xs font-bold inline-flex items-center justify-center space-x-2 focus:outline-none focus:ring-2 focus:ring-amber-400">
                                <i class="fa-solid fa-handshake"></i>
                                <span>Confirmar Entrega</span>
                            </button>
                        </div>
                    </article>
                </template>
            </div>
        </div>

        <!-- Historial de Hojas de Ruta Entregadas -->
        <div x-show="!cargandoHojasEntrega && !errorHojasEntrega" class="bg-white rounded-xl shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                <h2 class="text-base font-bold text-slate-900">Historial de Hojas de Ruta Entregadas</h2>
                <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-emerald-100 text-emerald-900 border border-emerald-300"
                      x-text="hojasEntregadas.length + ' entregadas'"></span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700" aria-label="Historial de hojas de ruta entregadas">
                    <thead class="bg-slate-100 text-slate-800 font-bold border-b border-slate-200 uppercase text-[11px]">
                        <tr>
                            <th class="py-3 px-3">Código Ruta</th>
                            <th class="py-3 px-3">Encuestador</th>
                            <th class="py-3 px-3">Sede</th>
                            <th class="py-3 px-3">Fecha Entrega Real</th>
                            <th class="py-3 px-3">Entregado Por</th>
                            <th class="py-3 px-3 text-center">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <template x-for="hr in hojasEntregadas" :key="hr.id">
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-3 font-mono font-bold text-cali-blue" x-text="hr.codigo_ruta"></td>
                                <td class="py-2.5 px-3 font-semibold text-slate-900" x-text="hr.encuestador ? hr.encuestador.nombre : 'N/D'"></td>
                                <td class="py-2.5 px-3" x-text="hr.punto_atencion ? hr.punto_atencion.nombre : 'N/D'"></td>
                                <td class="py-2.5 px-3 font-mono" x-text="formatearFechaHora(hr.fecha_entrega_real)"></td>
                                <td class="py-2.5 px-3" x-text="hr.entregado_por_ventanilla ? hr.entregado_por_ventanilla.nombre : 'N/D'"></td>
                                <td class="py-2.5 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-emerald-100 text-emerald-900 border border-emerald-300" x-text="hr.estado"></span>
                                </td>
                            </tr>
                        </template>
                        <tr x-show="hojasEntregadas.length === 0">
                            <td colspan="6" class="text-center py-6 text-slate-600">
                                No hay entregas registradas recientemente para el filtro actual.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function ventanillaApp() {
    return {
        tabActiva: 'radicacion',

        // Datos del formulario de radicación
        form: {
            nombres_solicitante: '',
            apellidos_solicitante: '',
            celular: '',
            direccion: '',
            comuna_corregimiento_id: '',
            barrio_id: '',
            latitud: {{ $puntoAtencionPredeterminado->latitud ?? 3.37652400 }},
            longitud: {{ $puntoAtencionPredeterminado->longitud ?? -76.53671200 }},
            punto_atencion_id: {{ $puntoAtencionPredeterminado->id ?? 1 }},
            observaciones: '',
        },

        // Catálogos Territoriales
        comunas: @json($comunas),
        barriosCatalogo: @json($barriosCatalogo),
        puntosAtencion: @json($puntosAtencion),
        barriosDisponibles: [],
        solicitudesRecientes: @json($solicitudesHoy),

        // Estado UI Radicación
        cargandoBarrios: false,
        errorBarrios: false,
        guardando: false,
        errorMessage: null,
        modalExito: false,
        ultimoRadicado: {},
        errorUbicacion: null,
        errorDireccion: null,
        buscandoDireccion: false,
        direccionVerificada: false,

        // Leaflet Mapa
        map: null,
        predioMarker: null,
        sedeActualLat: {{ $puntoAtencionPredeterminado->latitud ?? 3.37652400 }},
        sedeActualLng: {{ $puntoAtencionPredeterminado->longitud ?? -76.53671200 }},

        // Estado UI Entrega de Hojas de Ruta
        filtroEntrega: {
            solo_mi_sede: true,
            punto_atencion_id: '',
        },
        hojasPendientes: [],
        hojasEntregadas: [],
        cargandoHojasEntrega: false,
        errorHojasEntrega: null,
        entregaCargadaInicialmente: false,

        modalConfirmarEntrega: false,
        rutaParaEntregar: null,
        observacionesEntrega: '',
        entregandoRuta: false,
        errorEntrega: null,

        modalComprobante: false,
        comprobanteEntrega: null,
        municipiosAjenos: @json(\App\Http\Controllers\VentanillaController::MUNICIPIOS_AJENOS),

        get comunasUrbanas() {
            return this.comunas.filter(c => c.tipo === 'COMUNA');
        },

        get corregimientosRurales() {
            return this.comunas.filter(c => c.tipo === 'CORREGIMIENTO');
        },

        cerrarModalesPorEscape() {
            if (this.modalComprobante) {
                this.modalComprobante = false;
            } else if (this.modalConfirmarEntrega) {
                this.modalConfirmarEntrega = false;
            } else if (this.modalExito) {
                this.modalExito = false;
            }
        },

        cambiarTab(tab) {
            this.tabActiva = tab;
            if (tab === 'radicacion') {
                setTimeout(() => {
                    if (this.map) {
                        this.map.invalidateSize();
                    }
                }, 150);
            } else if (tab === 'entrega' && !this.entregaCargadaInicialmente) {
                this.cargarHojasEntrega();
            }
        },

        esCoordenadaEnCali(lat, lng) {
            return window.CaliGIS.esCoordenadaEnCali(lat, lng);
        },

        get tieneCoordenadas() {
            return this.form.latitud && this.form.longitud && this.esCoordenadaEnCali(this.form.latitud, this.form.longitud);
        },

        validarDireccion() {
            const dir = (this.form.direccion || '').trim();
            if (!dir || dir.length < 5) {
                this.errorDireccion = 'La dirección debe tener al menos 5 caracteres.';
                return false;
            }

            const dirLower = dir.toLowerCase();
            for (const ciudad of this.municipiosAjenos) {
                const regex = new RegExp('\\b' + ciudad + '\\b', 'i');
                if (regex.test(dirLower)) {
                    this.errorDireccion = 'La dirección ingresada hace referencia a otro municipio (' + ciudad.toUpperCase() + ') fuera de Santiago de Cali.';
                    return false;
                }
            }

            const patronUrbano = /\b(calle|carrera|cra|cll|cl|cr|avenida|av|diagonal|diag|dg|transversal|trans|tv|autopista|circunvalar|callejon|callejón|pasaje|manzana|mz)\b\.?\s+[0-9a-z#\-\s\.]+/i;
            const patronRural = /\b(km|kilometro|kilómetro|vereda|corregimiento|sector|finca|lote|parcela|parcelacion|parcelación|hacienda|hda|callejon|callejón|via|vía)\b\.?\s+[0-9a-z#\-\s\.]+/i;

            if (!patronUrbano.test(dir) && !patronRural.test(dir)) {
                this.errorDireccion = 'La dirección no corresponde a una nomenclatura válida de Cali (use Calle, Carrera, Avenida, Diagonal, Transversal, Km, Vereda con su respectivo número).';
                return false;
            }

            this.errorDireccion = null;
            return true;
        },

        async verificarMunicipioOSM(lat, lng) {
            try {
                const res = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json&addressdetails=1`);
                const data = await res.json();
                if (data && data.address) {
                    const addr = data.address;
                    const mun = (addr.town || addr.city || addr.municipality || addr.county || '').toLowerCase();
                    for (const ajeno of this.municipiosAjenos) {
                        if (mun.includes(ajeno)) {
                            this.errorUbicacion = `La ubicación seleccionada pertenece al municipio de ${addr.town || addr.city || ajeno.toUpperCase()} y no a Santiago de Cali.`;
                            this.form.latitud = null;
                            this.form.longitud = null;
                            if (this.predioMarker) {
                                this.map.removeLayer(this.predioMarker);
                                this.predioMarker = null;
                            }
                            return false;
                        }
                    }
                }
            } catch (e) {
                // Si la red externa no responde, el filtro geométrico local garantiza el perímetro
            }
            return true;
        },

        normalizarTexto(txt) {
            return (txt || '')
                .toString()
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toLowerCase()
                .replace(/[^a-z0-9\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        },

        inferirTerritorioDesdeTexto(texto) {
            const norm = this.normalizarTexto(texto);
            if (!norm) return null;

            const listaComunas = Array.isArray(this.comunas) ? this.comunas : Object.values(this.comunas || {}).flat();

            const matchComuna = norm.match(/\bcomuna\s*(?:no|n|numero)?\s*(\d{1,2})\b/);
            if (matchComuna) {
                const num = parseInt(matchComuna[1], 10);
                const comuna = listaComunas.find(c => Number(c.numero) === num && (!c.tipo || String(c.tipo).toUpperCase() === 'COMUNA'));
                if (comuna) {
                    return { comunaId: String(comuna.id), barrioId: null };
                }
            }

            const corregimientos = listaComunas
                .filter(c => String(c.tipo || '').toUpperCase() === 'CORREGIMIENTO')
                .sort((a, b) => (b.nombre || '').length - (a.nombre || '').length);

            for (const corr of corregimientos) {
                const corrNorm = this.normalizarTexto(corr.nombre);
                if (corrNorm && new RegExp(`(?:^|\\s)${corrNorm}(?:$|\\s)`).test(norm)) {
                    return { comunaId: String(corr.id), barrioId: null };
                }
            }

            const barriosOrdenados = [...(this.barriosCatalogo || [])]
                .sort((a, b) => (b.nombre || '').length - (a.nombre || '').length);

            for (const b of barriosOrdenados) {
                const bNorm = this.normalizarTexto(b.nombre);
                if (bNorm.length >= 4 && new RegExp(`(?:^|\\s)${bNorm}(?:$|\\s)`).test(norm)) {
                    return { comunaId: String(b.comuna_corregimiento_id), barrioId: String(b.id) };
                }
            }

            return null;
        },

        inferirTerritorioPorCoordenadas(lat, lng) {
            const latNum = parseFloat(lat);
            const lngNum = parseFloat(lng);
            if (isNaN(latNum) || isNaN(lngNum) || !this.barriosCatalogo || this.barriosCatalogo.length === 0) {
                return null;
            }

            let mejor = null;
            let menorDist = Infinity;

            for (const b of this.barriosCatalogo) {
                const bLat = parseFloat(b.latitud_referencia);
                const bLng = parseFloat(b.longitud_referencia);
                if (isNaN(bLat) || isNaN(bLng)) continue;
                const d = Math.pow(latNum - bLat, 2) + Math.pow(lngNum - bLng, 2);
                if (d < menorDist) {
                    menorDist = d;
                    mejor = b;
                }
            }

            return mejor ? { comunaId: String(mejor.comuna_corregimiento_id), barrioId: String(mejor.id) } : null;
        },

        aplicarComunaDetectada(territorio, moverMapa = true) {
            if (!territorio || !territorio.comunaId) return;
            this.form.comuna_corregimiento_id = String(territorio.comunaId);
            this.cargarBarrios(territorio.barrioId ? String(territorio.barrioId) : null, moverMapa);
        },

        async detectarComunaYUbicar(esExplicito = true) {
            if (!this.validarDireccion()) return;

            this.direccionVerificada = false;
            const matchLocal = this.inferirTerritorioDesdeTexto(this.form.direccion);
            if (matchLocal) {
                this.aplicarComunaDetectada(matchLocal, true);
            }

            if (!esExplicito && (this.form.direccion || '').trim().length < 5) {
                return;
            }

            this.buscandoDireccion = true;
            this.errorUbicacion = null;

            try {
                const query = encodeURIComponent(this.form.direccion + ', Cali, Valle del Cauca, Colombia');
                const res = await fetch(`https://nominatim.openstreetmap.org/search?q=${query}&format=json&limit=3&addressdetails=1&viewbox=-76.65,3.53,-76.465,3.30&bounded=1`);
                const data = await res.json();

                if (data && data.length > 0) {
                    let itemValido = null;

                    for (const item of data) {
                        const addr = item.address || {};
                        const munDetectado = (addr.town || addr.city || addr.municipality || addr.county || '').toLowerCase();
                        const esAjeno = this.municipiosAjenos.some(m => munDetectado.includes(m));

                        const lat = parseFloat(parseFloat(item.lat).toFixed(8));
                        const lng = parseFloat(parseFloat(item.lon).toFixed(8));

                        if (!esAjeno && this.esCoordenadaEnCali(lat, lng)) {
                            itemValido = { lat, lng, item };
                            break;
                        }
                    }

                    if (itemValido) {
                        this.form.latitud = itemValido.lat;
                        this.form.longitud = itemValido.lng;
                        this.actualizarMarcadorPredio(itemValido.lat, itemValido.lng);
                        this.map.setView([itemValido.lat, itemValido.lng], 16);
                        this.direccionVerificada = true;
                        this.errorUbicacion = null;
                        this.errorDireccion = null;

                        const addr = itemValido.item.address || {};
                        const textoGeo = [
                            addr.suburb, addr.neighbourhood, addr.quarter,
                            addr.city_district, addr.village, addr.hamlet,
                            itemValido.item.display_name
                        ].filter(Boolean).join(' ');

                        const territorio = matchLocal
                            || this.inferirTerritorioDesdeTexto(textoGeo)
                            || this.inferirTerritorioPorCoordenadas(itemValido.lat, itemValido.lng);

                        if (territorio) {
                            this.aplicarComunaDetectada(territorio, false);
                        }
                    } else {
                        this.direccionVerificada = false;
                        this.errorUbicacion = 'La dirección se localizó fuera del perímetro de Santiago de Cali (municipio vecino no permitido).';
                        this.errorDireccion = 'La dirección no pertenece al perímetro urbano ni rural de Santiago de Cali.';
                    }
                } else {
                    if (!matchLocal && !this.form.comuna_corregimiento_id) {
                        const respaldo = this.inferirTerritorioPorCoordenadas(this.form.latitud, this.form.longitud);
                        if (respaldo) {
                            this.aplicarComunaDetectada(respaldo, false);
                        }
                    }
                    if (esExplicito) {
                        this.direccionVerificada = false;
                        this.errorDireccion = 'No se encontró la dirección exacta en el mapa de Cali. Puede ajustar el punto directamente en el mapa de Cali.';
                    }
                }
            } catch (err) {
                this.direccionVerificada = true;
                if (!matchLocal && !this.form.comuna_corregimiento_id) {
                    const respaldo = this.inferirTerritorioPorCoordenadas(this.form.latitud, this.form.longitud);
                    if (respaldo) {
                        this.aplicarComunaDetectada(respaldo, false);
                    }
                }
            } finally {
                this.buscandoDireccion = false;
            }
        },

        initApp() {
            this.initMap();
            this.cargarHojasEntrega();
        },

        initMap() {
            const boundsCali = window.CaliGIS.getBoundsCali();

            this.map = L.map('mapaVentanilla', {
                maxBounds: boundsCali,
                maxBoundsViscosity: 1.0,
                minZoom: 11
            }).setView(window.CaliGIS.CALI_CENTER, 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors | Alcaldía de Cali',
                maxZoom: 19
            }).addTo(this.map);

            window.CaliGIS.redimensionar(this.map, 250);
            window.CaliGIS.dibujarSedesEstaticas(this.map, this.puntosAtencion);

            this.actualizarMarcadorPredio(this.form.latitud, this.form.longitud);

            this.map.on('click', async (e) => {
                const lat = parseFloat(e.latlng.lat.toFixed(8));
                const lng = parseFloat(e.latlng.lng.toFixed(8));

                if (!this.esCoordenadaEnCali(lat, lng)) {
                    this.errorUbicacion = 'La ubicación seleccionada está fuera de Santiago de Cali (municipio vecino no permitido). Solo se permite georreferenciar predios dentro de Cali.';
                    return;
                }

                this.errorUbicacion = null;
                this.form.latitud = lat;
                this.form.longitud = lng;
                this.actualizarMarcadorPredio(lat, lng);
                await this.verificarMunicipioOSM(lat, lng);
                if (!this.errorUbicacion && !this.inferirTerritorioDesdeTexto(this.form.direccion)) {
                    const territorio = this.inferirTerritorioPorCoordenadas(lat, lng);
                    if (territorio) this.aplicarComunaDetectada(territorio, false);
                }
            });
        },

        actualizarMarcadorPredio(lat, lng) {
            const predioIcon = L.divIcon({
                className: 'custom-pin-predio',
                html: '<div style="background-color: #DE350B; width: 30px; height: 30px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center; border: 2px solid #ffffff; box-shadow: 0 3px 6px rgba(0,0,0,0.35);"><i class="fa-solid fa-house text-white text-xs" style="transform: rotate(45deg);"></i></div>',
                iconSize: [30, 30],
                iconAnchor: [15, 30]
            });

            if (this.predioMarker) {
                this.predioMarker.setLatLng([lat, lng]);
            } else {
                this.predioMarker = L.marker([lat, lng], {
                    icon: predioIcon,
                    draggable: true
                }).addTo(this.map);

                this.predioMarker.on('dragend', async (event) => {
                    const position = event.target.getLatLng();
                    const nLat = parseFloat(position.lat.toFixed(8));
                    const nLng = parseFloat(position.lng.toFixed(8));

                    if (!this.esCoordenadaEnCali(nLat, nLng)) {
                        this.errorUbicacion = 'La ubicación arrastrada está fuera de Santiago de Cali. Solo se permite georreferenciar predios dentro de Cali.';
                        if (this.form.latitud && this.form.longitud) {
                            this.predioMarker.setLatLng([this.form.latitud, this.form.longitud]);
                        }
                        return;
                    }

                    this.errorUbicacion = null;
                    this.form.latitud = nLat;
                    this.form.longitud = nLng;
                    await this.verificarMunicipioOSM(nLat, nLng);
                    if (!this.errorUbicacion && !this.inferirTerritorioDesdeTexto(this.form.direccion)) {
                        const territorio = this.inferirTerritorioPorCoordenadas(nLat, nLng);
                        if (territorio) this.aplicarComunaDetectada(territorio, false);
                    }
                });
            }

            this.predioMarker.bindPopup(`
                <div class="text-xs p-1">
                    <strong class="text-rose-700 block font-bold">Ubicación del Predio Georreferenciado</strong>
                    <div class="text-[11px] text-slate-600 mt-1">Arrastre el marcador en el mapa para ajustar la posición exacta dentro de Cali.</div>
                </div>
            `).openPopup();
        },

        centrarEnCali() {
            this.map.setView(window.CaliGIS.CALI_CENTER, 13);
        },

        centrarEnSede() {
            this.map.setView([this.sedeActualLat, this.sedeActualLng], 15);
            if (!this.form.direccion.trim()) {
                this.actualizarMarcadorPredio(this.sedeActualLat, this.sedeActualLng);
                this.form.latitud = this.sedeActualLat;
                this.form.longitud = this.sedeActualLng;
            }
        },

        async cargarBarrios(barrioPreferidoId = null, moverMapa = true) {
            if (!this.form.comuna_corregimiento_id) {
                this.barriosDisponibles = [];
                this.form.barrio_id = '';
                return;
            }

            const comunaId = String(this.form.comuna_corregimiento_id);
            const barriosLocales = (this.barriosCatalogo || []).filter(
                b => String(b.comuna_corregimiento_id) === comunaId
            );

            this.errorBarrios = false;

            if (barriosLocales.length > 0) {
                this.barriosDisponibles = barriosLocales;
            } else {
                this.cargandoBarrios = true;
                try {
                    const res = await fetch(`/api/territorio/barrios?comuna_id=${comunaId}`);
                    const data = await res.json();
                    if (data.success) {
                        this.barriosDisponibles = data.data;
                    } else {
                        this.errorBarrios = true;
                        this.barriosDisponibles = [];
                    }
                } catch (err) {
                    console.error('Error cargando barrios:', err);
                    this.errorBarrios = true;
                    this.barriosDisponibles = [];
                } finally {
                    this.cargandoBarrios = false;
                }
            }

            const preferido = barrioPreferidoId
                ? this.barriosDisponibles.find(b => String(b.id) === String(barrioPreferidoId))
                : null;
            const elegido = preferido || this.barriosDisponibles[0] || null;
            this.form.barrio_id = elegido ? String(elegido.id) : '';

            if (moverMapa && elegido && elegido.latitud_referencia && elegido.longitud_referencia && !this.direccionVerificada) {
                this.map.panTo([elegido.latitud_referencia, elegido.longitud_referencia]);
                this.form.latitud = elegido.latitud_referencia;
                this.form.longitud = elegido.longitud_referencia;
                this.actualizarMarcadorPredio(elegido.latitud_referencia, elegido.longitud_referencia);
            }
        },

        async guardarSolicitud() {
            this.errorMessage = null;

            if (!this.validarDireccion()) {
                this.errorMessage = this.errorDireccion;
                return;
            }

            if (!this.form.comuna_corregimiento_id) {
                const match = this.inferirTerritorioDesdeTexto(this.form.direccion);
                if (match) {
                    this.aplicarComunaDetectada(match, false);
                }
            }

            if (!this.form.comuna_corregimiento_id || !this.form.barrio_id) {
                this.errorMessage = 'No se pudo determinar la comuna y el barrio a partir de la dirección. Incluya el barrio o presione "Ubicar".';
                return;
            }

            if (!this.tieneCoordenadas) {
                this.errorMessage = 'Debe seleccionar una ubicación válida dentro del perímetro de Santiago de Cali.';
                return;
            }

            this.guardando = true;
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const response = await fetch('/api/solicitudes', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(this.form)
                });

                const result = await response.json();

                if (!response.ok) {
                    if (result.errors) {
                        this.errorMessage = Object.values(result.errors).flat().join(' ');
                    } else {
                        this.errorMessage = result.message || 'Error al radicar la solicitud.';
                    }
                    return;
                }

                this.ultimoRadicado = result.data;
                this.modalExito = true;

                this.solicitudesRecientes.unshift({
                    id: result.data.id,
                    radicado_codigo: result.data.radicado_codigo,
                    nombres_solicitante: this.form.nombres_solicitante,
                    apellidos_solicitante: this.form.apellidos_solicitante,
                    direccion: result.data.direccion,
                    comuna_corregimiento: { nombre: result.data.comuna_corregimiento },
                    barrio: { nombre: result.data.barrio },
                    fecha_limite: result.data.fecha_limite,
                    estado: 'RADICADA'
                });

                this.form.nombres_solicitante = '';
                this.form.apellidos_solicitante = '';
                this.form.celular = '';
                this.form.direccion = '';
                this.form.comuna_corregimiento_id = '';
                this.form.barrio_id = '';
                this.barriosDisponibles = [];
                this.direccionVerificada = false;
                this.form.observaciones = '';

            } catch (error) {
                console.error('Error:', error);
                this.errorMessage = 'Ocurrió un error en la conexión de red al registrar la solicitud.';
            } finally {
                this.guardando = false;
            }
        },

        // -----------------------------------------------------------------
        // ENTREGA DE HOJAS DE RUTA EN VENTANILLA
        // -----------------------------------------------------------------
        async cargarHojasEntrega() {
            this.entregaCargadaInicialmente = true;
            this.cargandoHojasEntrega = true;
            this.errorHojasEntrega = null;
            try {
                const params = new URLSearchParams();
                if (this.filtroEntrega.punto_atencion_id) {
                    params.set('punto_atencion_id', this.filtroEntrega.punto_atencion_id);
                } else if (this.filtroEntrega.solo_mi_sede) {
                    params.set('solo_mi_sede', '1');
                }
                const res = await fetch(`/api/ventanilla/hojas-ruta-pendientes?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await res.json();
                if (res.ok && payload.success) {
                    this.hojasPendientes = payload.pendientes || [];
                    this.hojasEntregadas = payload.entregadas || [];
                } else {
                    this.errorHojasEntrega = payload.message || 'No fue posible cargar las hojas de ruta.';
                }
            } catch (err) {
                console.error('Error cargando hojas de ruta en ventanilla:', err);
                this.errorHojasEntrega = 'Error de conexión al consultar las hojas de ruta.';
            } finally {
                this.cargandoHojasEntrega = false;
            }
        },

        abrirModalEntrega(hr) {
            this.rutaParaEntregar = hr;
            this.observacionesEntrega = '';
            this.errorEntrega = null;
            this.modalConfirmarEntrega = true;
        },

        async confirmarEntregaRuta() {
            if (!this.rutaParaEntregar) return;
            this.entregandoRuta = true;
            this.errorEntrega = null;
            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const res = await fetch(`/api/ventanilla/hojas-ruta/${this.rutaParaEntregar.id}/entregar`, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({
                        observaciones_entrega: this.observacionesEntrega || null
                    })
                });

                const payload = await res.json();
                if (!res.ok || !payload.success) {
                    this.errorEntrega = payload.message || 'No se pudo registrar la entrega.';
                    return;
                }

                this.modalConfirmarEntrega = false;
                this.comprobanteEntrega = payload.comprobante;
                this.modalComprobante = true;
                await this.cargarHojasEntrega();
            } catch (err) {
                console.error('Error confirmando entrega:', err);
                this.errorEntrega = 'Error de red al confirmar la entrega.';
            } finally {
                this.entregandoRuta = false;
            }
        },

        formatearFecha(val) {
            if (!val) return 'N/D';
            return String(val).substring(0, 10);
        },

        formatearFechaHora(val) {
            if (!val) return 'N/D';
            return String(val).replace('T', ' ').substring(0, 19);
        }
    };
}
</script>
@endpush
