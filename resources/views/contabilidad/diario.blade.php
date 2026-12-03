@extends('layouts.app')
@section('content')
<h1>Libro diario · Partida doble</h1><p class="lead">Registra operaciones normales, ajustes o cierres. El Debe y Haber deben coincidir. Los asientos importados conservan su nivel de evidencia.</p>
<x-periodo-contable :periodo="$periodo" :busqueda="$busqueda" />
@if(auth()->user()->isEditor() && empty($esSimulacion))
<section class="card" id="nuevo-asiento" aria-labelledby="titulo-nuevo-asiento">
    <h2 id="titulo-nuevo-asiento">Nuevo asiento</h2>
    <form method="POST" action="{{ route('diario.guardar', $periodo->parametros()) }}">
        @csrf
        <div class="f">
            <label>Fecha<input type="date" name="fecha" value="{{ old('fecha', $periodo->hasta) }}" required></label>
            <label>Tipo
                <select name="tipo">
                    @foreach(['normal' => 'Normal', 'ajuste' => 'Ajuste', 'cierre' => 'Cierre'] as $tipo => $etiqueta)
                        <option value="{{ $tipo }}" @selected(old('tipo', 'normal') === $tipo)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <label>Nivel de evidencia
                <select name="nivel">
                    @foreach(config('sic.niveles') as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected(old('nivel', 'estimado') === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </label>
            <label>Fuente
                <select name="fuente_id">
                    <option value="">Sin respaldo documental</option>
                    @foreach($fuentes as $f)
                        <option value="{{ $f->id }}" @selected((string) old('fuente_id') === (string) $f->id)>#{{ $f->id }} · {{ Str::limit($f->descripcion, 65) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="full">Descripción del hecho económico<input name="descripcion" value="{{ old('descripcion') }}" placeholder="Ej. pago de alquiler de noviembre" required></label>
        </div>
        <div class="scroll">
            <table class="diario-lineas">
                <thead><tr><th scope="col">Fila</th><th scope="col">Cuenta</th><th scope="col">Debe ($)</th><th scope="col">Haber ($)</th><th scope="col">Acción</th></tr></thead>
                <tbody data-lineas-diario>
                    @for($i = 0; $i < min(100, max(2, count((array) old('cuenta', [])))); $i++)
                        @include('contabilidad.linea-diario', ['i' => $i, 'usarAnteriores' => true])
                    @endfor
                </tbody>
            </table>
        </div>
        <template id="plantilla-linea-diario">
            @include('contabilidad.linea-diario', ['i' => 2, 'usarAnteriores' => false])
        </template>
        <div class="actions">
            <button type="button" class="btn sec sm" data-agregar-fila>+ Agregar fila</button>
            <button type="button" class="btn sec sm" data-abrir-cuenta>+ Crear cuenta contable</button>
        </div>
        <p class="muted" role="status" data-aviso-cuenta hidden></p>
        <button type="submit" class="btn">Registrar asiento</button>
    </form>
</section>
@include('contabilidad.nueva-cuenta')
@push('scripts')
    <script defer src="{{ asset('js/libro-diario.js') }}?v={{ filemtime(public_path('js/libro-diario.js')) }}"></script>
@endpush
@endif
<h2>Asientos registrados</h2>
@if(empty($esSimulacion))
    <x-busqueda-registros :busqueda="$busqueda" etiqueta="Descripción, cuenta o código" :parametros="$periodo->parametros()" />
@endif
@forelse($asientos as $a)
<div class="card"><div class="actions" style="justify-content:space-between"><b>#{{ $a->id }} · {{ $a->fecha }} · {{ $a->descripcion }}</b><span class="tag">{{ config('sic.niveles.'.$a->nivel, $a->nivel) }}</span></div><p class="muted">Tipo: {{ $a->tipo }} @if($a->origen) · Origen: {{ $a->origen }} @endif @if($a->fuente_id) · Fuente #{{ $a->fuente_id }} @endif</p>
<div class="scroll"><table><thead><tr><th>Cuenta</th><th class="num">Debe</th><th class="num">Haber</th></tr></thead><tbody>
@foreach($movs[$a->id]??[] as $m)<tr><td>{{ $m->cuenta }} · {{ $m->nombre }}</td><td class="num">{{ number_format($m->debe,2) }}</td><td class="num">{{ number_format($m->haber,2) }}</td></tr>@endforeach
</tbody></table></div>
@if(auth()->user()->isEditor() && empty($esSimulacion))
@if(!$a->origen)<form method="POST" action="{{ route('diario.borrar',$a->id) }}" onsubmit="return confirm('¿Eliminar asiento y todos sus movimientos?')">@csrf @method('DELETE')<button class="btn danger sm">Borrar asiento</button></form>@else<span class="muted">Asiento automático o enlazado: eliminación restringida</span>@endif
@endif
</div>
@empty<div class="card">{{ $busqueda !== '' ? 'No hay asientos que coincidan con la búsqueda.' : 'No hay asientos en el período.' }}</div>@endforelse
@if(empty($esSimulacion))<div class="pagination">@if($asientos->previousPageUrl())<a href="{{ $asientos->previousPageUrl() }}">← Anterior</a>@endif <span>Página {{ $asientos->currentPage() }} de {{ $asientos->lastPage() }}</span>@if($asientos->nextPageUrl())<a href="{{ $asientos->nextPageUrl() }}">Siguiente →</a>@endif</div>@endif
@endsection
