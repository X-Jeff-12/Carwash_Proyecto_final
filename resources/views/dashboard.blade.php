@extends('layouts.app')

@section('content')
<header class="dashboard-hero">
    <h1>Panel de control <span>Car Wash Hernández</span></h1>
    <p>Registro contable, costos y evaluación de inversiones.</p>
</header>
<x-periodo-contable :periodo="$periodo" />

@php
    $metrics = [
        ['Ingresos en libros', '$'.number_format($est['totales']['ingresos'], 2), 'blue', 'wash', 'bars'],
        ['Costos y gastos', '$'.number_format($est['totales']['costos'] + $est['totales']['gastos'], 2), 'violet', 'coins', 'coins'],
        ['Resultado neto', '$'.number_format($est['utilidad'], 2), $est['utilidad'] >= 0 ? 'green' : 'red', 'trend', 'trend'],
        ['Saldo de caja al cierre', '$'.number_format($saldoCaja, 2), 'gold', 'coins', 'coins'],
    ];

    $fechas = $periodo->parametros();
    $shortcuts = auth()->user()->isEditor() ? [
        ['Registrar venta', 'car', route('catalogo', ['modulo' => 'ventas', 'nuevo' => 1] + $fechas), ''],
        ['Nuevo asiento', 'book', route('diario', $fechas).'#nuevo-asiento', ''],
        ['Revisar pendientes', 'evidence', route('ventas.revisar', $fechas), trans_choice('{1} :count venta por contabilizar|[0,*] :count ventas por contabilizar', $pendientes)],
    ] : [
        ['Consultar ventas', 'car', route('catalogo', ['modulo' => 'ventas'] + $fechas), ''],
        ['Libro diario', 'book', route('diario', $fechas), ''],
        ['Estados financieros', 'bars', route('estados', $fechas), ''],
    ];
@endphp

<dl class="dashboard-metrics" aria-label="Indicadores contables">
    @foreach($metrics as [$label, $value, $color, $icon, $decoration])
        <div class="dashboard-metric metric-{{ $color }}">
            <dt><x-ui-icon :name="$icon" /> {{ $label }}</dt>
            <dd>{{ $value }}</dd>
            <x-ui-icon :name="$decoration" class="metric-decoration" />
        </div>
    @endforeach
</dl>

<nav class="dashboard-actions" aria-label="Accesos frecuentes">
    @foreach($shortcuts as [$label, $icon, $url, $description])
        <a class="dashboard-shortcut" href="{{ $url }}">
            <x-ui-icon :name="$icon" />
            <div><b>{{ $label }}</b>@if($description)<span>{{ $description }}</span>@endif</div>
        </a>
    @endforeach
</nav>

<section class="dashboard-panel" aria-labelledby="dashboard-incomes">
    <header class="panel-heading">
        <h2 id="dashboard-incomes"><x-ui-icon name="bars" /> Ingresos y costos por mes</h2>
        <a class="panel-link" href="{{ route('estados', $periodo->parametros()) }}">Estados financieros <x-ui-icon name="chevron" /></a>
    </header>
    @include('dashboard-income-chart', ['meses' => $resultadosMensuales])
</section>
@endsection
