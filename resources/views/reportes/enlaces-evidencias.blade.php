@if($informe['fuentes']->contains(fn ($fuente) => $fuente->archivo || \App\Models\Fuente::enlacesComerciales($fuente->url)))
    <ul class="reporte-documentos">
        @foreach($informe['fuentes'] as $fuente)
            @if($fuente->archivo || \App\Models\Fuente::enlacesComerciales($fuente->url))
                <li>
                    <strong>Fuente #{{ $fuente->id }}</strong>
                    @if($fuente->anexo)<span> · {{ $fuente->anexo }}</span>@endif
                    <x-enlaces-evidencia :fuente="$fuente" />
                </li>
            @endif
        @endforeach
    </ul>
@endif
