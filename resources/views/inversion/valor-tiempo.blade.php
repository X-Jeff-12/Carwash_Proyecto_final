@extends('layouts.app')
@section('content')
<h1>Valor del dinero en el tiempo</h1><p class="lead">Interés simple y compuesto, tasas nominal/efectiva y factores de equivalencia.</p>
<div class="card"><form method="GET" action="{{ route('valor.tiempo') }}" class="f">
<label>Capital ($)<input type="number" name="capital" min="0" step="0.01" value="{{ number_format($p, 2, '.', '') }}"></label>
<label>Tasa anual (%)<input type="number" name="tasa" min="0" max="100" step="0.01" value="{{ number_format($tasa, 2, '.', '') }}"></label>
<label>Años<input type="number" name="periodos" min="1" max="30" value="{{ $n }}"></label>
<label>Capitalizaciones por año<input type="number" name="m" min="1" max="365" value="{{ $m }}"></label>
<label>Amortización del préstamo (pagos anuales vencidos)<select name="sistema"><option value="cuota">Cuota fija</option><option value="capital" @selected($sistema==='capital')>Abono constante a capital</option></select></label>
<label>Flujo anual del proyecto antes del préstamo ($)<input type="number" name="flujo_proyecto" step="0.01" value="{{ $flujoProyecto }}"></label>
<details class="full"><summary>Costo de capital por fuente</summary>
@foreach($fuentesCapital as $clave=>$fuente)<fieldset><legend>{{ $fuente['nombre'] }}</legend><label>Monto ($)<input type="number" step="0.01" min="0" name="monto_{{ $clave }}" value="{{ $fuente['monto'] }}"></label><label>Costo anual (%)<input type="number" step="0.01" min="0" max="100" name="tasa_{{ $clave }}" value="{{ $fuente['tasa'] }}"></label></fieldset>@endforeach</details>
<div class="full"><button class="btn">Calcular</button></div></form></div>
<div class="grid">@foreach($resultados as $key=>$valor)<div class="card stat"><span>{{ str_replace('_',' ',ucwords($key,'_')) }}</span><b>{{ str_starts_with($key,'tasa')?number_format($valor*100,2).'%':'$'.number_format($valor,2) }}</b></div>@endforeach</div>
<p class="muted">Los factores se muestran redondeados. Los cálculos usan la precisión completa.</p>
<h2>Factores de interés compuesto</h2>
<div class="scroll"><table><thead><tr><th>Año</th>@foreach(['P/F','F/P','P/A','A/P','F/A','A/F'] as $col)<th class="num">{{ $col }}</th>@endforeach</tr></thead><tbody>@foreach($factores as $r)<tr><td>{{ $r['n'] }}</td>@foreach(['pf','fp','pa','ap','fa','af'] as $k)<td class="num">{{ number_format($r[$k],2) }}</td>@endforeach</tr>@endforeach</tbody></table></div>
<h2>Tabla de amortización · {{ $sistema==='capital'?'abono constante':'cuota fija' }}</h2>
<p>Capital prestado = ${{ number_format($p,2) }}. La tasa anual ingresada se aplica una vez por cuota. En cuota fija, R = P(A/P,i,n). Con abono constante, A = P/n.</p>
<p>Interés = saldo inicial × i. Abono = cuota − interés. Saldo final = saldo inicial − abono. Flujo del inversionista = flujo del proyecto − cuota.</p>
<div class="scroll"><table><thead><tr>@foreach(['Año','Saldo inicial ($)','Interés ($)','Abono ($)','Cuota ($)','Saldo final ($)','Flujo inversionista ($)'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead><tbody>
@foreach($amortizacion as $fila)<tr>@foreach($fila as $valor)<td>{{ number_format($valor,$loop->first?0:2) }}</td>@endforeach</tr>@endforeach</tbody></table></div>
@if($capitalTotal>0)<h2>Costo promedio ponderado del capital</h2><div class="scroll"><table><tr><th>Fuente</th><th>Capital ($)</th><th>Peso (%)</th><th>Tasa (%)</th><th>Peso × tasa (puntos porcentuales)</th></tr>
@foreach($fuentesCapital as $fuente)<tr><td>{{ $fuente['nombre'] }}</td>@foreach([$fuente['monto'],$fuente['peso']*100,$fuente['tasa'],$fuente['aporte']] as $x)<td>{{ number_format($x,2) }}</td>@endforeach</tr>@endforeach</table></div>
<p>k = suma de los aportes = {{ number_format($costoCapital,2) }} % anual.</p>@endif
@endsection
