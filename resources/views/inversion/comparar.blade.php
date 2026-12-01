@extends('layouts.app')
@section('content')
<h1>Comparación de alternativas</h1><p class="lead">VPN a horizonte común con reposición y CAUE como beneficio neto anual equivalente. Solo un análisis con datos verificados permite recomendar una compra real.</p>
@if($comparacion)
<div class="noticia"><b>¿Conviene comprar?</b> Horizonte común:<b></b> {{ $comparacion['horizonte'] }} años. @if($comparacion['ganador'])La mayor VPN después de impuesto corresponde, con los supuestos actuales, a <b>{{ $comparacion['ganador']['alt']['nombre'] }}</b>. @else Ninguna alternativa tiene VPN después de impuesto positivo en el horizonte común.@endif No representa una recomendación definitiva.</div>
<div class="scroll"><table><thead><tr><th>Alternativa</th><th>Evidencia</th><th class="num">VPN después impuestos</th><th class="num">VPN horizonte común</th><th class="num">CAUE</th><th class="num">TIR</th><th class="num">TIRV</th><th class="num">B/C</th></tr></thead><tbody>
@foreach($comparacion['evals'] as $e)<tr><td>{{ $e['alt']['nombre'] }}</td><td><span class="tag">{{ $e['alt']['nivel'] }}</span></td><td class="num">{{ number_format($e['di']['vpn'],2) }}</td><td class="num">{{ number_format($e['vpn_hc_di'],2) }}</td><td class="num">{{ number_format($e['di']['caue'],2) }}</td><td class="num">{{ $e['di']['tir']===null?'N/D':number_format(100*$e['di']['tir'],2).'%' }}</td><td class="num">{{ ($e['di']['tirv']??null)===null?'N/D':number_format(100*$e['di']['tirv'],2).'%' }}</td><td class="num">{{ $e['di']['bc']===null?'N/D':number_format($e['di']['bc'],4) }}</td></tr>@endforeach</tbody></table></div>

{{-- ══════ T7: GRÁFICAS DE COMPARACIÓN ══════ --}}
@if(count($comparacion['evals']) >= 2)
<div class="card">
<h2>Gráficas comparativas</h2>
<div style="display:flex;flex-wrap:wrap;gap:24px;justify-content:center;margin:16px 0">
  {{-- Gráfica VPN --}}
  <div style="flex:1;min-width:280px;max-width:420px">
    <h3 style="text-align:center;margin-bottom:8px">VPN después de impuestos ($)</h3>
    <div style="display:flex;align-items:flex-end;justify-content:center;gap:12px;height:220px;border-bottom:2px solid #333;padding:0 10px">
      @php
        $maxVPN = max(1, max(array_map(fn($e) => abs($e['di']['vpn']), $comparacion['evals'])));
        $colores = ['#2563eb','#dc2626','#16a34a','#9333ea','#ea580c','#0891b2'];
      @endphp
      @foreach($comparacion['evals'] as $idx => $e)
        @php
          $pct = ($e['di']['vpn'] / $maxVPN) * 180;
          $color = $colores[$idx % count($colores)];
          $esNegativo = $e['di']['vpn'] < 0;
        @endphp
        <div style="display:flex;flex-direction:column;align-items:center;width:60px">
          @if(!$esNegativo)
            <span style="font-size:10px;font-weight:bold">{{ number_format($e['di']['vpn'],0) }}</span>
            <div style="width:40px;height:{{ max(4, abs($pct)) }}px;background:{{ $color }};border-radius:4px 4px 0 0"></div>
          @else
            <div style="width:40px;height:{{ max(4, abs($pct)) }}px;background:{{ $color }};opacity:0.5;border-radius:0 0 4px 4px;margin-top:auto"></div>
            <span style="font-size:10px;font-weight:bold;color:#dc2626">{{ number_format($e['di']['vpn'],0) }}</span>
          @endif
        </div>
      @endforeach
    </div>
    <div style="display:flex;justify-content:center;gap:12px;margin-top:4px">
      @foreach($comparacion['evals'] as $idx => $e)
        <span style="font-size:9px;text-align:center;width:60px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $e['alt']['nombre'] }}">{{ $e['alt']['nombre'] }}</span>
      @endforeach
    </div>
  </div>

  {{-- Gráfica TIR vs TMAR --}}
  <div style="flex:1;min-width:280px;max-width:420px">
    <h3 style="text-align:center;margin-bottom:8px">TIR vs TMAR (%)</h3>
    @php $tmar = $comparacion['evals'][0]['i'] * 100; @endphp
    <div style="display:flex;align-items:flex-end;justify-content:center;gap:12px;height:220px;border-bottom:2px solid #333;padding:0 10px;position:relative">
      @php $maxTIR = max($tmar, max(array_map(fn($e) => $e['di']['tir'] !== null ? abs($e['di']['tir']*100) : 0, $comparacion['evals']))); if($maxTIR < 1) $maxTIR = 100; @endphp
      {{-- Línea TMAR --}}
      <div style="position:absolute;left:0;right:0;bottom:{{ ($tmar/$maxTIR)*180 }}px;border-top:2px dashed #ef4444;z-index:1">
        <span style="font-size:9px;color:#ef4444;position:absolute;right:2px;top:-14px">TMAR {{ number_format($tmar,1) }}%</span>
      </div>
      @foreach($comparacion['evals'] as $idx => $e)
        @php
          $tirVal = $e['di']['tir'] !== null ? $e['di']['tir']*100 : 0;
          $pct = ($tirVal / $maxTIR) * 180;
          $color = $colores[$idx % count($colores)];
        @endphp
        <div style="display:flex;flex-direction:column;align-items:center;width:60px">
          <span style="font-size:10px;font-weight:bold">{{ $e['di']['tir'] !== null ? number_format($tirVal,1).'%' : 'N/D' }}</span>
          <div style="width:40px;height:{{ max(4, abs($pct)) }}px;background:{{ $color }};border-radius:4px 4px 0 0"></div>
        </div>
      @endforeach
    </div>
    <div style="display:flex;justify-content:center;gap:12px;margin-top:4px">
      @foreach($comparacion['evals'] as $idx => $e)
        <span style="font-size:9px;text-align:center;width:60px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $e['alt']['nombre'] }}">{{ $e['alt']['nombre'] }}</span>
      @endforeach
    </div>
  </div>

  {{-- Gráfica CAUE --}}
  <div style="flex:1;min-width:280px;max-width:420px">
    <h3 style="text-align:center;margin-bottom:8px">CAUE – Beneficio anual equiv. ($)</h3>
    <div style="display:flex;align-items:flex-end;justify-content:center;gap:12px;height:220px;border-bottom:2px solid #333;padding:0 10px">
      @php $maxCAUE = max(1, max(array_map(fn($e) => abs($e['di']['caue']), $comparacion['evals']))); @endphp
      @foreach($comparacion['evals'] as $idx => $e)
        @php
          $pct = ($e['di']['caue'] / $maxCAUE) * 180;
          $color = $colores[$idx % count($colores)];
          $esNeg = $e['di']['caue'] < 0;
        @endphp
        <div style="display:flex;flex-direction:column;align-items:center;width:60px">
          @if(!$esNeg)
            <span style="font-size:10px;font-weight:bold">{{ number_format($e['di']['caue'],0) }}</span>
            <div style="width:40px;height:{{ max(4, abs($pct)) }}px;background:{{ $color }};border-radius:4px 4px 0 0"></div>
          @else
            <div style="width:40px;height:{{ max(4, abs($pct)) }}px;background:{{ $color }};opacity:0.5;border-radius:0 0 4px 4px;margin-top:auto"></div>
            <span style="font-size:10px;font-weight:bold;color:#dc2626">{{ number_format($e['di']['caue'],0) }}</span>
          @endif
        </div>
      @endforeach
    </div>
    <div style="display:flex;justify-content:center;gap:12px;margin-top:4px">
      @foreach($comparacion['evals'] as $idx => $e)
        <span style="font-size:9px;text-align:center;width:60px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $e['alt']['nombre'] }}">{{ $e['alt']['nombre'] }}</span>
      @endforeach
    </div>
  </div>
</div>
</div>
@endif

{{-- ══════ E6: TIR INCREMENTAL ══════ --}}
@if(!empty($comparacion['tir_incremental']['pares']))
<div class="card">
<h2>Análisis TIR Incremental</h2>
<p>Cuando existen más de una alternativa mutuamente excluyente, se calcula la TIR del flujo incremental (mayor inversión – menor inversión). Si TIR<sub>incr</sub> &gt; TMAR se justifica la inversión adicional.</p>
<div class="scroll"><table><thead><tr><th>Comparación</th><th class="num">Inversión A ($)</th><th class="num">Inversión B ($)</th><th class="num">Horizonte</th><th class="num">TIR incremental</th><th class="num">VPN incremental ($)</th><th>Decisión</th></tr></thead><tbody>
@foreach($comparacion['tir_incremental']['pares'] as $par)
<tr>
<td>{{ $par['b'] }} vs {{ $par['a'] }}</td>
<td class="num">{{ number_format($par['inv_a'],2) }}</td>
<td class="num">{{ number_format($par['inv_b'],2) }}</td>
<td class="num">{{ $par['horizonte'] }} años</td>
<td class="num">{{ $par['tir_incremental'] !== null ? number_format($par['tir_incremental']*100,2).'%' : 'N/D' }}</td>
<td class="num">{{ number_format($par['vpn_incremental'],2) }}</td>
<td>{{ $par['justificacion'] }}</td>
</tr>
@endforeach
</tbody></table></div>
<p><b>Si hay que elegir entre las alternativas comparadas:</b> {{ $comparacion['tir_incremental']['ganador']['alt']['nombre'] ?? '—' }}</p>
</div>
@endif

<div class="card"><h2>Interpretación</h2><p>El CAUE mostrado es un <b>beneficio anual neto equivalente</b>: valores mayores son más favorables. La comparación supone que los beneficios netos futuros pueden repetirse durante el horizonte común si hay reposición del activo.</p><p>En los datos originales ambas alternativas tenían <b>0 lavados adicionales por mes</b> y un ahorro anual supuesto de $25. Es importante conseguir cotizaciones reales y justificar el beneficio incremental de cada equipo antes de elegir.</p></div>
@else<div class="card">No se puede comparar. Verifica que existan alternativas con vidas útiles válidas.</div>@endif
@foreach($errores as $error)<div class="banner danger">{{ $error }}</div>@endforeach
@endsection
