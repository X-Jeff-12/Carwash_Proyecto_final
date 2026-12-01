@extends('layouts.app')
@section('title', 'Revisar lote de ventas')

@section('content')
<h1>Revisar lote de ventas</h1>
<p class="lead">Este lote reúne todas las ventas pendientes que aparecerán en un solo asiento del libro diario.</p>

<div class="actions">
    <a class="btn sec" href="{{ route('catalogo', ['modulo' => 'ventas']) }}">Volver a ventas</a>
    <a class="btn sec" href="{{ route('diario') }}" target="_blank" rel="noopener">Consultar libro diario (nueva pestaña)</a>
</div>

@if($ventas->isEmpty())
    <p class="card">No hay ventas pendientes de contabilizar.</p>
@else
    @if($aviso)
        <p class="banner danger" role="alert">{{ $aviso }}</p>
    @endif
    <section class="card" aria-labelledby="lote-heading">
        <h2 id="lote-heading">Ventas incluidas ({{ $ventas->count() }})</h2>
        <div class="scroll" tabindex="0" role="region" aria-label="Ventas incluidas">
            <table>
                <thead><tr><th scope="col">ID</th><th scope="col">Fecha</th><th scope="col">Servicio</th><th class="num" scope="col">Cantidad</th><th class="num" scope="col">Precio unitario</th><th class="num" scope="col">Importe</th></tr></thead>
                <tbody>
                    @foreach($ventas as $venta)
                        <tr>
                            <td>{{ $venta->id }}</td>
                            <td>{{ $venta->fecha }}</td>
                            <td>{{ $venta->servicio?->nombre ?? 'Servicio no disponible' }}</td>
                            <td class="num">{{ $venta->cantidad }}</td>
                            <td class="num">${{ number_format($venta->precio_unit, 2) }}</td>
                            <td class="num">${{ number_format($venta->subtotal(), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @if($revision)
        <section class="card" aria-labelledby="asiento-heading">
            <h2 id="asiento-heading">Vista previa del asiento</h2>
            <div class="scroll" tabindex="0" role="region" aria-label="Movimientos del asiento">
                <table>
                    <thead><tr><th scope="col">Cuenta</th><th class="num" scope="col">Debe</th><th class="num" scope="col">Haber</th></tr></thead>
                    <tbody>
                        @foreach($lineas as $linea)
                            <tr>
                                <td>{{ $linea['cuenta'] }} · {{ $cuentas[$linea['cuenta']] ?? 'Cuenta no disponible' }}</td>
                                <td class="num">${{ number_format($linea['debe'], 2) }}</td>
                                <td class="num">${{ number_format($linea['haber'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="total">
                            <th scope="row">Total</th>
                            <td class="num">${{ number_format(array_sum(array_column($lineas, 'debe')), 2) }}</td>
                            <td class="num">${{ number_format(array_sum(array_column($lineas, 'haber')), 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <form method="POST" action="{{ route('ventas.contabilizar') }}">
                @csrf
                <input type="hidden" name="revision" value="{{ $revision }}">
                <div class="f">
                    <label>Fecha del asiento <input type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required></label>
                </div>
                <p class="noticia">Compara este lote con los ingresos reconstruidos del período. Si ya están incluidos en el libro diario, esta acción duplicaría los ingresos.</p>
                <label class="sales-review-check">
                    <input type="checkbox" name="confirmar" value="1" required>
                    <span>Verifiqué que estas ventas aún no están incluidas en el libro diario.</span>
                </label>
                <div class="actions">
                    <button class="btn" type="submit">Confirmar asiento</button>
                    <a class="btn sec" href="{{ route('catalogo', ['modulo' => 'ventas']) }}">Cancelar</a>
                </div>
            </form>
        </section>
    @endif
@endif
@endsection
