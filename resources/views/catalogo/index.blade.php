@extends('layouts.app')
@section('title', $cfg['titulo'])

@section('content')
@php
    $lista = route('catalogo', ['modulo' => $modulo]);
    $esVentas = $modulo === 'ventas';
    $columnas = array_slice($cfg['campos'], 0, 5, true);
    $tituloFormulario = $ed ? 'Editar registro #'.$ed->id : ($esVentas ? 'Registrar venta' : 'Nuevo registro');
@endphp

@if($mostrarFormulario)
    <h1>{{ $tituloFormulario }}</h1>
    <p class="lead">{{ $cfg['titulo'] }} · {{ $cfg['descripcion'] }}</p>
    <div class="card">
        <form method="POST" action="{{ route('catalogo.guardar', ['modulo' => $modulo]) }}">
            @csrf
            <input type="hidden" name="id" value="{{ $ed->id ?? '' }}">
            <div class="f">
                @foreach($cfg['campos'] as $campo => [$etiqueta, $tipo])
                    @php
                        $valor = old($campo, $ed->$campo ?? '');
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
                                $numerico = in_array($tipo, ['number', 'integer'], true);
                            @endphp
                            <input type="{{ $numerico ? 'number' : $tipo }}" name="{{ $campo }}" value="{{ $valor }}"
                                @if($numerico) step="{{ $tipo === 'number' ? '0.0001' : '1' }}" @endif>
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
                <button type="submit" class="btn">{{ $ed ? 'Guardar cambios' : ($esVentas ? 'Guardar venta' : 'Crear registro') }}</button>
                <a href="{{ $lista }}" class="btn sec">Cancelar</a>
            </div>
        </form>
    </div>
@else
    <div class="catalog-heading">
        <h1>{{ $cfg['titulo'] }}</h1>
        @if($puedeEditar)
            <a class="btn" href="{{ route('catalogo', ['modulo' => $modulo, 'nuevo' => 1]) }}">{{ $esVentas ? 'Registrar venta' : 'Nuevo registro' }}</a>
        @endif
    </div>
    <p class="lead">{{ $cfg['descripcion'] }}</p>

    @if($esVentas && $puedeEditar)
        <div class="card">
            <h2>Contabilización de ventas</h2>
            <p>{{ $ventasPendientes === 1 ? '1 venta pendiente de contabilizar.' : $ventasPendientes.' ventas pendientes de contabilizar.' }}</p>
            <div class="actions">
                @if($ventasPendientes)
                    <a class="btn sec" href="{{ route('ventas.revisar') }}" data-loading-page="ventas.revisar">Revisar lote</a>
                @endif
                <a class="btn sec" href="{{ route('diario') }}">Consultar libro diario</a>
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
                            <td class="num">{{ $r->cantidad }}</td>
                            <td class="num">${{ number_format($r->subtotal(), 2) }}</td>
                            <td><span @class(['tag', 'ok' => $r->contabilizado, 'warn' => !$r->contabilizado])>{{ $r->contabilizado ? 'Contabilizada' : 'Pendiente' }}</span></td>
                        @else
                            @foreach($columnas as $campo => $def)
                                <td>{{ Str::limit((string) ($r->$campo ?? ''), 65) }}</td>
                            @endforeach
                        @endif
                        <td>
                            <details>
                                <summary>Ver datos</summary>
                                <ul>
                                    @foreach($cfg['campos'] as $campo => $def)
                                        @php
                                            $valor = $r->$campo ?? '—';
                                        @endphp
                                        @if($esVentas)
                                            @php
                                                $valor = match ($campo) {
                                                    'servicio_id' => $r->servicio?->nombre ?? 'Servicio no disponible',
                                                    'precio_unit' => '$'.number_format($r->precio_unit, 2),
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
                                    <a class="btn sec sm" href="{{ route('catalogo', ['modulo' => $modulo, 'editar' => $r->id]) }}">Editar</a>
                                    <form method="POST" action="{{ route('catalogo.borrar', ['modulo' => $modulo, 'id' => $r->id]) }}" onsubmit="return confirm('¿Eliminar el registro #{{ $r->id }}?')">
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
