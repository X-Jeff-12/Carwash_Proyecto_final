@extends('layouts.app')

@section('content')
<header class="dashboard-hero">
    <h1>Panel de control <span>Car Wash Hernández</span></h1>
    <p>Registro contable, costos y evaluación de inversiones con base en la información de octubre de 2026.</p>
    <div class="dashboard-meta">
        <span>Laravel · PostgreSQL</span>
        <span>Proyecto académico integrado</span>
        <span>Gestión financiera</span>
    </div>
</header>

@php
    $metrics = [
        ['Ingresos en libros', '$'.number_format($est['totales']['ingresos'], 2), 'blue', 'wash', 'bars'],
        ['Costos del período', '$'.number_format($est['totales']['costos'], 2), 'violet', 'coins', 'coins'],
        ['Resultado del período', '$'.number_format($est['utilidad'], 2), $est['utilidad'] >= 0 ? 'green' : 'red', 'trend', 'trend'],
        ['Volumen de referencia', number_format($c['q'], 0).' vehículos', 'gold', 'car', 'car'],
    ];

    // Shortcuts diferenciados por rol
    $shortcuts = [
        ['Libro diario', 'Asientos con partida doble', 'book', route('diario')],
        ['Costos por servicio', 'MD, MOD, CIF y punto de partida para inversión', 'cost', route('costos')],
        ['Estados financieros', 'ER, BG y estado de resultados', 'bars', route('estados')],
        ['Comparar inversiones', 'VPN, TIR, CAUE, B/C y viabilidad', 'bars', route('comparar')],
    ];
    if(auth()->user()->isAdmin()){
        $shortcuts[] = ['Evidencias', 'Adjuntar comprobantes y entrevistas', 'evidence', route('fuentes')];
        $shortcuts[] = ['Gestión de usuarios', 'Administrar cuentas y roles', 'users', route('usuarios.index')];
    } else {
        $shortcuts[] = ['Diagnóstico', 'Conciliar ingresos y fuentes pendientes', 'search', route('diagnostico')];
        $shortcuts[] = ['Informe / imprimir', 'Generar reportes en PDF', 'file', route('reportes')];
    }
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

<div class="dashboard-panels">
    {{-- Panel de ingresos --}}
    <section class="dashboard-panel" aria-labelledby="dashboard-incomes">
        <header class="panel-heading">
            <h2 id="dashboard-incomes"><x-ui-icon name="bars" /> Ingresos en libros</h2>
            <a class="panel-link" href="{{ route('estados') }}">Estados financieros <x-ui-icon name="chevron" /></a>
        </header>
        @include('dashboard-income-chart', ['accounts' => $est['ingresos']])
    </section>

    {{-- Panel de costos por servicio --}}
    <section class="dashboard-panel" aria-labelledby="dashboard-costs">
        <header class="panel-heading">
            <h2 id="dashboard-costs"><x-ui-icon name="cost" /> Rentabilidad por servicio</h2>
            <a class="panel-link" href="{{ route('costos') }}">Ver detalle <x-ui-icon name="chevron" /></a>
        </header>
        @if(!empty($costos['filas']))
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
            <p style="padding:1rem;opacity:.6">No hay datos de costos aún.</p>
        @endif
    </section>

    {{-- Panel de accesos principales --}}
    <section class="dashboard-panel" aria-labelledby="dashboard-shortcuts">
        <header class="panel-heading">
            <h2 id="dashboard-shortcuts"><x-ui-icon name="layers" /> Accesos principales</h2>
        </header>
        <div class="dashboard-shortcuts">
            @foreach($shortcuts as [$label, $description, $icon, $url])
                <a class="dashboard-shortcut {{ $icon === 'cost' ? 'shortcut-highlight' : '' }}" href="{{ $url }}">
                    <x-ui-icon :name="$icon" />
                    <b>{{ $label }}</b>
                    <span>{{ $description }}</span>
                </a>
            @endforeach
        </div>
    </section>
</div>

{{-- Estilos adicionales para tabla de costos --}}
<style>
.cost-summary-table { padding: 0 .75rem .75rem; overflow-x: auto; }
.cost-summary-table table { width: 100%; border-collapse: collapse; font-size: clamp(.75rem, .9vw, .88rem); }
.cost-summary-table th { text-align: left; padding: .5rem .6rem; border-bottom: 1px solid #1a3a5c; color: #7eb4de; font-weight: 600; font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; }
.cost-summary-table td { padding: .45rem .6rem; border-bottom: 1px solid #0d2740; }
.cost-summary-table tbody tr:hover { background: #0a1f3522; }
.cost-summary-table .tag { font-size: .72rem; padding: .15rem .45rem; border-radius: 4px; font-weight: 600; }

@media print {
    .cost-summary-table th { color: #333; border-color: #ccc; }
    .cost-summary-table td { border-color: #ddd; color: black; }
}
</style>
@endsection
