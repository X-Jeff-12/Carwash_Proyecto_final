@extends('layouts.app')
@section('title', 'Decisiones de inversión')

@section('content')
<h1>Decisiones de inversión</h1>
<p class="lead">Elige una decisión para consultar sus alternativas y resultados.</p>

@if(auth()->user()->isEditor())
    <div class="actions">
        <a class="btn" href="{{ route('decisiones.crear') }}">Nueva decisión</a>
    </div>
@endif

<x-busqueda-registros :busqueda="$busqueda" etiqueta="Nombre de la decisión" />

@forelse($decisiones as $item)
    <section class="card">
        <h2>{{ $item->nombre }}</h2>
        @if($item->descripcion)<p>{{ $item->descripcion }}</p>@endif
        <p class="muted">
            {{ trans_choice('{1} :count alternativa|[0,*] :count alternativas', $item->alternativas_count) }}
            · TMAR {{ number_format($item->tmar, 2) }}%
            · Costos del {{ $item->referencia_desde }} al {{ $item->referencia_hasta }}
        </p>
        <div class="actions">
            <a class="btn sec" href="{{ route('catalogo', ['modulo' => 'alternativas', 'decision' => $item->id]) }}">Alternativas</a>
            <a class="btn sec" href="{{ route('evaluacion', ['decision' => $item->id]) }}">Evaluación</a>
            <a class="btn sec" href="{{ route('comparar', ['decision' => $item->id]) }}">Comparar</a>
            @if(auth()->user()->isEditor())
                <a class="btn sec" href="{{ route('decisiones.editar', $item) }}">Editar decisión</a>
                <button class="btn danger" type="button" data-eliminar-propuesta
                    data-nombre="{{ $item->nombre }}" data-accion="{{ route('decisiones.eliminar', $item) }}">Eliminar</button>
            @endif
        </div>
    </section>
@empty
    <p class="card">{{ $busqueda !== '' ? 'No hay decisiones que coincidan con la búsqueda.' : 'Aún no hay decisiones de inversión registradas.' }}</p>
@endforelse

@if($decisiones->hasPages())
    <div class="pagination">
        @if($decisiones->previousPageUrl())<a href="{{ $decisiones->previousPageUrl() }}">← Anterior</a>@endif
        <span>Página {{ $decisiones->currentPage() }} de {{ $decisiones->lastPage() }}</span>
        @if($decisiones->nextPageUrl())<a href="{{ $decisiones->nextPageUrl() }}">Siguiente →</a>@endif
    </div>
@endif
@if(auth()->user()->isEditor() && $decisiones->isNotEmpty())
    <dialog id="eliminar-propuesta" class="form-dialog" aria-labelledby="titulo-eliminar-propuesta">
        <h2 id="titulo-eliminar-propuesta">¿Estás seguro de que quieres eliminar esta propuesta?</h2>
        <p><strong data-nombre-propuesta></strong></p>
        <form method="POST">
            @csrf
            @method('DELETE')
            <div class="actions">
                <button class="btn sec" type="button" data-cancelar-eliminacion autofocus>Cancelar</button>
                <button class="btn danger" type="submit" name="confirmar" value="1">Eliminar</button>
            </div>
        </form>
    </dialog>
    @push('scripts')
        <script defer src="{{ asset('js/decisiones.js') }}?v={{ filemtime(public_path('js/decisiones.js')) }}"></script>
    @endpush
@endif
@endsection
