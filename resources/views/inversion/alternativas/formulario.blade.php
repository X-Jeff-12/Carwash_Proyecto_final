@extends('layouts.app')
@section('title', $ed ? 'Editar alternativa' : 'Agregar alternativa')

@section('content')
@php
    $params = ['modulo' => 'alternativas', 'decision' => $decision->id];
    $campos = $cfg['campos'];
    $camposFuente = config('sic.campos_traza.alternativas');
    $opciones = [
        'Datos de inversión' => ['nombre', 'descripcion', 'costo_inicial', 'vida_util', 'servicio_id', 'lavados_mes'],
        'Precios y costos de operación' => ['precio_proyectado', 'precio_actual', 'costo_por_servicio', 'mantenimiento_anual', 'energia_anual', 'ahorro_anual'],
        'Detalles del equipo y evidencia' => ['categoria_equipo', 'marca_modelo', 'voltaje', 'presion_psi', 'garantia', 'valor_salvamento', 'dep_mercado', 'nivel', 'notas'],
    ];
    $ayuda = [
        'precio_proyectado' => 'Guarda este precio para la alternativa. Si está vacío se usa el precio vigente del catálogo.',
        'precio_actual' => 'Si el servicio sustituye uno existente, registra aquí el precio anterior para calcular la diferencia.',
        'costo_por_servicio' => 'Si está vacío se usan materiales y mano de obra del período contable. Para servicios adicionales, ingresa el costo que estimas por unidad.',
        'mantenimiento_anual' => 'Presupuesta aquí únicamente el mantenimiento fijo del equipo.',
    ];
@endphp
<h1>{{ $ed ? 'Editar alternativa' : 'Agregar alternativa' }}</h1>
<x-decision-contexto :decision="$decision" />
@if($ed && $ed->faltantes())
    <p class="noticia">Para evaluar esta alternativa completa {{ implode(', ', $ed->faltantes()) }}.</p>
@endif
<form method="POST" action="{{ route('catalogo.guardar', $params) }}" class="card alternativa-formulario" id="form-alternativa">
    @csrf
    <input type="hidden" name="id" value="{{ $ed->id ?? '' }}">
    <input type="hidden" name="_edit_fuentes" value="1">
    @foreach($opciones as $titulo => $claves)
        <fieldset class="alternativa-grupo">
            <legend>{{ $titulo }}</legend>
            <div class="f">
                @foreach($claves as $campo)
                    @php
                        [$etiqueta, $tipo] = $campos[$campo];
                        $valor = $ed?->$campo;
                        $numerico = in_array($tipo, ['money', 'integer', 'count', 'percent'], true);
                        if ($numerico && $valor !== null) {
                            $valor = number_format((float) $valor * ($tipo === 'percent' ? 100 : 1),
                                in_array($tipo, ['integer', 'count'], true) ? 0 : 2, '.', '');
                        }
                        $valor = old($campo, $valor);
                        $vinculadas = $trazas[$campo] ?? [];
                        $elegidas = old('_edit_fuentes') ? (array) old('f_'.$campo, []) : $vinculadas;
                    @endphp
                    <div @class(['full' => $tipo === 'textarea', 'alternativa-campo'])>
                        <label for="alt-{{ $campo }}">{{ $etiqueta }}</label>
                        @if($tipo === 'textarea')
                            <textarea id="alt-{{ $campo }}" name="{{ $campo }}" rows="2">{{ $valor }}</textarea>
                        @elseif($tipo === 'nivel')
                            <select id="alt-{{ $campo }}" name="{{ $campo }}">
                                @foreach(config('sic.niveles') as $codigo => $nivel)
                                    <option value="{{ $codigo }}" @selected(($valor ?? 'supuesto') === $codigo)>{{ $nivel }}</option>
                                @endforeach
                            </select>
                        @elseif($tipo === 'servicio')
                            <select id="alt-{{ $campo }}" name="{{ $campo }}" required>
                                <option value="">Seleccionar servicio</option>
                                @foreach($servicios as $servicio)
                                    <option value="{{ $servicio['id'] }}" data-precio="{{ $servicio['precio'] }}" data-costo="{{ $servicio['costo'] }}" @selected($valor == $servicio['id'])>
                                        {{ $servicio['nombre'] }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <input id="alt-{{ $campo }}" name="{{ $campo }}" type="{{ $numerico ? 'number' : $tipo }}" value="{{ $valor }}"
                                @required(in_array($campo, ['nombre', 'costo_inicial', 'vida_util'], true))
                                @if($numerico)
                                    min="{{ $tipo === 'integer' ? 1 : 0 }}" step="{{ in_array($tipo, ['integer','count'], true) ? '1' : '0.01' }}"
                                    @if($tipo === 'percent') max="99.99" @elseif($tipo === 'integer') max="300" @endif
                                @endif>
                        @endif
                        @if(isset($ayuda[$campo]))<small>{{ $ayuda[$campo] }}</small>@endif
                        @if(in_array($campo, $camposFuente, true))
                            <details class="alternativa-fuentes">
                                <summary>Fuentes de este dato @if($vinculadas)· {{ count($vinculadas) }}@endif</summary>
                                @foreach($entidades['fuentes']->whereIn('id', $vinculadas) as $fuente)
                                    <p><x-fuente-dato :fuente="$fuente" /></p>
                                @endforeach
                                <div class="fuentes-relacion">
                                    @forelse($entidades['fuentes'] as $fuente)
                                        <label><input name="f_{{ $campo }}[]" type="checkbox" value="{{ $fuente->id }}" @checked(in_array($fuente->id, $elegidas))> {{ $fuente->referencia }} · {{ $fuente->descripcion }}</label>
                                    @empty
                                        <p class="muted">Aún no hay evidencias registradas.</p>
                                    @endforelse
                                </div>
                                <a href="#cotizacion" data-fuente-campo="{{ $campo }}">Agregar fuente para este dato</a>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>
        </fieldset>
    @endforeach
    <p class="noticia" data-resumen-alternativa hidden></p>
    <details id="cotizacion" @if(old('cotizacion.campo')) open @endif>
        <summary>Registrar una fuente nueva</summary>
        <div class="f">
            <label>Dato respaldado
                <select name="cotizacion[campo]">
                    <option value="">Seleccionar dato</option>
                    @foreach($camposFuente as $campo)
                        <option value="{{ $campo }}" @selected(old('cotizacion.campo') === $campo)>{{ $campos[$campo][0] }}</option>
                    @endforeach
                </select>
            </label>
            <label>Proveedor o referencia<input type="text" name="cotizacion[referencia]" value="{{ old('cotizacion.referencia') }}"></label>
            <label>Enlace público<input type="url" name="cotizacion[url]" value="{{ old('cotizacion.url') }}"></label>
            <label>Importe publicado ($)<input type="number" min="0" step="0.01" name="cotizacion[importe]" value="{{ old('cotizacion.importe') }}"></label>
            <label>Fecha de consulta<input type="date" name="cotizacion[fecha]" value="{{ old('cotizacion.fecha', now()->toDateString()) }}"></label>
        </div>
    </details>
    <div class="actions">
        <button class="btn" type="submit">Guardar alternativa</button>
        <a class="btn sec" href="{{ route('catalogo', $params) }}">Cancelar</a>
    </div>
</form>
<script defer src="{{ asset('js/alternativa.js') }}?v={{ filemtime(public_path('js/alternativa.js')) }}"></script>
@endsection
