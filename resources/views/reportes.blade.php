@extends('layouts.app')
@section('title', 'Reportes y evidencias')

@section('content')
<h1>Reportes y evidencias</h1>
<form class="card reporte-filtros hide-print" method="GET" action="{{ route('reportes') }}" aria-label="Filtros y descargas del informe">
    <label>Desde <input type="date" name="desde" value="{{ $periodo->desde }}" required></label>
    <label>Hasta <input type="date" name="hasta" value="{{ $periodo->hasta }}" required></label>
    @if($decisiones->isNotEmpty())
        <label>Propuesta de inversión
            <select name="decision">
                @foreach($decisiones as $item)
                    <option value="{{ $item->id }}" @selected($item->id === $decision?->id)>{{ $item->nombre }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <div class="actions">
        <button class="btn sec sm" type="submit">Aplicar filtros</button>
        @if(empty($esSimulacion))
            <button class="btn sm" type="submit" formaction="{{ route('reportes.pdf') }}">Descargar PDF</button>
            <button class="btn sm" type="submit" formaction="{{ route('reportes.excel') }}">Descargar Excel</button>
        @endif
    </div>
</form>

@php
    $secciones = $informe['secciones'];
    $rutaReferencia = route('reportes', $informe['referencia']->parametros() + ($decision ? ['decision' => $decision->id] : []));
@endphp

<nav class="reporte-accesos actions" aria-label="Consultas relacionadas">
    <a class="btn sec sm" href="#evidencias-informe">Ver evidencias y anexos</a>
    <a class="btn sec sm" href="{{ route('fuentes') }}">Fuentes registradas</a>
    @if($decision)
        <a class="btn sec sm" href="{{ route('verificacion', ['decision' => $decision->id]) }}">Verificación cruzada</a>
    @endif
    @if($periodo != $informe['referencia'])
        <a class="btn sec sm" href="{{ $rutaReferencia }}">Consultar período de referencia</a>
    @endif
</nav>

<section class="card" aria-labelledby="resumen-informe">
    <h2 id="resumen-informe">Resumen del informe</h2>
    @include('reportes.tabla', ['seccion' => $secciones['resumen']])
</section>

<section class="card reporte-secciones" aria-labelledby="resultados-informe">
    <h2 id="resultados-informe">Resultados financieros</h2>
    <div class="grid">
        @foreach(['Ingresos' => $e['totales']['ingresos'], 'Costos' => $e['totales']['costos'],
            'Gastos' => $e['totales']['gastos'], 'Resultado neto' => $e['utilidad']] as $nombre => $valor)
            <div class="stat"><span>{{ $nombre }}</span><b>${{ number_format($valor, 2) }}</b></div>
        @endforeach
    </div>
    @foreach(['resultados', 'balance', 'caja'] as $clave)
        <details>
            <summary>{{ $secciones[$clave]['titulo'] }}</summary>
            @include('reportes.tabla', ['seccion' => $secciones[$clave]])
        </details>
    @endforeach
</section>

<section class="card reporte-secciones" aria-labelledby="costos-informe">
    <h2 id="costos-informe">Costos del período</h2>
    @foreach(['costos_totales', 'costos'] as $clave)
        <details @if($clave === 'costos_totales') open @endif>
            <summary>{{ $secciones[$clave]['titulo'] }}</summary>
            @include('reportes.tabla', ['seccion' => $secciones[$clave]])
        </details>
    @endforeach
</section>

<section class="card reporte-secciones" aria-labelledby="evaluacion-informe">
    <h2 id="evaluacion-informe">Evaluación de alternativas</h2>
    @include('reportes.decision-resumen')
    @foreach(['evaluacion', 'comparacion'] as $clave)
        @if($secciones[$clave]['filas'])
            <details @if($clave === 'evaluacion') open @endif>
                <summary>{{ $secciones[$clave]['titulo'] }}</summary>
                @include('reportes.tabla', ['seccion' => $secciones[$clave]])
            </details>
        @endif
    @endforeach
    @if($decision && !$secciones['evaluacion']['filas'])
        <p class="muted">La propuesta carece de alternativas evaluables.</p>
    @endif
</section>

<section class="card reporte-secciones" aria-labelledby="evidencias-informe">
    <h2 id="evidencias-informe">Evidencias y anexos</h2>
    @include('reportes.tabla', ['seccion' => $secciones['evidencias']])

    @include('reportes.enlaces-evidencias')

    <details>
        <summary>Fuentes por dato</summary>
        @include('reportes.tabla', ['seccion' => $secciones['trazabilidad']])
    </details>
</section>
@endsection
