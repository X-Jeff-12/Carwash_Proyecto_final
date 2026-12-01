<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Reporte Financiero – {{ $cfg['empresa'] ?? 'Car Wash Hernández' }}</title>
<style>
body{font-family:Helvetica,Arial,sans-serif;font-size:11px;color:#222;margin:30px}
h1{font-size:18px;border-bottom:2px solid #1a56db;padding-bottom:6px;margin-bottom:4px}
h2{font-size:14px;color:#1a56db;margin-top:18px}
h3{font-size:12px;color:#333;margin-top:14px;margin-bottom:6px}
table{width:100%;border-collapse:collapse;margin:8px 0 14px}
th,td{border:1px solid #ccc;padding:4px 6px;text-align:right}
th{background:#f0f4ff;font-weight:bold;text-align:center}
td:first-child,th:first-child{text-align:left}
.right{text-align:right}.center{text-align:center}
.section{page-break-inside:avoid}
.meta{color:#666;font-size:10px;margin-bottom:16px}
.total{font-weight:bold;background:#fafafa}
/* Gráficas CSS */
.chart{margin:10px 0 16px;page-break-inside:avoid}
.chart-bar{display:flex;align-items:center;margin:3px 0}
.chart-label{width:140px;font-size:10px;text-align:right;padding-right:6px;overflow:hidden}
.chart-track{flex:1;background:#f0f0f0;height:16px;position:relative}
.chart-fill{height:100%;min-width:1px}
.chart-val{font-size:9px;padding-left:4px;white-space:nowrap}
.bar-blue{background:#1a56db}.bar-green{background:#16a34a}.bar-red{background:#dc2626}.bar-amber{background:#d97706}.bar-purple{background:#7c3aed}
</style>
</head>
<body>
<p class="meta">Período contable {{ $periodo->desde }} al {{ $periodo->hasta }}</p>
<h1>{{ $cfg['empresa'] ?? 'Car Wash Hernández' }}</h1>
<p class="meta">Reporte generado: {{ now()->format('d/m/Y H:i') }} &nbsp;|&nbsp; TMAR: {{ number_format((float) ($cfg['tmar'] ?? 12), 2) }}% &nbsp;|&nbsp; ISR: {{ number_format((float) ($cfg['isr'] ?? 30), 2) }}%</p>

{{-- ===== ESTADOS FINANCIEROS ===== --}}
<div class="section">
<h2>Estado de Resultados</h2>
<table>
<tr><th>Cuenta</th><th>Monto ($)</th></tr>
<tr><th colspan="2" style="text-align:left;background:#e8f0fe">Ingresos</th></tr>
@foreach($e['ingresos'] ?? [] as $fila)
<tr><td>{{ $fila['nombre'] }}</td><td class="right">{{ number_format($fila['valor'], 2) }}</td></tr>
@endforeach
<tr class="total"><td>Total Ingresos</td><td class="right">{{ number_format($e['totales']['ingresos'] ?? 0, 2) }}</td></tr>
<tr><th colspan="2" style="text-align:left;background:#e8f0fe">Costos</th></tr>
@foreach($e['costos_er'] ?? $e['costos'] ?? [] as $fila)
<tr><td>{{ $fila['nombre'] }}</td><td class="right">{{ number_format($fila['valor'], 2) }}</td></tr>
@endforeach
<tr class="total"><td>Total Costos</td><td class="right">{{ number_format($e['totales']['costos'] ?? 0, 2) }}</td></tr>
<tr class="total" style="background:#e8f0fe"><td>Utilidad Bruta</td><td class="right">{{ number_format($e['utilidad_bruta'] ?? 0, 2) }}</td></tr>
<tr><th colspan="2" style="text-align:left;background:#e8f0fe">Gastos</th></tr>
@foreach($e['gastos'] ?? [] as $fila)
<tr><td>{{ $fila['nombre'] }}</td><td class="right">{{ number_format($fila['valor'], 2) }}</td></tr>
@endforeach
<tr class="total"><td>Total Gastos</td><td class="right">{{ number_format($e['totales']['gastos'] ?? 0, 2) }}</td></tr>
<tr class="total" style="background:#d4edda"><td>Utilidad Neta</td><td class="right">{{ number_format($e['utilidad'] ?? 0, 2) }}</td></tr>
</table>
</div>

<div class="section">
<h2>Balance General</h2>
<table>
<tr><th>Cuenta</th><th>Saldo ($)</th></tr>
<tr><th colspan="2" style="text-align:left;background:#e8f0fe">Activos</th></tr>
@foreach($e['activos'] ?? [] as $fila)
<tr><td>{{ $fila['nombre'] }}</td><td class="right">{{ number_format($fila['valor'], 2) }}</td></tr>
@endforeach
<tr class="total"><td>Total Activos</td><td class="right">{{ number_format($e['totales']['activos'] ?? 0, 2) }}</td></tr>
<tr><th colspan="2" style="text-align:left;background:#e8f0fe">Pasivos</th></tr>
@foreach($e['pasivos'] ?? [] as $fila)
<tr><td>{{ $fila['nombre'] }}</td><td class="right">{{ number_format($fila['valor'], 2) }}</td></tr>
@endforeach
<tr class="total"><td>Total Pasivos</td><td class="right">{{ number_format($e['totales']['pasivos'] ?? 0, 2) }}</td></tr>
<tr><th colspan="2" style="text-align:left;background:#e8f0fe">Patrimonio</th></tr>
@foreach($e['patrimonio'] ?? [] as $fila)
<tr><td>{{ $fila['nombre'] }}</td><td class="right">{{ number_format($fila['valor'], 2) }}</td></tr>
@endforeach
<tr class="total"><td>Total Patrimonio</td><td class="right">{{ number_format($e['totales']['patrimonio'] ?? 0, 2) }}</td></tr>
<tr class="total" style="background:#d4edda"><td>Cuadre (A − P − Pat)</td><td class="right">{{ number_format($e['cuadre'] ?? 0, 2) }}</td></tr>
</table>
</div>

{{-- ===== COSTOS ===== --}}
<div class="section">
<h2>Distribución de Costos por Servicio</h2>
<table>
<tr><th>Servicio</th><th>MD ($)</th><th>MOD ($)</th><th>CIF ($)</th><th>Costo Total ($)</th><th>Precio ($)</th><th>Margen (%)</th></tr>
@foreach($costos['filas'] ?? [] as $fila)
<tr>
<td>{{ $fila['nombre'] }}</td>
<td class="right">{{ number_format($fila['md'], 2) }}</td>
<td class="right">{{ number_format($fila['mod'], 2) }}</td>
<td class="right">{{ number_format($fila['cif'], 2) }}</td>
<td class="right">{{ number_format($fila['md'] + $fila['mod'] + $fila['cif'], 2) }}</td>
<td class="right">{{ number_format($fila['precio'], 2) }}</td>
<td class="right">{{ $fila['precio'] > 0 ? number_format((1 - ($fila['md']+$fila['mod']+$fila['cif'])/$fila['precio'])*100, 1) : '—' }}</td>
</tr>
@endforeach
</table>

{{-- Gráfica de costos por servicio --}}
@if(!empty($costos['filas']))
@php
$maxCosto = max(array_map(fn($f) => $f['md'] + $f['mod'] + $f['cif'], $costos['filas']));
$maxCosto = $maxCosto > 0 ? $maxCosto : 1;
@endphp
<h3>Composición de costos por servicio</h3>
<div class="chart">
@foreach($costos['filas'] as $fila)
@php
    $total = $fila['md'] + $fila['mod'] + $fila['cif'];
@endphp
<div class="chart-bar">
<span class="chart-label">{{ $fila['nombre'] }}</span>
<span class="chart-track">
<span class="chart-fill bar-blue" style="width:{{ round($fila['md']/$maxCosto*100, 1) }}%;display:inline-block;float:left" title="MD"></span>
<span class="chart-fill bar-green" style="width:{{ round($fila['mod']/$maxCosto*100, 1) }}%;display:inline-block;float:left" title="MOD"></span>
<span class="chart-fill bar-amber" style="width:{{ round($fila['cif']/$maxCosto*100, 1) }}%;display:inline-block;float:left" title="CIF"></span>
</span>
<span class="chart-val">${{ number_format($total, 2) }}</span>
</div>
@endforeach
</div>
<p style="font-size:9px;color:#666"><span style="color:#1a56db">■</span> MD &nbsp; <span style="color:#16a34a">■</span> MOD &nbsp; <span style="color:#d97706">■</span> CIF</p>

<h3>Margen por servicio (%)</h3>
<div class="chart">
@foreach($costos['filas'] as $fila)
@php
    $margen = $fila['precio'] > 0 ? (1 - ($fila['md']+$fila['mod']+$fila['cif'])/$fila['precio'])*100 : 0;
@endphp
<div class="chart-bar">
<span class="chart-label">{{ $fila['nombre'] }}</span>
<span class="chart-track">
<span class="chart-fill {{ $margen >= 0 ? 'bar-green' : 'bar-red' }}" style="width:{{ min(abs(round($margen, 1)), 100) }}%"></span>
</span>
<span class="chart-val">{{ number_format($margen, 1) }}%</span>
</div>
@endforeach
</div>
@endif
</div>

{{-- ===== EVALUACIÓN DE INVERSIONES ===== --}}
@if(!empty($inversion['evals']))
<div class="section">
<h2>Evaluación Financiera de Alternativas</h2>
<table>
<tr><th>Alternativa</th><th>VPN ($)</th><th>TIR (%)</th><th>CAUE ($)</th><th>B/C</th><th>TIRV (%)</th><th>Decisión</th></tr>
@foreach($inversion['evals'] as $e2)
<tr>
<td>{{ $e2['alt']['nombre'] }}</td>
<td class="right">{{ number_format($e2['di']['vpn'], 2) }}</td>
<td class="right">{{ $e2['di']['tir'] !== null ? number_format($e2['di']['tir']*100, 2) : '—' }}</td>
<td class="right">{{ number_format($e2['di']['caue'], 2) }}</td>
<td class="right">{{ $e2['di']['bc'] !== null ? number_format($e2['di']['bc'], 2) : '—' }}</td>
<td class="right">{{ isset($e2['di']['tirv']) && $e2['di']['tirv'] !== null ? number_format($e2['di']['tirv']*100, 2) : '—' }}</td>
<td class="center">{{ $e2['di']['vpn'] > 0 ? '✓ Viable' : '✗ No viable' }}</td>
</tr>
@endforeach
</table>
@if($inversion['comparacion']['ganador'] ?? null)
<p><strong>Mejor alternativa (VPN):</strong> {{ $inversion['comparacion']['ganador']['alt']['nombre'] }}
 — VPN horizonte común: ${{ number_format($inversion['comparacion']['ganador']['vpn_hc_di'], 2) }}</p>
@endif

{{-- Gráfica VPN por alternativa --}}
@php
$vpns = array_map(fn($ev) => $ev['di']['vpn'], $inversion['evals']);
$maxVpn = count($vpns) > 0 ? max(array_map('abs', $vpns)) : 1;
$maxVpn = $maxVpn > 0 ? $maxVpn : 1;
@endphp
<h3>VPN por alternativa</h3>
<div class="chart">
@foreach($inversion['evals'] as $e2)
@php
    $vpn = $e2['di']['vpn'];
@endphp
<div class="chart-bar">
<span class="chart-label">{{ $e2['alt']['nombre'] }}</span>
<span class="chart-track">
<span class="chart-fill {{ $vpn >= 0 ? 'bar-green' : 'bar-red' }}" style="width:{{ round(abs($vpn)/$maxVpn*100, 1) }}%"></span>
</span>
<span class="chart-val">${{ number_format($vpn, 2) }}</span>
</div>
@endforeach
</div>
</div>
@endif

{{-- ===== TIR INCREMENTAL ===== --}}
@if(!empty($inversion['comparacion']['tir_incremental']['pares']))
<div class="section">
<h2>Análisis TIR Incremental</h2>
<table>
<tr><th>Comparación</th><th>TIR Incr. (%)</th><th>VPN Incr. ($)</th><th>Decisión</th></tr>
@foreach($inversion['comparacion']['tir_incremental']['pares'] as $par)
<tr>
<td>{{ $par['b'] }} vs {{ $par['a'] }}</td>
<td class="right">{{ $par['tir_incremental'] !== null ? number_format($par['tir_incremental']*100, 2) : '—' }}</td>
<td class="right">{{ number_format($par['vpn_incremental'], 2) }}</td>
<td>{{ $par['decision'] }}</td>
</tr>
@endforeach
</table>
<p><strong>Ganador TIR Incremental:</strong> {{ $inversion['comparacion']['tir_incremental']['ganador']['alt']['nombre'] ?? '—' }}</p>
</div>
@endif

<p style="color:#999;font-size:9px;margin-top:24px;border-top:1px solid #ddd;padding-top:6px">
Generado por SIC – Sistema Integrado Contable &amp; Financiero | Car Wash Hernández | {{ now()->format('d/m/Y H:i') }}
</p>
</body>
</html>
