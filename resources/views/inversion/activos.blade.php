@extends('layouts.app')
@section('content')
<h1>Depreciación de equipos</h1>
<p class="lead">Consulta los ajustes registrados y compara los métodos de depreciación por equipo.</p>
<x-periodo-contable :periodo="$periodo" />
@if(auth()->user()->isEditor())
    <section class="card" aria-labelledby="aplicar-depreciacion">
        <h2 id="aplicar-depreciacion">Aplicar ajuste contable</h2>
        <p>Actualiza los asientos automáticos del período indicado con el método seleccionado.</p>
        <form method="POST" action="{{ route('activos.depreciacion.aplicar') }}" class="f">
            @csrf
            <label>Inicio del período de ajuste
                <input type="date" name="periodo_inicio" value="{{ old('periodo_inicio', $periodoAjuste->desde) }}" required>
                @error('periodo_inicio', 'depreciacion')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <label>Fin del período de ajuste
                <input type="date" name="periodo_fin" value="{{ old('periodo_fin', $periodoAjuste->hasta) }}" required>
                @error('periodo_fin', 'depreciacion')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <label>Método de depreciación contable
                <select name="metodo_dep" required>
                    @foreach(\App\Models\DecisionInversion::METODOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(old('metodo_dep', $metodo) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
                @error('metodo_dep', 'depreciacion')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <div class="full"><button class="btn">Aplicar ajuste</button></div>
        </form>
    </section>
@endif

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
    @endif
</div>
@forelse($activos as $item)<div class="card"><h2>{{ $item['a']->nombre }}</h2><p>Coste: <b>${{ number_format($item['a']->costo,2) }}</b> · Vida útil: {{ $item['a']->vida_util }} años · Salvamento: ${{ number_format($item['a']->valor_salvamento,2) }} · Nivel {{ config('sic.niveles.'.$item['a']->nivel, $item['a']->nivel) }}</p>
@foreach($item['tablas'] as $nombre=>$rows)<details><summary>{{ $nombre }}</summary><div class="scroll"><table><thead><tr><th>Año</th><th class="num">Dep. del año</th><th class="num">Dep. acumulada</th><th class="num">Valor en libros</th></tr></thead><tbody>@foreach($rows as $row)<tr><td>{{ $row['anio'] }}</td><td class="num">{{ number_format($row['dep'],2) }}</td><td class="num">{{ number_format($row['acum'],2) }}</td><td class="num">{{ number_format($row['libro'],2) }}</td></tr>@endforeach</tbody></table></div></details>@endforeach
</div>@empty<div class="card">Sin activos.</div>@endforelse
@endsection
