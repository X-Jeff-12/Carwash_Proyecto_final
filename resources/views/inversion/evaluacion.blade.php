@extends('layouts.app')
@section('content')
<h1>Evaluación económica de alternativas</h1>
<x-decision-contexto :decision="$decision" />
@if(count($evals) > 1)
    <p><a class="btn sec" href="{{ route('comparar', ['decision' => $decision->id]) }}">Comparar alternativas</a></p>
@endif
@if($borradores)<p class="muted">Alternativas por completar {{ $borradores }}.</p>@endif
@foreach($errores as $error)<div class="banner danger">{{ $error }}</div>@endforeach
@forelse($evals as $e)
    @php
        $vpn = $e['indicadores']['vpn'];
        $tir = $e['indicadores']['tir'];
        $equilibrio = $e['equilibrio_lavados'];
        $campos = config('sic.modulos.alternativas.campos');
    @endphp
    <section class="card">
        <h2>{{ $e['alt']['nombre'] }}</h2>
        <p>{{ $e['alt']['descripcion'] }}</p>
        <p>{{ $e['serv']['nombre'] }} · {{ $e['n'] }} años · {{ config('sic.niveles.'.$e['alt']['nivel'], $e['alt']['nivel']) }}</p>
        <div class="grid">
            <div class="stat"><span>Inversión inicial</span><b>${{ number_format($e['alt']['costo_inicial'], 2) }}</b></div>
            <div class="stat"><span>Flujo neto anual de operación</span><b>${{ number_format($e['ingreso'] - $e['costo'], 2) }}</b></div>
            <div class="stat"><span>Valor presente neto (VPN)</span><b>${{ number_format($vpn, 2) }}</b></div>
            <div class="stat"><span>Tasa interna de retorno (TIR)</span><b>{{ $tir === null ? 'No calculable' : number_format($tir * 100, 2).'%' }}</b></div>
            <div class="stat"><span>Servicios mínimos al mes para VPN ≥ 0</span><b>{{ $equilibrio === null ? 'No determinado' : number_format(ceil($equilibrio), 0) }}</b></div>
        </div>
        <h3>Precio y costos utilizados</h3>
        <ul>
            <li>Precio proyectado ${{ number_format($e['precio_proyectado'], 2) }} · {{ $e['alt']['precio_proyectado'] !== null ? 'Guardado en la alternativa' : 'Catálogo de servicios' }}.
                @if($e['precio_actual'] > 0) Precio actual ${{ number_format($e['precio_actual'], 2) }}. Ingreso adicional ${{ number_format($e['precio_unitario'], 2) }} por servicio. @endif
            </li>
            <li>Costo variable ${{ number_format($e['cv_unit'], 2) }} por servicio ·
                {{ $e['alt']['costo_por_servicio'] !== null ? 'Estimado en la alternativa' : ($e['serv']['es_adicional'] ? 'Sin costo unitario asignado' : 'Materiales y mano de obra del período') }}.</li>
            <li>{{ number_format($e['lavados_anio'], 0) }} servicios al año. Ingreso anual ${{ number_format($e['ingreso'], 2) }} y costo anual ${{ number_format($e['costo'], 2) }}.</li>
        </ul>
        <h3>Fuentes vinculadas</h3>
        @if($e['fuentes'])
            <ul>
                @foreach($e['fuentes'] as $fuente)
                    <li><strong>{{ $campos[$fuente->campo][0] ?? $fuente->campo }}</strong> ·
                        <x-fuente-dato :fuente="$fuente" :id="$fuente->fuente_id" /><br><small>{{ $fuente->descripcion }}</small></li>
                @endforeach
            </ul>
        @else
            <p class="muted">Sin fuentes relacionadas a los campos clave.</p>
        @endif
        <details>
            <summary>Otros indicadores y flujo anual</summary>
            <div class="scroll"><table>
                <thead><tr><th>Indicador</th><th class="num">Resultado</th></tr></thead>
                <tbody>
                    <tr><td>Beneficio anual equivalente (CAUE)</td><td class="num">${{ number_format($e['indicadores']['caue'], 2) }}</td></tr>
                    <tr><td>Relación beneficio/costo (B/C)</td><td class="num">{{ $e['indicadores']['bc'] === null ? 'No calculable' : number_format($e['indicadores']['bc'], 2) }}</td></tr>
                    <tr><td>TIR verdadera (TIRV)</td><td class="num">{{ $e['indicadores']['tirv'] === null ? 'No calculable' : number_format($e['indicadores']['tirv'] * 100, 2).'%' }}</td></tr>
                    <tr><td>Vida económica estimada</td><td class="num">{{ $e['vida_eco_anio'] }} años</td></tr>
                </tbody>
            </table></div>
            <div class="scroll"><table>
                <thead><tr><th>Año</th><th class="num">Ingreso</th><th class="num">Costo</th><th class="num">Flujo de operación</th><th class="num">Salvamento</th><th class="num">Flujo neto</th></tr></thead>
                <tbody>
                    <tr><td>0</td><td colspan="4">Inversión inicial</td><td class="num">{{ number_format($e['flujo'][0], 2) }}</td></tr>
                    @foreach($e['filas'] as $fila)
                        <tr><td>{{ $fila['anio'] }}</td>
                            @foreach(['ingreso','costo','fne','salv'] as $campo)<td class="num">{{ number_format($fila[$campo], 2) }}</td>@endforeach
                            <td class="num">{{ number_format($e['flujo'][$fila['anio']], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        </details>
        <details>
            <summary>Cuadros de depreciación</summary>
            @foreach($e['deps'] as $dep)
                <h3>{{ $dep['nombre'] }}</h3>
                <div class="scroll"><table>
                    <thead><tr><th>Año</th><th class="num">Depreciación</th><th class="num">Acumulada</th><th class="num">Valor en libros</th></tr></thead>
                    <tbody>@foreach($dep['cuadro'] as $fila)
                        <tr><td>{{ $fila['anio'] }}</td>
                            @foreach(['dep', 'acum', 'libro'] as $campo)<td class="num">{{ number_format($fila[$campo], 2) }}</td>@endforeach
                        </tr>
                    @endforeach</tbody>
                </table></div>
            @endforeach
        </details>
    </section>
@empty
    <div class="card">Aún no hay alternativas evaluables.
        <a href="{{ route('catalogo', ['modulo' => 'alternativas', 'decision' => $decision?->id]) }}">Consultar el registro de alternativas</a>.
    </div>
@endforelse
@endsection
