@props(['fuente', 'id' => null])
<span>{{ $fuente->referencia }}</span>
@if($fuente->importe !== null)<strong>${{ number_format($fuente->importe, 2) }}</strong>@endif
@if($fuente->fecha)<span class="muted">{{ $fuente->fecha }}</span>@endif
@if($fuente->url)<a href="{{ $fuente->url }}" target="_blank" rel="noopener noreferrer">Consultar fuente</a>@endif
@if($fuente->archivo)<a href="{{ route('fuentes.archivo', $id ?? $fuente->id) }}">Abrir documento</a>@endif
