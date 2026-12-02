@extends('layouts.app')
@section('content')
<h1>Informe técnico · resumen imprimible</h1><p class="lead">Resumen para el informe académico. No sustituye la carta firmada, anexos ni los cálculos manuales independientes.</p>
<x-periodo-contable :periodo="$periodo" :decision="$decision" />
@php($parametros = $periodo->parametros() + ($decision ? ['decision' => $decision->id] : []))
@if($decisiones->isNotEmpty())
    <form class="card f hide-print" method="GET" action="{{ route('reportes') }}">
        <input type="hidden" name="desde" value="{{ $periodo->desde }}">
        <input type="hidden" name="hasta" value="{{ $periodo->hasta }}">
        <label>Decisión de inversión
            <select name="decision">
                @foreach($decisiones as $item)
                    <option value="{{ $item->id }}" @selected($item->id === $decision?->id)>{{ $item->nombre }}</option>
                @endforeach
            </select>
        </label>
        <div class="actions"><button class="btn sec" type="submit">Ver decisión</button></div>
    </form>
@endif
@if(empty($esSimulacion))<div class="actions hide-print"><button onclick="window.print()" class="btn">Imprimir / Guardar PDF desde navegador</button><a href="{{ route('reportes.pdf', $parametros) }}" class="btn sec">Exportar PDF</a><a href="{{ route('reportes.excel', $parametros) }}" class="btn sec">Exportar Excel</a><a href="{{ route('respaldo') }}" class="btn sec">Exportar datos JSON</a></div>@endif
<div class="card"><h2>1. Información del negocio</h2><p><b>{{ $cfg['empresa']??'' }}</b> · {{ $cfg['giro']??'' }} · Período {{ $periodo->desde }} al {{ $periodo->hasta }}</p><p>Propietario: {{ $cfg['propietario']??'' }}</p><p>Carta de autorización: {{ ($cfg['carta_firmada']??'0')==='1'?'Registrada como firmada':'Pendiente' }}</p></div>
<div class="card"><h2>2. Estados financieros reconstruidos</h2><div class="grid"><div class="stat"><span>Ingresos</span><b>${{ number_format($e['totales']['ingresos'],2) }}</b></div><div class="stat"><span>Costos</span><b>${{ number_format($e['totales']['costos'],2) }}</b></div><div class="stat"><span>Gastos</span><b>${{ number_format($e['totales']['gastos'],2) }}</b></div><div class="stat"><span>Resultado</span><b>${{ number_format($e['utilidad'],2) }}</b></div></div><p class="muted">Balance: activos ${{ number_format($e['totales']['activos'],2) }}; pasivo ${{ number_format($e['totales']['pasivos'],2) }}; patrimonio antes del resultado ${{ number_format($e['totales']['patrimonio'],2) }}.</p></div>
<div class="card"><h2>3. Sistema de costos</h2><p>MD: ${{ number_format($costos['totales']['md'],2) }}, MOD: ${{ number_format($costos['totales']['mod'],2) }}, CIF: ${{ number_format($costos['totales']['cif'],2) }}. Actividad equivalente: {{ number_format($costos['equivalentes'],2) }}.</p></div>
<div class="card"><h2>4. Conciliación de datos</h2>
<p>Ingresos en libros ${{ number_format($diag['registrado'], 2) }} · Ventas individuales registradas ${{ number_format($diag['detalleVentas'], 2) }}.</p>
@if($diag['usaReferencia'])
<p>Desglose estimado ${{ number_format($diag['conteo'], 2) }} · Diferencia del libro frente al desglose ${{ number_format($diag['diferencia_conteo'], 2) }}.</p>
@endif
</div>
<div class="card"><h2>5. Evaluación económica</h2>
@include('reportes.decision-resumen')
@if($inversion['evals'])
<div class="scroll"><table><thead><tr><th>Alternativa</th><th class="num">VPN</th><th class="num">TIR</th><th class="num">CAUE</th><th class="num">B/C</th><th>Evidencia</th></tr></thead><tbody>
@foreach($inversion['evals'] as $alt)<tr><td>{{ $alt['alt']['nombre'] }}</td><td class="num">{{ number_format($alt['indicadores']['vpn'],2) }}</td><td class="num">{{ $alt['indicadores']['tir']===null?'N/D':number_format($alt['indicadores']['tir']*100,2).'%' }}</td><td class="num">{{ number_format($alt['indicadores']['caue'],2) }}</td><td class="num">{{ $alt['indicadores']['bc']===null?'N/D':number_format($alt['indicadores']['bc'],2) }}</td><td>{{ $alt['alt']['nivel'] }}</td></tr>@endforeach</tbody></table></div>
@endif
</div>
<div class="card"><h2>6. Pendientes para el informe académico</h2><p>Adjuntar carta de autorización firmada, comprobantes o cotizaciones, entrevista fechada, estados corregidos, cálculo manual de control, conclusiones y anexos citados. El resumen no constituye documentación definitiva.</p></div>
@endsection
