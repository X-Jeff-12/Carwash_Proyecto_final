@php
use App\Services\Escenario;
$grupos = Escenario::grupos($pagina, $decision ?? null, $periodo ?? null);
$configEscenario = \App\Services\ContabilidadService::cfg();
$periodoReferencia = \App\Services\PeriodoContable::referencia($configEscenario);
$usaAsiento = Escenario::usaAsiento($pagina, $periodo ?? null);
@endphp
<details class="card simulador" @if($esSimulacion ?? false) open @endif>
<summary>Simular escenario</summary>
<form method="POST" action="{{ route('escenario', ['pagina' => $pagina] + $parametrosCalculo) }}">
@csrf
<p>Los cambios se aplican al cálculo de esta página. Los registros originales se conservan.</p>
@if($usaAsiento)<p>Fecha del asiento simulado <strong>{{ $periodo->hasta }}</strong>.</p>@endif
@foreach($grupos as $grupo=>[$titulo,$campos,$filas])
@foreach($filas as $fila)
<fieldset><legend>{{ $fila['nombre'] ?? $titulo }}</legend><div class="f">
@foreach($campos as $campo=>$etiqueta)
<label>{{ $etiqueta }}<input type="number" step="{{ Escenario::esEntero($campo) ? '1' : '0.01' }}" min="{{ in_array($campo,['vida_util','vida_restante'])?1:0 }}" @if(in_array($campo, ['tmar', 'dep_mercado', 'dias_trabajo', 'vida_util', 'vida_restante'], true)) max="{{ match ($campo) { 'dep_mercado' => '99.99', 'dias_trabajo' => '31', 'vida_util', 'vida_restante' => '300', default => '100' } }}" @endif @required(!in_array($campo, \App\Models\Alternativa::DATOS_OPCIONALES, true)) name="{{ $grupo }}[{{ $fila['id'] ?? 0 }}][{{ $campo }}]" value="{{ ($fila[$campo] ?? null) === null && in_array($campo, \App\Models\Alternativa::DATOS_OPCIONALES, true) ? '' : number_format($fila[$campo] ?? 0, Escenario::esEntero($campo) ? 0 : 2, '.', '') }}"></label>
@endforeach
</div></fieldset>
@endforeach
@endforeach
@if(in_array($pagina,Escenario::FINANZAS,true))
<label>Método de depreciación<select name="metodo">@foreach(['lr'=>'Línea recta','sda'=>'Suma de dígitos','ddb'=>'Saldo decreciente doble'] as $k=>$texto)<option value="{{ $k }}" @selected($decision->metodo_dep === $k)>{{ $texto }}</option>@endforeach</select></label>
@endif
@if($pagina === 'costos' && $periodo == $periodoReferencia)
<label>Base de distribución<select name="base">@foreach(['conteo'=>'Conteo mensual','promedio'=>'Días × vehículos diarios'] as $k=>$texto)<option value="{{ $k }}" @selected(($configEscenario['base_volumen'] ?? 'promedio') === $k)>{{ $texto }}</option>@endforeach</select></label>
@endif
@if($usaAsiento)
@php($cuentasEscenario=\App\Models\Cuenta::operativas()->orderBy('codigo')->get())
<div class="f">
@foreach(['cargo'=>'Cuenta de cargo (Debe)','abono'=>'Cuenta de abono (Haber)'] as $k=>$etiqueta)
<label>{{ $etiqueta }}<select name="{{ $k }}" required><option value="">Seleccione una cuenta</option>@foreach($cuentasEscenario as $cta)<option value="{{ $cta->codigo }}" @selected(request($k)==$cta->codigo)>{{ $cta->codigo }} · {{ $cta->nombre }}</option>@endforeach</select></label>
@endforeach
<label>Importe ($)<input name="importe" type="number" step="0.01" min="0.01" required value="{{ request('importe') }}"></label>
<label>Tipo<select name="tipo"><option value="normal">Normal</option><option value="ajuste" @selected(request('tipo')==='ajuste')>Ajuste</option></select></label></div>
@endif
<button class="btn">Calcular escenario</button>
</form></details>
