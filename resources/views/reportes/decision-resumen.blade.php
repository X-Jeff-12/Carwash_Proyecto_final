@if($decision)
    <p><strong>{{ $decision->nombre }}</strong></p>
    @if($decision->descripcion)<p>{{ $decision->descripcion }}</p>@endif
    <p>TMAR {{ number_format($decision->tmar, 2) }}%
        · {{ \App\Models\DecisionInversion::METODOS[$decision->metodo_dep] }}
        · Costos de referencia del {{ $decision->referencia_desde }} al {{ $decision->referencia_hasta }}.</p>
    @if($inversion['comparacion'])
        <p>Mayor VPN en el horizonte común de {{ $inversion['comparacion']['horizonte'] }} años
            <strong>{{ $inversion['comparacion']['mejor_vpn']['alt']['nombre'] }}</strong>.</p>
        @unless($inversion['comparacion']['ganador'])
            <p>Ninguna opción alcanza un VPN positivo con los supuestos actuales.</p>
        @endunless
    @endif
    @if($inversion['borradores'])
        <p>Alternativas por completar {{ $inversion['borradores'] }}.</p>
    @endif
    @foreach($inversion['errores'] as $error)<p>{{ $error }}</p>@endforeach
    @unless($inversion['evals'])<p>La decisión aún no tiene alternativas evaluables.</p>@endunless
@else
    <p>Aún no se ha registrado una decisión de inversión.</p>
@endif
