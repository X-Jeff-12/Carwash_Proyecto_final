@props(['busqueda', 'etiqueta', 'parametros' => []])

<form class="record-search hide-print" method="GET" action="{{ url()->current() }}" role="search" aria-label="{{ $etiqueta }}">
    @foreach($parametros as $nombre => $valor)
        <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
    @endforeach
    <label>{{ $etiqueta }}
        <input type="search" name="q" value="{{ $busqueda }}" maxlength="150">
    </label>
    <button type="submit" class="btn sec sm">Buscar</button>
    @if($busqueda !== '')
        <a class="btn sec sm" href="{{ url()->query(url()->current(), $parametros) }}">Limpiar</a>
    @endif
</form>
