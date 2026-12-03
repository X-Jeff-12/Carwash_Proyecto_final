@props(['decision'])

@if($decision)
    <div class="card">
        <strong>{{ $decision->nombre }}</strong>
        <p class="muted">TMAR {{ number_format($decision->tmar, 2) }}% · {{ \App\Models\DecisionInversion::METODOS[$decision->metodo_dep] }} · Costos del {{ $decision->referencia_desde }} al {{ $decision->referencia_hasta }}</p>
        <div class="actions hide-print">
            <a class="btn sec sm" href="{{ route('decisiones.index') }}">Ver decisiones</a>
            @if(auth()->user()->isEditor())
                <a class="btn sec sm" href="{{ route('decisiones.editar', $decision) }}">Editar parámetros de evaluación</a>
            @endif
        </div>
    </div>
@else
    <p class="card">Selecciona una decisión desde <a href="{{ route('decisiones.index') }}">Decisiones de inversión</a>.</p>
@endif
