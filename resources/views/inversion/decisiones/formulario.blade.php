@extends('layouts.app')
@section('title', $decision->exists ? 'Editar decisión' : 'Nueva decisión')

@section('content')
<h1>{{ $decision->exists ? 'Editar decisión de inversión' : 'Nueva decisión de inversión' }}</h1>
<p class="lead">Estos parámetros se aplican a todas las alternativas de esta decisión.</p>
<form class="card" method="POST" action="{{ $decision->exists ? route('decisiones.actualizar', $decision) : route('decisiones.guardar') }}">
    @csrf
    @if($decision->exists) @method('PUT') @endif
    <div class="f">
        <label class="full">Nombre
            <input name="nombre" value="{{ old('nombre', $decision->nombre) }}" maxlength="500" required>
        </label>
        <label class="full">Objetivo o descripción
            <textarea name="descripcion" rows="3" maxlength="5000">{{ old('descripcion', $decision->descripcion) }}</textarea>
        </label>
        <label>TMAR (%)
            <input type="number" name="tmar" min="0" max="100" step="0.01" value="{{ old('tmar', number_format($decision->tmar, 2, '.', '')) }}" required>
        </label>
        <label>Método de depreciación
            <select name="metodo_dep" required>
                @foreach(\App\Models\DecisionInversion::METODOS as $clave => $metodo)
                    <option value="{{ $clave }}" @selected(old('metodo_dep', $decision->metodo_dep) === $clave)>{{ $metodo }}</option>
                @endforeach
            </select>
        </label>
        <label>Costos desde
            <input type="date" name="referencia_desde" value="{{ old('referencia_desde', $decision->referencia_desde) }}" required>
        </label>
        <label>Costos hasta
            <input type="date" name="referencia_hasta" value="{{ old('referencia_hasta', $decision->referencia_hasta) }}" required>
        </label>
    </div>
    @if($fuentes->isNotEmpty())
        <details class="card" @if($trazas->isNotEmpty()) open @endif>
            <summary>Fuentes de los parámetros</summary>
            <div class="f">
                @php($seleccion = session()->hasOldInput() ? (array) old('fuentes.tmar', []) : $trazas->get('tmar', collect())->pluck('fuente_id')->all())
                <label>Fuentes de la TMAR
                    <select name="fuentes[tmar][]" multiple>
                        @foreach($fuentes as $fuente)
                            <option value="{{ $fuente->id }}" @selected(in_array($fuente->id, $seleccion))>#{{ $fuente->id }} · {{ Str::limit($fuente->descripcion, 70) }}</option>
                        @endforeach
                    </select>
                    <small>Ctrl + clic para seleccionar varias.</small>
                </label>
            </div>
        </details>
    @endif
    @unless($decision->exists)
        <h2>Alternativas iniciales</h2>
        <p class="muted">Puedes guardar la decisión vacía. Los nombres que agregues quedarán como borradores hasta completar sus datos.</p>
        <div id="alternativas-iniciales">
            @foreach((array) old('alternativas', ['']) as $nombre)
                <div class="actions">
                    <label>Nombre de la alternativa <input name="alternativas[]" value="{{ is_string($nombre) ? $nombre : '' }}" maxlength="255"></label>
                    <button class="btn sec sm" type="button" data-quitar hidden>Quitar</button>
                </div>
            @endforeach
        </div>
        <button class="btn sec sm" id="agregar-alternativa" type="button" hidden>Agregar alternativa inicial</button>
        <template id="campo-alternativa">
            <div class="actions">
                <label>Nombre de la alternativa <input name="alternativas[]" maxlength="255"></label>
                <button class="btn sec sm" type="button" data-quitar>Quitar</button>
            </div>
        </template>
        <script>
            (() => {
                const lista = document.getElementById('alternativas-iniciales');
                const agregar = document.getElementById('agregar-alternativa');
                const plantilla = document.getElementById('campo-alternativa');
                const actualizar = () => agregar.disabled = lista.childElementCount >= 50;

                agregar.hidden = false;
                lista.querySelectorAll('[data-quitar]').forEach(boton => boton.hidden = false);
                actualizar();
                agregar.addEventListener('click', () => {
                    lista.append(plantilla.content.cloneNode(true));
                    lista.lastElementChild.querySelector('input').focus();
                    actualizar();
                });
                lista.addEventListener('click', evento => {
                    const boton = evento.target.closest('[data-quitar]');
                    if (boton) {
                        boton.parentElement.remove();
                        actualizar();
                        agregar.focus();
                    }
                });
            })();
        </script>
    @endunless
    <div class="actions">
        <button class="btn" type="submit">Guardar decisión</button>
        <a class="btn sec" href="{{ route('decisiones.index') }}">Cancelar</a>
    </div>
</form>
@endsection
