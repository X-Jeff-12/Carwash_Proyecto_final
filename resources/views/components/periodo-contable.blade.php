@props(['periodo', 'decision' => null, 'busqueda' => null])
@php
    $accion = request()->routeIs('escenario') ? route(request()->route('pagina')) : url()->current();
    $parametros = $decision ? ['decision' => $decision->id] : [];
    if ($busqueda) $parametros['q'] = $busqueda;
    $predeterminado = \App\Services\PeriodoContable::predeterminado();
@endphp

<form method="GET" action="{{ $accion }}" class="periodo-contable hide-print" aria-label="Período contable">
    @foreach($parametros as $nombre => $valor)
        <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
    @endforeach
    <label>Desde <input type="date" name="desde" value="{{ $periodo->desde }}" required></label>
    <label>Hasta <input type="date" name="hasta" value="{{ $periodo->hasta }}" required></label>
    <button class="btn sec sm" type="submit">Aplicar</button>
    @if($periodo != $predeterminado)
        <a class="btn sec sm" href="{{ url()->query($accion, $parametros) }}">Período inicial</a>
    @endif
    @php($referencia = \App\Services\PeriodoContable::referencia(\App\Services\ContabilidadService::cfg()))
    @if($periodo != $referencia && $referencia != $predeterminado && request()->routeIs('dashboard', 'costos', 'diagnostico'))
        <a class="btn sec sm" href="{{ url()->query($accion, $parametros + $referencia->parametros()) }}">Período de referencia</a>
    @endif
</form>
