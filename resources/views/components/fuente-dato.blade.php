@props(['fuente', 'id' => null])
<span>{{ $fuente->referencia }}</span>
@if($fuente->importe !== null)<strong>${{ number_format($fuente->importe, 2) }}</strong>@endif
@if($fuente->fecha)<span class="muted">{{ $fuente->fecha }}</span>@endif
<x-enlaces-evidencia :fuente="$fuente" :id="$id" />
