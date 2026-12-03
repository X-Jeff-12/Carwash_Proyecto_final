@extends('layouts.app')
@section('content')
<h1>Movimientos de caja</h1><p class="lead">El saldo inicial acumula los movimientos de la cuenta 1101 anteriores al período. El saldo final incorpora las entradas y salidas del rango.</p>
<x-periodo-contable :periodo="$periodo" />
<div class="grid">
    <div class="card stat"><span>Saldo inicial según libro</span><b>${{ number_format($saldoInicial, 2) }}</b></div>
    <div class="card stat"><span>Saldo final según libro</span><b>${{ number_format($saldo, 2) }}</b></div>
</div>
<div class="scroll"><table><thead><tr><th>Fecha</th><th>Concepto</th><th>Nivel</th><th class="num">Entradas</th><th class="num">Salidas</th><th class="num">Saldo</th></tr></thead><tbody>
@forelse($filas as $r)<tr><td>{{ $r['mov']->fecha }}</td><td>{{ $r['mov']->descripcion }}</td><td>{{ config('sic.niveles.'.$r['mov']->nivel, $r['mov']->nivel) }}</td><td class="num">{{ number_format($r['mov']->debe,2) }}</td><td class="num">{{ number_format($r['mov']->haber,2) }}</td><td class="num">{{ number_format($r['saldo'],2) }}</td></tr>@empty<tr><td colspan="6">No hay movimientos de caja en el período.</td></tr>@endforelse
</tbody></table></div>
@endsection
