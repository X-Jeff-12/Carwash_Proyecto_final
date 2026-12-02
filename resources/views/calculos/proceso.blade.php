<dialog @if(($pagina==='valor.tiempo' && request()->has('capital')) || ($pagina==='venta.importe' && isset($importe))) data-abrir-al-cargar @endif id="proceso-calculo" aria-labelledby="titulo-proceso">
<form method="dialog"><button class="btn">Cerrar</button></form>
<h2 id="titulo-proceso">{{ ['evaluacion'=>'Evaluación de inversiones','comparar'=>'Comparación de alternativas','sensibilidad'=>'Sensibilidad de los indicadores','verificacion'=>'Verificación de resultados','reemplazo'=>'Costo anual de conservar o reemplazar','activos.depreciacion'=>'Depreciación de activos','venta.importe'=>'Importe de venta','valor.tiempo'=>'Valor del dinero en el tiempo','costos'=>'Distribución del costo por servicio','diagnostico'=>'Conciliación de ingresos','diario'=>'Partida doble','mayor'=>'Movimientos por cuenta','balanza'=>'Balanza de comprobación','hoja'=>'Saldos y ajustes','estados'=>'Estados financieros','caja'=>'Saldo de caja','dashboard'=>'Resumen financiero','reportes'=>'Resultados del período'][$pagina] ?? 'Proceso matemático' }}</h2>
<p>Los valores visibles están redondeados a dos decimales. El cálculo usa su precisión completa.</p>
@if(in_array($pagina,\App\Services\Escenario::FINANZAS,true) && $pagina!=='reemplazo')
@foreach($evals as $e)
<h3>{{ $e['alt']['nombre'] }}</h3>
<h4>Ingresos y costos anuales</h4><p>Servicios al año = {{ $e['alt']['lavados_mes'] }} × 12 = {{ $e['lavados_anio'] }}.
Ingreso = {{ $e['lavados_anio'] }} × {{ number_format($e['precio_unitario'], 2) }} + {{ number_format($e['ahorro'], 2) }} = {{ number_format($e['ingreso'],2) }}.
Costo anual = {{ $e['lavados_anio'] }} × {{ number_format($e['cv_unit'], 2) }} + {{ $e['alt']['energia_anual'] }} + {{ $e['alt']['mantenimiento_anual'] }} = {{ number_format($e['costo'],2) }}.</p>
<h4>Flujo neto de efectivo</h4><p>Flujo = ingreso − costo de operación. El valor de salvamento se suma en el último año.</p>
<div class="scroll"><table><thead><tr>@foreach(['Año','Ingreso','Costo','Salvamento','Flujo','Factor P/F','VP flujo','VP beneficios','VP costos'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead><tbody>
@php
$vpB=0; $vpC=$e['alt']['costo_inicial'];
@endphp
<tr><td>0</td><td colspan="3">Inversión</td><td>{{ -$vpC }}</td><td>1</td><td>{{ -$vpC }}</td><td>0</td><td>{{ $vpC }}</td></tr>
@foreach($e['filas'] as $r)
@php
$t=$r['anio']; $factor=\App\Services\FinanzasService::pf($e['i'],$t);
$beneficio=($r['ingreso']+$r['salv'])*$factor; $costo=$r['costo']*$factor;
$vpB+=$beneficio; $vpC+=$costo;
@endphp
<tr>@foreach([$t,$r['ingreso'],$r['costo'],$r['salv'],$e['flujo'][$t],$factor,$e['flujo'][$t]*$factor,$beneficio,$costo] as $x)<td>{{ number_format($x,$loop->first ? 0 : 2) }}</td>@endforeach</tr>
@endforeach
</tbody></table></div>
<h4>Valor actual neto (VAN o VPN) y relación beneficio/costo (RCB)</h4><p>VAN = suma de los valores presentes = {{ number_format($vpB,2) }} − {{ number_format($vpC,2) }} = {{ number_format($e['indicadores']['vpn'],2) }}.
B/C = VP beneficios ÷ VP costos = {{ $e['indicadores']['bc']===null?'Indefinida':number_format($e['indicadores']['bc'], 2) }}.</p>
<h4>Equivalente anual y rendimiento</h4><p>Equivalente anual neto = VPN × A/P = {{ number_format($e['indicadores']['vpn'],2) }} × {{ number_format(\App\Services\FinanzasService::ap($e['i'],$e['n']), 2) }} = {{ number_format($e['indicadores']['caue'],2) }}.
TIR: resolver Σ flujoₜ/(1+r)ᵗ = 0 por bisección.
@if($e['indicadores']['tir']!==null) r = {{ number_format(100*$e['indicadores']['tir'], 2) }} %, VPN(r) = {{ number_format(\App\Services\FinanzasService::vpn($e['indicadores']['tir'],$e['flujo']), 2) }}. @else Sin raíz identificada en el intervalo evaluado. @endif</p>
@php
$pasosTir=[];
\App\Services\FinanzasService::tir($e['flujo'],$pasosTir);
@endphp
@foreach($pasosTir as [$i1,$i2,$media,$vpn])
@if($i2-$i1<=0.02)
@php
$v1=\App\Services\FinanzasService::vpn($i1,$e['flujo']);
$v2=\App\Services\FinanzasService::vpn($i2,$e['flujo']);
@endphp
@if($v1*$v2<=0 && $v1!=$v2)
<h4>TIR por interpolación lineal · sesiones 14 y 15</h4>
<div class="scroll"><table><tr><th>Tasa de prueba</th><th>VAN ($)</th></tr>
@foreach([[$i1,$v1],[$i2,$v2]] as [$tasaPrueba,$vanPrueba])<tr><td>{{ number_format($tasaPrueba*100, 2) }} %</td><td>{{ number_format($vanPrueba, 2) }}</td></tr>@endforeach</table></div>
<p>TIR ≈ i₁ + VAN₁ × (i₂ − i₁)/(VAN₁ − VAN₂) = {{ number_format(100*($i1+$v1*($i2-$i1)/($v1-$v2)), 2) }} %. Se acepta el proyecto si su rendimiento supera la tasa de oportunidad. La interpolación aproxima la raíz entre las dos tasas de prueba.</p>
@endif
@break
@endif
@endforeach
<details><summary>Comprobación numérica de la TIR</summary><div class="scroll"><table><thead><tr><th>Iteración</th><th>Tasa inferior (%)</th><th>Tasa superior (%)</th><th>Tasa media (%)</th><th>VPN a esa tasa</th></tr></thead><tbody>
@foreach($pasosTir as [$inf,$sup,$media,$vpn])<tr><td>{{ $loop->iteration }}</td>@foreach([$inf*100,$sup*100,$media*100,$vpn] as $v)<td>{{ number_format($v, 2) }}</td>@endforeach</tr>@endforeach
</tbody></table></div></details>
@php
$vf=0; $vp=0;
foreach($e['flujo'] as $t=>$flujo){
    if($flujo>0) $vf+=$flujo*(1+$e['i'])**($e['n']-$t);
    else $vp+=abs($flujo)/(1+$e['tasa_financiamiento'])**$t;
}
@endphp
<h4>TIR verdadera (TIRV) · ejercicio resuelto de semana 11</h4>
<p>Capitalizar las entradas al año {{ $e['n'] }} con TIO = {{ number_format($e['i']*100,2) }} % da VF = ${{ number_format($vf,2) }}. Descontar las salidas al año 0 con k = {{ number_format($e['tasa_financiamiento']*100,2) }} % da VP = ${{ number_format($vp,2) }}.</p>
@if($e['indicadores']['tirv']!==null)<p>TIRV = ({{ number_format($vf,2) }} / {{ number_format($vp,2) }})^(1/{{ $e['n'] }}) − 1 = {{ number_format($e['indicadores']['tirv']*100, 2) }} %.</p>@endif
<p>TIR modificada = (valor futuro de entradas / valor presente de salidas)^(1/n) − 1.
Vida económica = año que minimiza P(A/P) − valor de mercado(A/F) + costo anual. Punto de equilibrio = −VPN con cero lavados / aumento del VPN por un lavado mensual adicional, con mínimo de cero.</p>
<details><summary>Costos de retiro por año</summary><div class="scroll"><table><tr><th>Año</th><th>Valor de mercado</th><th>Costo anual equivalente</th></tr>
@foreach($e['vida_eco'] as $r)<tr><td>{{ $r['anio'] }}</td><td>{{ number_format($r['valor_mercado'],2) }}</td><td>{{ number_format($r['caue'],2) }}</td></tr>@endforeach
</table></div></details>
@endforeach
@if($pagina==='comparar' && !empty($comparacion['tir_incremental']['pares']))
@foreach($comparacion['tir_incremental']['pares'] as $par)
<details><summary>Flujo incremental · {{ $par['b'] }} menos {{ $par['a'] }}</summary><div class="scroll"><table><tr><th>Año</th><th>Retador menos defensor</th></tr>
@foreach($par['flujos_incrementales'] ?? [] as $t=>$v)<tr><td>{{ $t }}</td><td>{{ number_format($v,2) }}</td></tr>@endforeach</table></div></details>
@endforeach
@endif
@if($pagina==='comparar')<p>Se repite cada ciclo hasta el mínimo común múltiplo de las vidas útiles. El flujo incremental de cada año es el flujo del retador menos el flujo del defensor. Se compara su TIR con la TMAR.</p>@endif
@if($pagina==='sensibilidad')<p>S (%) = [(TIR nueva − TIR original) / TIR original] ÷ [(X nueva − X original) / X original] × 100. Si la base es cero, el coeficiente relativo queda indefinido. En cada fila, valor modificado = valor base × (1 + variación). Se reconstruyen los flujos con ese valor y se vuelven a calcular los indicadores.</p>@endif
@elseif($pagina==='reemplazo')
@foreach($resultados as $r)
@if(isset($r['retadores']))
<section class="comparacion-equipo"><h3>{{ $r['defensor']['nombre'] }}</h3>
<p>CAUE = inversión × factor de recuperación − salvamento × factor de fondo de amortización + operación anual.</p>
<div class="scroll"><table><thead><tr>@foreach(['Opción','Inversión ($)','Vida (años)','Factor A/P','Salvamento ($)','Factor A/F','Operación ($/año)','CAUE ($/año)'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead><tbody>
@foreach([$r['defensor'],...$r['retadores']] as $equipo)
@php
$n=$equipo['vida_restante'] ?? $equipo['vida_util']; $p=$equipo['valor_mercado'] ?? $equipo['costo_inicial']; $i=($cfg['tmar'] ?? 12)/100;
@endphp
<tr><th scope="row">{{ $loop->first?'Conservar':'Comprar' }} · {{ $equipo['nombre'] }}</th><td>{{ number_format($p,2) }}</td><td>{{ $n }}</td><td>{{ number_format(\App\Services\FinanzasService::ap($i,$n), 2) }}</td><td>{{ number_format($equipo['valor_salvamento'],2) }}</td><td>{{ number_format(\App\Services\FinanzasService::af($i,$n), 2) }}</td><td>{{ number_format($equipo['cao'],2) }}</td><td><strong>{{ number_format($equipo['caue'],2) }}</strong></td></tr>
@endforeach
</tbody></table></div>@if($r['retadores'])<p><strong>Menor costo anual</strong> · {{ $r['decision'] }}</p>@else<p>Registra una alternativa de la misma categoría para comparar.</p>@endif</section>
@endif
@endforeach
@elseif($pagina==='activos.depreciacion')
<p>P = costo inicial, VS = salvamento, n = vida útil. VLₜ = P − depreciación acumulada.</p><p>Línea recta = (costo − salvamento) / vida. Suma de dígitos = (costo − salvamento) × años restantes / [n(n+1)/2]. Saldo doble = valor en libros × 2/n, limitado al importe depreciable y con cambio a línea recta cuando esta recupera más. Libro final = libro inicial − depreciación del año.</p>
@elseif($pagina==='venta.importe')
<p>Importe = cantidad × precio unitario, redondeado a dos decimales.
@if(isset($importe)) {{ request('unidades') }} × {{ request('precio') }} = ${{ number_format($importe,2) }}. @endif</p>
@if(!isset($importe) && $filas->isNotEmpty())
<ul>
    @foreach($filas->take(3) as $venta)
        <li>Venta #{{ $venta->id }} · {{ number_format($venta->cantidad, 0) }} × ${{ number_format($venta->precio_unit, 2) }} = ${{ number_format($venta->subtotal(), 2) }}.</li>
    @endforeach
</ul>
@endif
@elseif($pagina==='valor.tiempo')
<p>Interés simple = {{ $p }} × {{ $i ?? $tasa/100 }} × {{ $n }}. Monto compuesto = {{ $p }} × (1 + {{ $tasa/100 }})^{{ $n }}. Tasa efectiva = (1 + i/m)^m − 1. Tasa nominal equivalente = m[(1+i)^(1/m) − 1], con m = {{ $m }}.</p>
<p>F/P = (1+i)^n, P/F = 1/(F/P), F/A = ((F/P)−1)/i, A/F = 1/(F/A), P/A = (F/A) × (P/F), A/P = 1/(P/A). Para i = 0, F/A y P/A son iguales a n.</p>
@elseif($pagina==='costos' || $pagina==='diagnostico')
<p>Ingreso por conteo = Σ(cantidad mensual × precio) + reventa aplicable. Volumen promedio = días trabajados × vehículos diarios. Unidades equivalentes = Σ(cantidad ajustada × peso). Cada componente de costo unitario = saldo de la cuenta / unidades equivalentes × peso. Margen = precio − materiales − mano de obra − indirectos.</p>
@else
<p>Debe total = suma de cargos. Haber total = suma de abonos. Saldo deudor = Debe − Haber. Saldo ajustado = saldo inicial + cargos de ajuste − abonos de ajuste. Utilidad = ingresos − costos − gastos. Diferencia del balance = activos − pasivos − patrimonio − utilidad. En caja, saldo final = saldo anterior + entradas − salidas.</p>
@endif
@if($pagina==='costos')
<p>Volumen = {{ number_format($c['base'],2) }}. Unidades equivalentes = {{ number_format($c['equivalentes'],2) }}.</p>
@if($c['equivalentes']>0)
@foreach($c['filas'] as $f)
<p>{{ $f['nombre'] }}: ({{ number_format(array_sum($c['totales']),2) }} / {{ number_format($c['equivalentes'],2) }}) × {{ number_format($f['peso'], 2) }} = {{ number_format($f['costo'], 2) }} por unidad. Margen = {{ number_format($f['precio'], 2) }} − {{ number_format($f['costo'], 2) }} = {{ number_format($f['margen'], 2) }}.</p>
@endforeach
@else<p>Sin unidades equivalentes para distribuir los costos.</p>@endif
@endif
@if(in_array($pagina,['estados','dashboard','reportes'],true))
@php
$estadoProceso=$est ?? $e;
$totalesProceso=$estadoProceso['totales'];
@endphp
<p>Utilidad = {{ number_format($totalesProceso['ingresos'],2) }} − {{ number_format($totalesProceso['costos'],2) }} − {{ number_format($totalesProceso['gastos'],2) }} = {{ number_format($estadoProceso['utilidad'],2) }}.</p>
@endif
@if($pagina!=='reemplazo')<details><summary>Consultar tablas y resultados del apartado</summary><div data-desarrollo-tablas></div></details>@endif
</dialog>
