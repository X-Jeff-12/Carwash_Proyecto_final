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

<div class="dashboard-panels">
    {{-- Panel de ingresos --}}
    <section class="dashboard-panel" aria-labelledby="dashboard-incomes">
        <header class="panel-heading">
            <h2 id="dashboard-incomes"><x-ui-icon name="bars" /> Ingresos y costos por mes</h2>
            <a class="panel-link" href="{{ route('estados', $periodo->parametros()) }}">Estados financieros <x-ui-icon name="chevron" /></a>
        </header>
        @include('dashboard-income-chart', ['meses' => $resultadosMensuales])
    </section>

    {{-- Panel de costos por servicio --}}
    <section class="dashboard-panel" aria-labelledby="dashboard-costs">
        <header class="panel-heading">
            <h2 id="dashboard-costs"><x-ui-icon name="cost" /> Rentabilidad por servicio</h2>
            <a class="panel-link" href="{{ route('costos', $periodoMargenes->parametros()) }}">Ver detalle <x-ui-icon name="chevron" /></a>
        </header>
        @if(!empty($costos['filas']))
            @if($costos['usaReferencia'])
                <p class="muted">Costeo de referencia del {{ \Illuminate\Support\Carbon::parse($periodoMargenes->desde)->format('d/m/Y') }} al {{ \Illuminate\Support\Carbon::parse($periodoMargenes->hasta)->format('d/m/Y') }}.</p>
            @endif
            <div class="cost-summary-table">
                <table>
                    <thead>
                        <tr>
                            <th>Servicio</th>
                            <th style="text-align:right">Precio</th>
                            <th style="text-align:right">Costo</th>
                            <th style="text-align:right">Margen</th>
                            <th style="text-align:right">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($costos['filas'] as $fila)
                            @php
                                $pct = $fila['precio'] > 0 ? ($fila['margen'] / $fila['precio']) * 100 : 0;
                            @endphp
                            <tr>
                                <td>{{ $fila['nombre'] }}</td>
                                <td style="text-align:right">${{ number_format($fila['precio'], 2) }}</td>
                                <td style="text-align:right">${{ number_format($fila['costo'], 2) }}</td>
                                <td style="text-align:right; color: {{ $fila['margen'] >= 0 ? '#3af0c6' : '#ffabb7' }}">${{ number_format($fila['margen'], 2) }}</td>
                                <td style="text-align:right">
                                    <span class="tag" style="background: {{ $pct >= 50 ? '#0cae8e33' : ($pct >= 30 ? '#b9882933' : '#d66b7c33') }}; color: {{ $pct >= 50 ? '#3af0c6' : ($pct >= 30 ? '#ffd474' : '#ffabb7') }}">
                                        {{ number_format($pct, 1) }}%
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p style="padding:1rem;opacity:.6">El período seleccionado carece de volumen para calcular el margen.</p>
        @endif
    </section>

</div>

{{-- Estilos adicionales para tabla de costos --}}
<style>
.cost-summary-table { padding: 0 .75rem .75rem; overflow-x: auto; }
.cost-summary-table table { width: 100%; border-collapse: collapse; font-size: clamp(.75rem, .9vw, .88rem); }
.cost-summary-table th { text-align: left; padding: .5rem .6rem; border-bottom: 1px solid #264764; background: #12304a; color: #bdd9ef; font-weight: 600; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
.cost-summary-table td { padding: .45rem .6rem; border-bottom: 1px solid #0d2740; }
.cost-summary-table tbody tr:hover { background: #0a1f3522; }
.dashboard-panel .muted { color: var(--wash-muted); }
.cost-summary-table .tag { font-size: .72rem; padding: .15rem .45rem; border-radius: 4px; font-weight: 600; }

@media print {
    .cost-summary-table th { color: #333; background: #eee; border-color: #ccc; }
    .cost-summary-table td { border-color: #ddd; color: black; }
}
</style>
@endsection
