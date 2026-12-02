@extends('layouts.app')
@section('title', $cfg['titulo'])

@section('content')
@php
    $parametros = ['modulo' => $modulo] + ($decision ? ['decision' => $decision->id] : ($periodo?->parametros() ?? []));
    $lista = route('catalogo', $parametros);
    $tiposNumericos = ['money', 'percent', 'number', 'integer', 'count'];
    $formatear = static function ($valor, string $tipo, bool $esInput = false) use ($tiposNumericos) {
        if (!in_array($tipo, $tiposNumericos, true) || !is_numeric($valor)) {
            return $valor;
        }
        $numero = (float) $valor * ($tipo === 'percent' ? 100 : 1);
        $entero = in_array($tipo, ['integer', 'count'], true) && ($esInput || floor($numero) === $numero);
        $texto = number_format($numero, $entero ? 0 : 2, '.', $esInput ? '' : ',');
        return $esInput ? $texto : ($tipo === 'money' ? '$'.$texto : ($tipo === 'percent' ? $texto.'%' : $texto));
    };
    $esVentas = $modulo === 'ventas';
    $columnas = array_slice($cfg['campos'], 0, 5, true);
    $tituloFormulario = $ed ? 'Editar registro #'.$ed->id : ($esVentas ? 'Registrar venta' : ($decision ? 'Agregar alternativa' : 'Nuevo registro'));
@endphp

@if($mostrarFormulario)
    <h1>{{ $tituloFormulario }}</h1>
    @if($decision)<x-decision-contexto :decision="$decision" />@endif
    <p class="lead">{{ $cfg['titulo'] }} · {{ $cfg['descripcion'] }}</p>
    <div class="card">
        <form method="POST" action="{{ route('catalogo.guardar', $parametros) }}">
            @csrf
            <input type="hidden" name="id" value="{{ $ed->id ?? '' }}">
            <div class="f">
                @foreach($cfg['campos'] as $campo => [$etiqueta, $tipo])
                    @php
                        $porDefecto = $esVentas && $campo === 'fecha' ? $periodo->hasta : '';
                        $valor = old($campo, $formatear($ed->$campo ?? $porDefecto, $tipo, true));
                    @endphp
                    <label @class(['full' => $tipo === 'textarea'])>
                        {{ $etiqueta }}
                        @if($tipo === 'textarea')
                            <textarea name="{{ $campo }}" rows="2">{{ $valor }}</textarea>
                        @elseif($tipo === 'boolean')
                            <select name="{{ $campo }}">
                                <option value="0" @selected((string) $valor !== '1')>No</option>
                                <option value="1" @selected((string) $valor === '1')>Sí</option>
                            </select>
                        @elseif($tipo === 'nivel')
                            @php
                                $nivel = old($campo, $ed->$campo ?? ($modulo === 'alternativas' ? 'supuesto' : 'estimado'));
                            @endphp
                            <select name="{{ $campo }}">
                                @foreach(config('sic.niveles') as $clave => $texto)
                                    <option value="{{ $clave }}" @selected($nivel === $clave)>{{ $texto }}</option>
                                @endforeach
                            </select>
                        @elseif($tipo === 'tipo_pendiente')
                            <select name="{{ $campo }}">
                                <option value="cobrar" @selected($valor !== 'pagar')>Por cobrar</option>
                                <option value="pagar" @selected($valor === 'pagar')>Por pagar</option>
                            </select>
                        @elseif(in_array($tipo, ['servicio', 'activo', 'cuenta'], true))
                            <select name="{{ $campo }}">
                                <option value="">Seleccionar…</option>
                                @foreach($entidades[$tipo.'s'] as $opcion)
                                    @php
                                        $clave = $tipo === 'cuenta' ? $opcion->codigo : $opcion->id;
                                    @endphp
                                    <option value="{{ $clave }}" @selected((string) $valor === (string) $clave)>
                                        {{ $tipo === 'cuenta' ? $clave.' · '.$opcion->nombre : $opcion->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            @php
                                $numerico = in_array($tipo, $tiposNumericos, true);
                            @endphp
                            <input type="{{ $numerico ? 'number' : $tipo }}" name="{{ $campo }}" value="{{ $valor }}"
                                @if($numerico)
                                    step="{{ in_array($tipo, ['integer','count'], true) ? '1' : '0.01' }}"
                                    min="{{ $tipo === 'integer' || ($esVentas && $campo === 'cantidad') ? 1 : ($esVentas && $campo === 'precio_unit' ? '0.01' : 0) }}"
                                    @if($tipo === 'percent') max="99.99" @endif
                                @endif
                                @required($esVentas && in_array($campo, ['fecha','cantidad','precio_unit'], true))>
                        @endif
                    </label>
                @endforeach
            </div>
            @if(config("sic.campos_traza.{$modulo}"))
                <div class="card source-fields">
                    <h2>Fuentes relacionadas con cada dato</h2>
                    <p class="muted">Selecciona dos documentos distintos si los tienes. Deja sin seleccionar los datos que aún carecen de respaldo.</p>
                    <input type="hidden" name="_edit_fuentes" value="1">
                    <div class="f">
                        @foreach(config("sic.campos_traza.{$modulo}") as $campo)
                            @php
                                $seleccion = old('_edit_fuentes') === '1'
                                    ? (array) old('f_'.$campo, [])
                                    : ($trazas[$campo] ?? []);
                            @endphp
                            <label>
                                {{ $cfg['campos'][$campo][0] ?? $campo }}
                                <select name="f_{{ $campo }}[]" multiple>
                                    @foreach($entidades['fuentes'] as $fuente)
                                        <option value="{{ $fuente->id }}" @selected(in_array($fuente->id, $seleccion))>
                                            #{{ $fuente->id }} · {{ $fuente->tipo }} · {{ Str::limit($fuente->descripcion, 36) }}
                                        </option>
                                    @endforeach
                                </select>
                                <small>Ctrl + clic para seleccionar varias.</small>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="actions">
                <button type="submit" class="btn">{{ $ed ? 'Guardar cambios' : ($esVentas ? 'Guardar venta' : ($decision ? 'Guardar alternativa' : 'Crear registro')) }}</button>
                <a href="{{ $lista }}" class="btn sec">Cancelar</a>
            </div>
        </form>
    </div>
@else
    <div class="catalog-heading">
        <h1>{{ $cfg['titulo'] }}</h1>
        @if($puedeEditar)
            <a class="btn" href="{{ route('catalogo', $parametros + ['nuevo' => 1]) }}">{{ $esVentas ? 'Registrar venta' : ($decision ? 'Agregar alternativa' : 'Nuevo registro') }}</a>
        @endif
    </div>
    <p class="lead">{{ $cfg['descripcion'] }}</p>
    @if($decision)<x-decision-contexto :decision="$decision" />@endif

    @if($esVentas)
        <x-periodo-contable :periodo="$periodo" />
        <details class="card simulador" @if($importe !== null) open @endif>
            <summary>Calcular importe de una venta</summary>
            <form method="GET" action="{{ route('catalogo', 'ventas') }}" class="f">
                <input type="hidden" name="calcular_venta" value="1">
                <input type="hidden" name="desde" value="{{ $periodo->desde }}">
                <input type="hidden" name="hasta" value="{{ $periodo->hasta }}">
                <label>Cantidad de servicios<input type="number" name="unidades" min="1" max="1000000" step="1" value="{{ request('unidades', 1) }}" required></label>
                <label>Precio unitario ($)<input type="number" name="precio" min="0" max="1000000" step="0.01" value="{{ request('precio', '0.00') }}" required></label>
                <div class="actions"><button class="btn">Calcular importe</button></div>
            </form>
            @if($importe !== null)<p>Importe de la venta <strong>${{ number_format($importe, 2) }}</strong></p>@endif
        </details>
    @endif

    @if($esVentas && $puedeEditar)
        <div class="card">
            <h2>Contabilización de ventas</h2>
            <p>{{ $ventasPendientes === 1 ? '1 venta pendiente de contabilizar.' : $ventasPendientes.' ventas pendientes de contabilizar.' }}</p>
            <div class="actions">
                @if($ventasPendientes)
                    <a class="btn sec" href="{{ route('ventas.revisar', $periodo->parametros()) }}" data-loading-page="ventas.revisar">Revisar lote</a>
                @endif
                <a class="btn sec" href="{{ route('diario', $periodo->parametros()) }}">Consultar libro diario</a>
            </div>
        </div>
    @endif

    <h2>{{ $esVentas ? 'Ventas registradas' : 'Registros' }} <small>({{ $filas->total() }})</small></h2>
    <div class="scroll" tabindex="0" role="region" aria-label="{{ $cfg['titulo'] }}">
        <table class="catalog-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    @if($esVentas)
                        <th scope="col">Fecha</th><th scope="col">Servicio</th><th scope="col" class="num">Cantidad</th>
                        <th scope="col" class="num">Importe</th><th scope="col">Estado</th>
                    @else
                        @foreach($columnas as $def)<th scope="col">{{ $def[0] }}</th>@endforeach
                    @endif
                    <th scope="col">Detalle</th>
                </tr>
            </thead>
            <tbody>
                @forelse($filas as $r)
                    <tr>
                        <td>{{ $r->id }}</td>
                        @if($esVentas)
                            <td>{{ $r->fecha }}</td>
                            <td>{{ $r->servicio?->nombre ?? 'Servicio no disponible' }}</td>
                            <td class="num">{{ $formatear($r->cantidad ?? 0, 'count') }}</td>
                            <td class="num">${{ number_format($r->subtotal(), 2) }}</td>
                            <td><span @class(['tag', 'ok' => $r->contabilizado, 'warn' => !$r->contabilizado])>{{ $r->contabilizado ? 'Contabilizada' : 'Pendiente' }}</span>
                                @if($r->asiento_id)
                                    <a href="{{ route('diario', ['asiento' => $r->asiento_id]) }}">Asiento #{{ $r->asiento_id }}</a>
                                @elseif($r->contabilizado)
                                    <small class="muted">Sin vínculo histórico</small>
                                @endif
                            </td>
                        @else
                            @foreach($columnas as $campo => $def)
                                <td>
                                    {{ Str::limit((string) $formatear($r->$campo ?? '—', $def[1]), 65) }}
                                    @if($decision && $campo === 'nombre' && $r->faltantes())
                                        <span class="tag warn">Borrador</span>
                                        <small>Falta {{ implode(', ', $r->faltantes()) }}.</small>
                                    @endif
                                </td>
                            @endforeach
                        @endif
                        <td>
                            <details>
                                <summary>Ver datos</summary>
                                <ul>
                                    @foreach($cfg['campos'] as $campo => $def)
                                        @php
                                            $valor = $decision && $campo === 'servicio_id'
                                            ? ($r->servicio?->nombre ?? 'Por seleccionar')
                                            : $formatear($r->$campo ?? '—', $def[1]);
                                        @endphp
                                        @if($esVentas)
                                            @php
                                                $valor = match ($campo) {
                                                    'servicio_id' => $r->servicio?->nombre ?? 'Servicio no disponible',
                                                    'domicilio' => $r->domicilio ? 'Sí' : 'No',
                                                    default => $valor,
                                                };
                                            @endphp
                                        @endif
                                        <li><b>{{ $def[0] }}</b> {{ $valor }}</li>
                                    @endforeach
                                </ul>
                            </details>
                            @if($puedeEditar && (!$esVentas || !$r->contabilizado))
                                <div class="actions">
                                    <a class="btn sec sm" href="{{ route('catalogo', $parametros + ['editar' => $r->id]) }}">Editar</a>
                                    <form method="POST" action="{{ route('catalogo.borrar', $parametros + ['id' => $r->id]) }}" onsubmit="return confirm('¿Eliminar el registro #{{ $r->id }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn danger sm" type="submit">Borrar</button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $esVentas ? 7 : count($columnas) + 2 }}">Aún no hay registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($filas->hasPages())
        <div class="pagination">
            @if($filas->previousPageUrl())<a href="{{ $filas->previousPageUrl() }}">← Anterior</a>@endif
            <span>Página {{ $filas->currentPage() }} de {{ $filas->lastPage() }}</span>
            @if($filas->nextPageUrl())<a href="{{ $filas->nextPageUrl() }}">Siguiente →</a>@endif
        </div>
    @endif
@endif
@endsection
