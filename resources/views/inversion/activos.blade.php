@extends('layouts.app')
@section('content')
<h1>Depreciación de equipos</h1>
<p class="lead">El ajuste contable usa el método configurado en Empresa. Los cuadros anuales permiten comparar los tres métodos.</p>
<x-periodo-contable :periodo="$periodo" />
<div class="card">
    <h2>Ajustes del período</h2>
    <p>Método vigente {{ ['lr' => 'Línea recta', 'sda' => 'Suma de dígitos', 'ddb' => 'Saldo decreciente doble'][$metodo] ?? $metodo }}.</p>
    <p class="muted">Se reconoce desde el primer mes completo de uso. La depreciación acumulada previa reduce el saldo que se distribuye entre los meses restantes. Se conservan los ajustes históricos.</p>
    @if($plan['omitidos'])
        <p class="noticia">Faltan datos para calcular el ajuste de {{ implode(' y ', $plan['omitidos']) }}.</p>
    @endif
    @if($registrados->isNotEmpty())
        <div class="scroll"><table><thead><tr><th>Fecha</th><th>Asiento registrado</th><th class="num">Importe</th></tr></thead><tbody>
        @foreach($registrados as $asiento)
            <tr>
                <td>{{ $asiento->fecha }}</td>
                <td><a href="{{ route('diario', ['asiento' => $asiento->id]) }}">Asiento #{{ $asiento->id }}</a>
                    @if($asiento->origen === 'auto_dep_legacy') · Estimación histórica @endif
                </td>
                <td class="num">${{ number_format($asiento->debe, 2) }}</td>
            </tr>
        @endforeach
        </tbody></table></div>
    @else
        <p>El período todavía no tiene ajustes registrados.</p>
    @endif
    @if($plan['importes'])
        <p>Depreciación calculada para el período ${{ number_format(array_sum($plan['importes']), 2) }}.</p>
        <p class="muted">El sistema actualiza los asientos del período configurado al guardar un activo o la configuración de Empresa.</p>
    @endif
</div>
@forelse($activos as $item)<div class="card"><h2>{{ $item['a']->nombre }}</h2><p>Coste: <b>${{ number_format($item['a']->costo,2) }}</b> · Vida útil: {{ $item['a']->vida_util }} años · Salvamento: ${{ number_format($item['a']->valor_salvamento,2) }} · Nivel {{ $item['a']->nivel }}</p>
@foreach($item['tablas'] as $nombre=>$rows)<details><summary>{{ $nombre }}</summary><div class="scroll"><table><thead><tr><th>Año</th><th class="num">Dep. del año</th><th class="num">Dep. acumulada</th><th class="num">Valor en libros</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['anio'] }}</td><td class="num">{{ number_format($row['dep'],2) }}</td><td class="num">{{ number_format($row['acum'],2) }}</td><td class="num">{{ number_format($row['libro'],2) }}</td></tr>@endforeach</tbody></table></div></details>@endforeach
</div>@empty<div class="card">Sin activos.</div>@endforelse
@endsection
