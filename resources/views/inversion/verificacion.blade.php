@extends('layouts.app')
@section('content')
<h1>Verificaci&oacute;n cruzada &middot; C&aacute;lculo manual</h1>
<p class="lead">Registra aqu&iacute; los indicadores que calculaste fuera de la aplicaci&oacute;n a partir de los mismos flujos. La secci&oacute;n de <b>memoria de c&aacute;lculo</b> muestra el procedimiento paso a paso que el sistema utiliz&oacute; para que puedas reproducirlo manualmente.</p>

@forelse($evals as $e)
@php($registro=($manual[$e['alt']['id']]??collect())->keyBy('indicador'))
<div class="card">
<h2>{{ $e['alt']['nombre'] }}</h2>

{{-- ═══ MEMORIA DE CÁLCULO: fórmulas y desarrollo paso a paso ═══ --}}
<details style="margin-bottom:1.5rem">
<summary style="cursor:pointer;font-weight:bold;color:var(--accent,#2b4e70);padding:.5rem 0">
&#9658; Memoria de c&aacute;lculo (f&oacute;rmulas y desarrollo)
</summary>
<div style="background:var(--bg-alt,#f8f9fa);border-radius:8px;padding:1rem;margin-top:.5rem">

{{-- Parámetros --}}
<h3 style="margin-top:0">Par&aacute;metros de la alternativa</h3>
<div class="scroll"><table>
<thead><tr><th>Par&aacute;metro</th><th class="num">Valor</th></tr></thead>
<tbody>
<tr><td>Inversi&oacute;n inicial (I&#8320;)</td><td class="num">${{ number_format((float)$e['alt']['costo_inicial'],2) }}</td></tr>
<tr><td>Valor de salvamento (VS)</td><td class="num">${{ number_format((float)$e['alt']['valor_salvamento'],2) }}</td></tr>
<tr><td>Vida &uacute;til (n)</td><td class="num">{{ $e['n'] }} a&ntilde;os</td></tr>
<tr><td>TMAR (i)</td><td class="num">{{ number_format($e['i']*100,2) }}%</td></tr>
<tr><td>ISR (t)</td><td class="num">{{ number_format($e['t']*100,2) }}%</td></tr>
<tr><td>Ingreso anual</td><td class="num">${{ number_format($e['ingreso'],2) }}</td></tr>
<tr><td>Costo anual</td><td class="num">${{ number_format($e['costo'],2) }}</td></tr>
<tr><td>M&eacute;todo depreciaci&oacute;n</td><td class="num">{{ $e['deps'][$e['metodo']]['nombre'] }}</td></tr>
</tbody></table></div>

{{-- Flujos después de impuesto --}}
<h3>Flujos netos de efectivo (despu&eacute;s de impuesto)</h3>
<div class="scroll"><table>
<thead><tr><th>A&ntilde;o</th><th class="num">Ingreso</th><th class="num">Costo</th><th class="num">Dep.</th><th class="num">UAI</th><th class="num">Impuesto</th><th class="num">FNE</th>@if($e['n']>0)<th class="num">Salvamento</th>@endif<th class="num">Flujo total</th></tr></thead>
<tbody>
<tr><td>0</td><td class="num">-</td><td class="num">-</td><td class="num">-</td><td class="num">-</td><td class="num">-</td><td class="num">-</td>@if($e['n']>0)<td class="num">-</td>@endif<td class="num" style="font-weight:bold">${{ number_format($e['flujo_di'][0],2) }}</td></tr>
@foreach($e['filas_di'] as $fila)
<tr>
<td>{{ $fila['anio'] }}</td>
<td class="num">${{ number_format($fila['ingreso'],2) }}</td>
<td class="num">${{ number_format($fila['costo'],2) }}</td>
<td class="num">${{ number_format($fila['dep'],2) }}</td>
<td class="num">${{ number_format($fila['uai'],2) }}</td>
<td class="num">${{ number_format($fila['imp'],2) }}</td>
<td class="num">${{ number_format($fila['fne'],2) }}</td>
@if($e['n']>0)<td class="num">{{ $fila['salv']!=0 ? '$'.number_format($fila['salv'],2) : '-' }}</td>@endif
<td class="num" style="font-weight:bold">${{ number_format($e['flujo_di'][$fila['anio']],2) }}</td>
</tr>
@endforeach
</tbody></table></div>

{{-- VPN paso a paso --}}
<h3>1. VPN (Valor Presente Neto)</h3>
<p><b>F&oacute;rmula:</b> VPN = &minus;I&#8320; + &sum; FNE&#8346; / (1+i)<sup>t</sup></p>
<p><b>Desarrollo:</b></p>
<div class="scroll"><table>
<thead><tr><th>t</th><th class="num">FNE&#8346;</th><th class="num">(1+i)<sup>t</sup></th><th class="num">FNE&#8346; / (1+i)<sup>t</sup></th></tr></thead>
<tbody>
@php($sumaVP = 0)
@for($t=0; $t<=$e['n']; $t++)
@php($factor = pow(1+$e['i'], $t))
@php($vp = $e['flujo_di'][$t] / $factor)
@php($sumaVP += $vp)
<tr>
<td>{{ $t }}</td>
<td class="num">${{ number_format($e['flujo_di'][$t],2) }}</td>
<td class="num">{{ number_format($factor,2) }}</td>
<td class="num">${{ number_format($vp,2) }}</td>
</tr>
@endfor
<tr style="font-weight:bold;border-top:2px solid var(--border,#ccc)"><td colspan="3">VPN =</td><td class="num">${{ number_format($sumaVP,2) }}</td></tr>
</tbody></table></div>
<p><b>Resultado del sistema:</b> VPN = ${{ number_format($e['di']['vpn'],2) }}</p>
<p><b>Criterio:</b> VPN {{ $e['di']['vpn'] > 0 ? '&gt; 0 &rarr; El proyecto ES viable' : ($e['di']['vpn'] < 0 ? '&lt; 0 &rarr; El proyecto NO es viable' : '= 0 &rarr; Indiferente') }}</p>

{{-- TIR --}}
<h3>2. TIR (Tasa Interna de Retorno)</h3>
<p><b>F&oacute;rmula:</b> Es la tasa <i>i*</i> que hace VPN = 0: &minus;I&#8320; + &sum; FNE&#8346; / (1+i*)<sup>t</sup> = 0</p>
<p><b>M&eacute;todo:</b> Bisecci&oacute;n iterativa (300 iteraciones, tolerancia 10<sup>-9</sup>).</p>
@if($e['di']['tir'] !== null)
<p><b>Resultado del sistema:</b> TIR = {{ number_format($e['di']['tir']*100,2) }}%</p>
<p><b>Verificaci&oacute;n:</b> VPN({{ number_format($e['di']['tir']*100,2) }}%) = ${{ number_format(\App\Services\FinanzasService::vpn($e['di']['tir'], $e['flujo_di']),2) }} &asymp; 0 &#10003;</p>
<p><b>Criterio:</b> TIR ({{ number_format($e['di']['tir']*100,2) }}%) {{ $e['di']['tir'] > $e['i'] ? '&gt;' : '&le;' }} TMAR ({{ number_format($e['i']*100,2) }}%) &rarr; {{ $e['di']['tir'] > $e['i'] ? 'Proyecto viable' : 'Proyecto NO viable' }}</p>
@else
<p><b>Resultado:</b> TIR no calculable (flujos no cambian de signo).</p>
@endif

{{-- CAUE --}}
<h3>3. CAUE (Costo Anual Uniforme Equivalente)</h3>
<p><b>F&oacute;rmula:</b> CAUE = VPN &times; (A/P, i, n) = VPN &times; [i(1+i)<sup>n</sup>] / [(1+i)<sup>n</sup> &minus; 1]</p>
@php($ap = \App\Services\FinanzasService::ap($e['i'], $e['n']))
<p><b>Desarrollo:</b></p>
<p>Factor (A/P, {{ number_format($e['i']*100,2) }}%, {{ $e['n'] }}) = {{ number_format($ap,2) }} (redondeado)</p>
<p>CAUE calculado con el factor completo = <b>${{ number_format($e['di']['caue'],2) }}</b></p>
<p><b>Criterio:</b> CAUE {{ $e['di']['caue'] > 0 ? '&gt; 0 &rarr; Beneficio anual equivalente positivo' : '&le; 0 &rarr; Costo anual equivalente negativo' }}</p>

{{-- B/C --}}
<h3>4. B/C (Relaci&oacute;n Beneficio/Costo)</h3>
<p><b>F&oacute;rmula:</b> B/C = VP(Beneficios) / VP(Costos)</p>
@if($e['di']['bc'] !== null)
<p><b>Resultado del sistema:</b> B/C = {{ number_format($e['di']['bc'],2) }}</p>
<p><b>Criterio:</b> B/C {{ $e['di']['bc'] >= 1 ? '&ge; 1 &rarr; Proyecto viable' : '&lt; 1 &rarr; Proyecto NO viable' }}</p>
@else
<p><b>Resultado:</b> B/C no calculable (costos &asymp; 0).</p>
@endif

{{-- TIRV --}}
@if(isset($e['di']['tirv']) && $e['di']['tirv'] !== null)
<h3>5. TIRV / MIRR (Tasa Interna de Retorno Verdadera)</h3>
<p><b>F&oacute;rmula:</b> TIRV = [&sum;Y&#8345;(1+TIO)<sup>T-n</sup> / (I&#8320; + &sum;C&#8345;(1+k)<sup>-n</sup>)]<sup>1/T</sup> &minus; 1</p>
<p><b>Resultado del sistema:</b> TIRV = {{ number_format($e['di']['tirv']*100,2) }}%</p>
@endif

</div>
</details>

{{-- ═══ FORMULARIO DE VERIFICACIÓN MANUAL ═══ --}}
@if(auth()->user()->isEditor())
<form method="POST" action="{{ route('verificacion.guardar') }}">@csrf
<input type="hidden" name="alt_id" value="{{ $e['alt']['id'] }}">
<div class="f">@foreach(['vpn'=>'VPN','tir'=>'TIR (%)','caue'=>'CAUE','bc'=>'Beneficio / Costo'] as $k=>$label)
<label>{{ $label }} (manual)<input name="{{ $k }}" type="number" step="0.01" value="{{ old('alt_id') == $e['alt']['id'] ? old($k) : (isset($registro[$k]) ? number_format((float) $registro[$k]->valor * ($k === 'tir' ? 100 : 1), 2, '.', '') : '') }}"></label>
@endforeach
<label class="full">Procedimiento o referencia del c&aacute;lculo manual<textarea name="nota">{{ ($registro->first())->nota??'' }}</textarea></label></div><button class="btn">Guardar verificaci&oacute;n</button></form>
@endif

{{-- ═══ TABLA COMPARATIVA ═══ --}}
<div class="scroll" style="margin-top:1rem"><table><thead><tr><th>Indicador</th><th class="num">Aplicaci&oacute;n (despu&eacute;s impuesto)</th><th class="num">Manual</th><th>Resultado</th></tr></thead><tbody>
@foreach(['vpn'=>'VPN','tir'=>'TIR (%)','caue'=>'CAUE','bc'=>'B/C'] as $k=>$label)
@php($app=$e['di'][$k])@php($man=$registro[$k]->valor??null)@php($tol=$k==='tir'?0.0001:0.01)
<tr><td>{{ $label }}</td><td class="num">{{ $app===null?'N/D':number_format($k === 'tir' ? 100*$app : $app, 2).($k === 'tir' ? '%' : '') }}</td><td class="num">{{ $man===null?'Pendiente':number_format($k === 'tir' ? 100*$man : $man, 2).($k === 'tir' ? '%' : '') }}</td><td>@if($man===null||$app===null)<span class="tag warn">Sin validar</span>@elseif(abs($man-$app)<=$tol)<span class="tag ok">Coincide</span>@else<span class="tag bad">Diferencia</span>@endif</td></tr>
@endforeach</tbody></table></div>
</div>
@empty<div class="card">Sin evaluaciones.</div>@endforelse
@endsection
