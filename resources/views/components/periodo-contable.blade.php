@props(['periodo'])

<form method="GET" action="{{ url()->current() }}" class="card f periodo-contable hide-print" aria-label="Período contable">
    <label>Desde <input type="date" name="desde" value="{{ $periodo->desde }}" required></label>
    <label>Hasta <input type="date" name="hasta" value="{{ $periodo->hasta }}" required></label>
    <div class="actions">
        <button class="btn sec" type="submit">Aplicar período</button>
        @if(request()->hasAny(['desde', 'hasta']))
            <a class="btn sec" href="{{ url()->current() }}">Período configurado</a>
        @endif
    </div>
</form>
