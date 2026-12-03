@props(['fuente', 'id' => null])

@foreach(\App\Models\Fuente::enlacesComerciales($fuente->url) as $etiqueta => $url)
    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $etiqueta }}</a>
@endforeach
@if($fuente->archivo)
    <a href="{{ route('fuentes.archivo', $id ?? $fuente->id) }}" target="_blank" rel="noopener">Abrir documento</a>
@endif
