@props(['periodo', 'decision' => null])
@php
    $accionPeriodo = request()->routeIs('escenario') ? route(request()->route('pagina')) : url()->current();
@endphp

<form method="GET" action="{{ $accionPeriodo }}" class="card f periodo-contable hide-print" aria-label="Período contable">
    @if($decision)<input type="hidden" name="decision" value="{{ $decision->id }}">@endif
    <label>Desde <input type="date" name="desde" value="{{ $periodo->desde }}" required></label>
    <label>Hasta <input type="date" name="hasta" value="{{ $periodo->hasta }}" required></label>
    <div class="actions">
        <button class="btn sec" type="submit">Aplicar período</button>
        @if(request()->hasAny(['desde', 'hasta']))
            <a class="btn sec" href="{{ $decision ? url()->query($accionPeriodo, ['decision' => $decision->id]) : $accionPeriodo }}">Período configurado</a>
        @endif
    </div>
</form>
