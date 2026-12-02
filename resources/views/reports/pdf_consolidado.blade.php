<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $tituloInforme }}</title>
    <style>
        @page {
            margin: 16mm 12mm 16mm 12mm;
        }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.5px;
            color: #1E293B;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .header-box {
            background-color: #003366;
            color: #FFFFFF;
            padding: 12px 14px;
            border-bottom: 4px solid #D4AF37;
            margin-bottom: 10px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-title {
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.3px;
            margin: 0 0 3px 0;
        }
        .header-subtitle {
            font-size: 9px;
            color: #E2E8F0;
            margin: 0;
        }
        .header-meta {
            text-align: right;
            font-size: 8.5px;
            color: #E2E8F0;
            vertical-align: top;
        }
        .meta-band {
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            padding: 7px 10px;
            margin-bottom: 10px;
            font-size: 8.5px;
        }
        .meta-band-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-band-table td {
            padding: 2px 4px;
        }
        .section-title {
            background-color: #002244;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: bold;
            padding: 5px 8px;
            margin: 12px 0 6px 0;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 10px -6px;
        }
        .kpi-card {
            width: 25%;
            background-color: #F8FAFC;
            border: 1px solid #CBD5E1;
            border-top: 3px solid #003366;
            padding: 8px 6px;
            text-align: center;
            vertical-align: top;
        }
        .kpi-card-green {
            border-top-color: #00875A;
        }
        .kpi-card-red {
            border-top-color: #DE350B;
        }
        .kpi-card-navy {
            border-top-color: #002244;
        }
        .kpi-label {
            font-size: 8px;
            color: #475569;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 3px;
        }
        .kpi-value {
            font-size: 16px;
            font-weight: bold;
            color: #003366;
            margin-bottom: 2px;
        }
        .kpi-value-green {
            color: #00875A;
        }
        .kpi-value-red {
            color: #DE350B;
        }
        .kpi-sub {
            font-size: 7.5px;
            color: #64748B;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            font-size: 8.2px;
        }
        table.data-table th {
            background-color: #003366;
            color: #FFFFFF;
            font-weight: bold;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #002244;
        }
        table.data-table td {
            padding: 4px 6px;
            border: 1px solid #CBD5E1;
            vertical-align: middle;
        }
        table.data-table tr:nth-child(even) td {
            background-color: #F8FAFC;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .badge {
            display: inline-block;
            padding: 1.5px 5px;
            font-size: 7.5px;
            font-weight: bold;
            border-radius: 3px;
        }
        .badge-blue {
            background-color: #E0F2FE;
            color: #003366;
            border: 1px solid #BAE6FD;
        }
        .badge-green {
            background-color: #DCFCE7;
            color: #00875A;
            border: 1px solid #BBF7D0;
        }
        .badge-red {
            background-color: #FEE2E2;
            color: #DE350B;
            border: 1px solid #FECACA;
        }
        .badge-amber {
            background-color: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }
        .badge-slate {
            background-color: #F1F5F9;
            color: #334155;
            border: 1px solid #CBD5E1;
        }
        .avoid-break {
            page-break-inside: avoid;
        }
        .footer {
            margin-top: 14px;
            padding-top: 6px;
            border-top: 1px solid #CBD5E1;
            font-size: 7.8px;
            color: #64748B;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Encabezado Institucional -->
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td style="width: 72%;">
                    <p class="header-title">ALCALDÍA DISTRITAL DE SANTIAGO DE CALI</p>
                    <p class="header-subtitle">Sistema de Gestión y Georreferenciación de Encuestas Domiciliarias • {{ $tituloInforme }}</p>
                </td>
                <td class="header-meta" style="width: 28%;">
                    <strong>Reporte:</strong> {{ strtoupper($tipoReporte) }}<br>
                    <strong>Generado:</strong> {{ $fechaGeneracion }}<br>
                    <strong>Página:</strong> Carta (Letter)
                </td>
            </tr>
        </table>
    </div>

    <!-- Banda de Metadatos y Filtros Aplicados -->
    <div class="meta-band">
        <table class="meta-band-table">
            <tr>
                <td style="width: 50%;">
                    <strong>Generado por:</strong> {{ $generadoPor->nombre }} ({{ $generadoPor->rol?->nombre ?? 'ADMINISTRADOR' }})
                </td>
                <td style="width: 50%;">
                    <strong>Rango de fechas:</strong>
                    {{ $filtros['fecha_inicio'] ?? 'Histórico inicial' }} al {{ $filtros['fecha_fin'] ?? 'Fecha actual' }}
                </td>
            </tr>
            <tr>
                <td>
                    <strong>Sede / Punto de Atención:</strong>
                    {{ $puntoFiltrado ? $puntoFiltrado->nombre . ' (Comuna ' . $puntoFiltrado->comuna_numero . ')' : 'Todas las 8 sedes oficiales de Cali' }}
                </td>
                <td>
                    <strong>Zona Territorial:</strong>
                    {{ $filtros['zona'] ?? 'Urbana y Rural (Consolidado Distrital)' }}
                </td>
            </tr>
        </table>
    </div>

    <!-- Tarjetas Resumen de KPIs -->
    <table class="kpi-table avoid-break">
        <tr>
            <td class="kpi-card">
                <div class="kpi-label">Total Solicitudes</div>
                <div class="kpi-value">{{ $resumenEstados['total'] }}</div>
                <div class="kpi-sub">
                    Radicadas: {{ $resumenEstados['RADICADA'] }} | En Ruta: {{ $resumenEstados['EN_RUTA'] }} | Asignadas: {{ $resumenEstados['ASIGNADA'] }}
                </div>
            </td>
            <td class="kpi-card kpi-card-green">
                <div class="kpi-label">Cumplimiento Meta 15 Días</div>
                <div class="kpi-value kpi-value-green">{{ number_format($cumplimiento15Dias['tasa_cumplimiento_pct'], 1) }}%</div>
                <div class="kpi-sub">
                    En plazo: {{ $cumplimiento15Dias['en_plazo'] }} | Visitadas: {{ $resumenEstados['VISITADA'] }}
                </div>
            </td>
            <td class="kpi-card kpi-card-red">
                <div class="kpi-label">Alertas de Vencimiento</div>
                <div class="kpi-value kpi-value-red">{{ $cumplimiento15Dias['vencidas'] }}</div>
                <div class="kpi-sub">
                    Por vencer (&le;3 días): {{ $cumplimiento15Dias['por_vencer_3_dias'] }} | Vencidas (&gt;15 días): {{ $cumplimiento15Dias['vencidas'] }}
                </div>
            </td>
            <td class="kpi-card kpi-card-navy">
                <div class="kpi-label">Hojas de Ruta (20 c/u)</div>
                <div class="kpi-value">{{ $hojasRutaResumen['total'] }}</div>
                <div class="kpi-sub">
                    Ventanilla: {{ $hojasRutaResumen['LISTA_EN_VENTANILLA'] }} | Campo: {{ $hojasRutaResumen['ENTREGADA_ENCUESTADOR'] + $hojasRutaResumen['EN_CAMPO'] }} | Fin: {{ $hojasRutaResumen['FINALIZADA'] }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Cumplimiento Política Institucional de 15 Días -->
    <div class="section-title">1. Control de Cumplimiento: Política Institucional de 15 Días Calendario</div>
    <table class="data-table avoid-break">
        <thead>
            <tr>
                <th>Indicador de Oportunidad</th>
                <th class="text-center">Cantidad</th>
                <th class="text-center">Participación (%)</th>
                <th>Criterio de Evaluación</th>
            </tr>
        </thead>
        <tbody>
            @php
                $totalEval = max(1, (int) $cumplimiento15Dias['total_evaluables']);
            @endphp
            <tr>
                <td><span class="badge badge-green">EN PLAZO / VISITADAS</span></td>
                <td class="text-center"><strong>{{ $cumplimiento15Dias['en_plazo'] }}</strong></td>
                <td class="text-center">{{ number_format(($cumplimiento15Dias['en_plazo'] / $totalEval) * 100, 1) }}%</td>
                <td>Solicitudes atendidas o con más de 3 días calendario disponibles.</td>
            </tr>
            <tr>
                <td><span class="badge badge-amber">POR VENCER (&le; 3 DÍAS)</span></td>
                <td class="text-center"><strong>{{ $cumplimiento15Dias['por_vencer_3_dias'] }}</strong></td>
                <td class="text-center">{{ number_format(($cumplimiento15Dias['por_vencer_3_dias'] / $totalEval) * 100, 1) }}%</td>
                <td>Solicitudes pendientes con 0 a 3 días antes del vencimiento de 15 días.</td>
            </tr>
            <tr>
                <td><span class="badge badge-red">VENCIDAS (&gt; 15 DÍAS)</span></td>
                <td class="text-center"><strong>{{ $cumplimiento15Dias['vencidas'] }}</strong></td>
                <td class="text-center">{{ number_format(($cumplimiento15Dias['vencidas'] / $totalEval) * 100, 1) }}%</td>
                <td>Solicitudes no visitadas cuya fecha límite institucional ya expiró.</td>
            </tr>
        </tbody>
    </table>

    <!-- Tabla por Punto de Atención (8 Sedes) -->
    <div class="section-title">2. Consolidado por Punto de Atención Oficial (8 Sedes en Santiago de Cali)</div>
    <table class="data-table avoid-break">
        <thead>
            <tr>
                <th>Punto de Atención / Sede</th>
                <th class="text-center">Comuna</th>
                <th class="text-center">Total</th>
                <th class="text-center">Radicadas</th>
                <th class="text-center">En Ruta</th>
                <th class="text-center">Asignadas</th>
                <th class="text-center">Visitadas</th>
                <th class="text-center">Por Vencer</th>
                <th class="text-center">Vencidas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($porPuntoAtencion as $sede)
            <tr>
                <td>
                    <strong>{{ $sede['nombre'] }}</strong>
                    @if($sede['es_principal'])
                        <span class="badge badge-blue">PRINCIPAL</span>
                    @endif
                </td>
                <td class="text-center">Comuna {{ $sede['comuna_numero'] }}</td>
                <td class="text-center"><strong>{{ $sede['total_solicitudes'] }}</strong></td>
                <td class="text-center">{{ $sede['radicadas'] }}</td>
                <td class="text-center">{{ $sede['en_ruta'] }}</td>
                <td class="text-center">{{ $sede['asignadas'] }}</td>
                <td class="text-center" style="color: #00875A; font-weight: bold;">{{ $sede['visitadas'] }}</td>
                <td class="text-center">{{ $sede['por_vencer'] }}</td>
                <td class="text-center" style="color: #DE350B; font-weight: bold;">{{ $sede['vencidas'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Tabla de Hojas de Ruta -->
    <div class="section-title">3. Relación de Hojas de Ruta Generadas (Lotes de 20 Encuestas)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Código Ruta</th>
                <th>Sede Entrega</th>
                <th>Encuestador Asignado</th>
                <th class="text-center">Zona</th>
                <th class="text-center">Encuestas</th>
                <th class="text-center">F. Programada</th>
                <th class="text-center">F. Límite Mín.</th>
                <th class="text-center">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($hojasRuta as $ruta)
            <tr>
                <td><strong>{{ $ruta->codigo_ruta }}</strong></td>
                <td>{{ $ruta->puntoAtencion?->nombre ?? 'N/D' }}</td>
                <td>{{ $ruta->encuestador?->nombre ?? 'N/D' }}</td>
                <td class="text-center">{{ $ruta->zona }}</td>
                <td class="text-center">{{ $ruta->total_encuestas }}</td>
                <td class="text-center">{{ $ruta->fecha_entrega_programada?->format('Y-m-d') ?? 'N/D' }}</td>
                <td class="text-center">{{ $ruta->fecha_limite_minima?->format('Y-m-d') ?? 'N/D' }}</td>
                <td class="text-center">
                    @php
                        $badgeClase = match($ruta->estado) {
                            'FINALIZADA' => 'badge-green',
                            'EN_CAMPO', 'ENTREGADA_ENCUESTADOR' => 'badge-blue',
                            'LISTA_EN_VENTANILLA' => 'badge-amber',
                            default => 'badge-slate',
                        };
                    @endphp
                    <span class="badge {{ $badgeClase }}">{{ $ruta->estado }}</span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" class="text-center" style="color: #64748B;">
                    No se registran hojas de ruta para los filtros seleccionados.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Tabla Consolidada de Solicitudes -->
    <div class="section-title">4. Detalle Consolidado de Solicitudes de Encuesta ({{ $solicitudes->count() }} registros)</div>
    @php
        $maxFilasDetalle = 150;
        $solicitudesListado = $solicitudes->take($maxFilasDetalle);
    @endphp
    <table class="data-table">
        <thead>
            <tr>
                <th>Radicado</th>
                <th>Solicitante</th>
                <th>Comuna / Corregimiento</th>
                <th>Barrio / Vereda</th>
                <th>Sede</th>
                <th class="text-center">F. Radicación</th>
                <th class="text-center">F. Límite</th>
                <th class="text-center">Días</th>
                <th class="text-center">Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse($solicitudesListado as $sol)
            <tr>
                <td><strong>{{ $sol->radicado_codigo }}</strong></td>
                <td>{{ $sol->nombre_completo }}</td>
                <td>{{ $sol->comunaCorregimiento?->nombre ?? 'N/D' }}</td>
                <td>{{ $sol->barrio?->nombre ?? 'N/D' }}</td>
                <td>Comuna {{ $sol->puntoAtencion?->comuna_numero ?? '-' }}</td>
                <td class="text-center">{{ $sol->fecha_radicacion?->format('Y-m-d') }}</td>
                <td class="text-center">{{ $sol->fecha_limite?->format('Y-m-d') }}</td>
                <td class="text-center" style="color: {{ $sol->esta_vencida && $sol->estado !== 'VISITADA' ? '#DE350B' : '#1E293B' }}; font-weight: bold;">
                    {{ $sol->dias_restantes }}
                </td>
                <td class="text-center">
                    @php
                        $estadoClase = match($sol->estado) {
                            'VISITADA' => 'badge-green',
                            'ASIGNADA', 'EN_RUTA' => 'badge-blue',
                            'ANULADA' => 'badge-red',
                            default => 'badge-amber',
                        };
                    @endphp
                    <span class="badge {{ $estadoClase }}">{{ $sol->estado }}</span>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center" style="color: #64748B;">
                    No hay solicitudes registradas con los criterios de búsqueda actuales.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($solicitudes->count() > $maxFilasDetalle)
    <p style="font-size: 8px; color: #475569; margin-top: -4px;">
        * Se muestran las {{ $maxFilasDetalle }} solicitudes más recientes de un total de {{ $solicitudes->count() }} registros filtrados. Aplique filtros por fecha o sede para un detalle completo.
    </p>
    @endif

    <div class="footer">
        Documento oficial generado por el Sistema de Gestión y Georreferenciación de Encuestas, Alcaldía Distrital de Santiago de Cali.<br>
        Política institucional de oportunidad: 15 días calendario a partir de la radicación en ventanilla.
    </div>

</body>
</html>
