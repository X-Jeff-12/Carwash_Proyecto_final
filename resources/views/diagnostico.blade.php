@extends('layouts.app')
@section('content')
<h1>Diagnóstico y conciliación de ingresos</h1><p class="lead">Conservamos las diferencias del registro informal. No ajustamos automáticamente las cifras para hacerlas coincidir.</p>
<x-periodo-contable :periodo="$periodo" />
<div class="grid">
<div class="card stat"><span>Ingresos en libro diario</span><b>${{ number_format($c['registrado'], 2) }}</b></div>
<div class="card stat"><span>Ventas individuales registradas</span><b>${{ number_format($c['detalleVentas'], 2) }}</b></div>
</div>
@if($c['usaReferencia'])
<div class="grid">
<div class="card stat"><span>Vehículos según desglose</span><b>{{ number_format($c['q'],0) }}</b></div>
<div class="card stat"><span>Desglose estimado por conteo</span><b>${{ number_format($c['conteo'],2) }}</b></div>
<div class="card stat"><span>Ingresos por promedio diario</span><b>${{ number_format($c['porProm'],2) }}</b></div>
<div class="card stat"><span>Estimación mensual de trabajo</span><b>${{ number_format($c['trabajo'],2) }}</b></div>
</div>
<div class="card">
    <h2>Desglose frente al libro diario</h2>
    <div class="scroll"><table>
        <thead><tr><th>Concepto</th><th class="num">Desglose estimado</th><th class="num">Registrado en libros</th><th class="num">Diferencia</th></tr></thead>
        <tbody>
            @foreach([
                ['Lavados y servicios adicionales', $c['ingVeh'] + $c['ingAd'], $c['lavadoLibro']],
                ['Aromatizantes revendidos', $c['aroma'], $c['productosLibro']],
                ['Otros ingresos', 0, $c['otrosLibro']],
            ] as [$etiqueta, $estimado, $registrado])
                <tr><td>{{ $etiqueta }}</td><td class="num">${{ number_format($estimado, 2) }}</td><td class="num">${{ number_format($registrado, 2) }}</td><td class="num">${{ number_format($registrado - $estimado, 2) }}</td></tr>
            @endforeach
            <tr class="total"><td>Total</td><td class="num">${{ number_format($c['conteo'], 2) }}</td><td class="num">${{ number_format($c['registrado'], 2) }}</td><td class="num">${{ number_format($c['diferencia_conteo'], 2) }}</td></tr>
        </tbody>
    </table></div>
    <p>Diferencia del libro frente al promedio diario ${{ number_format($c['diferencia_promedio'], 2) }}.</p>
    <p class="muted">El desglose proviene de conteos y precios de referencia. Conciliar la diferencia exige comprobantes o un registro de ventas del período.</p>
</div>
@endif
<div class="card"><h2>Evidencia de datos clave</h2><p><strong>{{ $total-count($faltantes) }} de {{ $total }}</strong> campos alcanzan dos fuentes distintas registradas.</p>
@if(count($faltantes))<div class="noticia">Se requiere verificación para:</div><ul>@foreach($faltantes as $f)<li>{{ $f }}</li>@endforeach</ul>@else<p>Todos los campos evaluados tienen al menos dos fuentes relacionadas.</p>@endif
</div>
<div class="card"><h2>Clasificación de registros</h2><div class="grid">@foreach(config('sic.niveles') as $k=>$label)<div class="stat"><span>{{ $label }}</span><b>{{ $nivel[$k]??0 }}</b></div>@endforeach</div></div>
@endsection
