@php
use App\Services\Escenario;
$grupos=Escenario::grupos($pagina);
$configEscenario=\App\Services\ContabilidadService::cfg();
@endphp
<details class="card simulador" @if($esSimulacion ?? false) open @endif>
<summary>Ingresar datos de cálculo</summary>
<form method="POST" action="{{ route('escenario',['pagina'=>$pagina]) }}">
@csrf
<p>Prueba valores del período o de las alternativas. El cálculo se muestra en esta página y conserva los registros originales.</p>
@foreach($grupos as $grupo=>[$titulo,$campos,$filas])
@foreach($filas as $fila)
<fieldset><legend>{{ $fila['nombre'] ?? $titulo }}</legend><div class="f">
@foreach($campos as $campo=>$etiqueta)
<label>{{ $etiqueta }}<input type="number" step="{{ in_array($campo,['vida_util','vida_restante','dias_trabajo'])?'1':'any' }}" min="{{ in_array($campo,['vida_util','vida_restante'])?1:0 }}" required name="{{ $grupo }}[{{ $fila['id'] ?? 0 }}][{{ $campo }}]" value="{{ $fila[$campo] ?? 0 }}"></label>
@endforeach
</div></fieldset>
@endforeach
@endforeach
@if(in_array($pagina,Escenario::FINANZAS,true))
<label>Depreciación para el impuesto<select name="metodo">@foreach(['lr'=>'Línea recta','sda'=>'Suma de dígitos','ddb'=>'Saldo decreciente doble'] as $k=>$texto)<option value="{{ $k }}" @selected($configEscenario['metodo_dep']===$k)>{{ $texto }}</option>@endforeach</select></label>
@endif
@if($pagina==='costos')
<label>Base de distribución<select name="base">@foreach(['conteo'=>'Conteo mensual','promedio'=>'Días × vehículos diarios'] as $k=>$texto)<option value="{{ $k }}" @selected($configEscenario['base_volumen']===$k)>{{ $texto }}</option>@endforeach</select></label>
@endif
@if(in_array($pagina,Escenario::LIBROS,true))
@php($cuentasEscenario=\App\Models\Cuenta::orderBy('codigo')->get())
<div class="f">
@foreach(['cargo'=>'Cuenta de cargo (Debe)','abono'=>'Cuenta de abono (Haber)'] as $k=>$etiqueta)
<label>{{ $etiqueta }}<select name="{{ $k }}" required><option value="">Seleccione una cuenta</option>@foreach($cuentasEscenario as $cta)<option value="{{ $cta->codigo }}" @selected(request($k)==$cta->codigo)>{{ $cta->codigo }} · {{ $cta->nombre }}</option>@endforeach</select></label>
@endforeach
<label>Importe ($)<input name="importe" type="number" step="0.01" min="0.01" required value="{{ request('importe') }}"></label>
<label>Tipo<select name="tipo"><option value="normal">Normal</option><option value="ajuste" @selected(request('tipo')==='ajuste')>Ajuste</option></select></label></div>
@endif
<button class="btn">Calcular escenario</button>
</form></details>
