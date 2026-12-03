<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\FinanzasService as F;
use App\Services\ContabilidadService as C;
use App\Models\DecisionInversion;
use App\Models\Activo;
use App\Models\Traza;
use App\Models\VerificacionManual;
use App\Services\DepreciacionContable;
use App\Services\PeriodoContable;
use App\Http\Requests\VerificacionRequest;

class InversionController extends Controller {
 public static function calculos(?DecisionInversion $decision): array
 {
  $cfg = $decision?->only(['tmar', 'metodo_dep']) ?? [];
  $referencia = $decision?->referencia();
  $evals = $errores = [];
  $comparacion = null;
  $borradores = 0;

  if ($decision) {
   $costos = array_column(C::costos($referencia)['filas'], null, 'id');
   $alternativas = $decision->alternativas()->with('servicio')->orderBy('id')->get();
   $fuentes = Traza::join('fuentes as f', 'f.id', '=', 'trazas.fuente_id')
    ->where('trazas.entidad', 'alt')->whereIn('trazas.ref_id', $alternativas->modelKeys())
    ->select('trazas.ref_id', 'trazas.campo', 'trazas.fuente_id', 'f.descripcion', 'f.tipo', 'f.referencia', 'f.url', 'f.fecha', 'f.importe', 'f.archivo')
    ->get()->groupBy('ref_id');

   foreach ($alternativas as $alternativa) {
    if (!$alternativa->servicio || $alternativa->faltantes()) {
     $borradores++;
     continue;
    }

    $servicio = $alternativa->servicio->toArray();
    $costo = $costos[$alternativa->servicio_id] ?? null;
    if (!$costo && $alternativa->costo_por_servicio === null && (float) $alternativa->lavados_mes > 0 && !$alternativa->servicio->es_adicional) {
     $errores[] = "{$alternativa->nombre}: el período elegido carece de costos unitarios para el servicio base.";
     continue;
    }

    foreach (['md', 'mod', 'cif'] as $campo) {
     $servicio[$campo] = $costo[$campo] ?? 0;
    }

    try {
     $evaluacion = F::evaluar($alternativa->toArray(), $servicio, $cfg);
     $evaluacion['alt_id'] = $alternativa->id;
     $evaluacion['fuentes'] = $fuentes->get($alternativa->id, collect())->all();
     $evals[] = $evaluacion;
    } catch (\InvalidArgumentException $exception) {
     $errores[] = "{$alternativa->nombre}: ".$exception->getMessage();
    }
   }

   if (count($evals) >= 2) {
    try {
     $comparacion = F::comparar($evals);
    } catch (\InvalidArgumentException $exception) {
     $errores[] = $exception->getMessage();
    }
   }
  }

  return compact('decision', 'cfg', 'referencia', 'evals', 'comparacion', 'borradores', 'errores');
 }

 public function evaluacion(Request $request)
 {
  return view('inversion.evaluacion', self::calculos(DecisionInversion::seleccionada($request)));
 }

 public function comparar(Request $request)
 {
  return view('inversion.comparar', self::calculos(DecisionInversion::seleccionada($request)));
 }

 public function verificacion(Request $request)
 {
  $datos = self::calculos(DecisionInversion::seleccionada($request));
  $ids = array_column(array_column($datos['evals'], 'alt'), 'id');
  $datos['manual'] = VerificacionManual::whereIn('alt_id', $ids)->get()->groupBy('alt_id');

  return view('inversion.verificacion', $datos);
 }

 public function guardarVerificacion(VerificacionRequest $r)
 {
  $v = $r->validated();
  $decision = DecisionInversion::seleccionada($r);
  abort_unless($decision, 404);
  if (isset($v['tir'])) {
   $v['tir'] = (float) $v['tir'] / 100;
  }
  DB::transaction(function () use ($v, $decision) {
   $alternativa = $decision->alternativas()->lockForUpdate()->findOrFail($v['alt_id']);
   $evaluacion = collect(self::calculos($decision)['evals'])->first(fn ($e) => $e['alt']['id'] == $alternativa->id);
   abort_unless($evaluacion, 422, 'Alternativa sin evaluación.');
   $parametros = VerificacionManual::parametros($evaluacion);
   VerificacionManual::where('alt_id', $alternativa->id)->delete();
   foreach (['vpn', 'tir', 'caue', 'bc'] as $indicador) {
    if (isset($v[$indicador])) {
     VerificacionManual::create([
      'alt_id' => $alternativa->id,
      'indicador' => $indicador,
      'valor' => $v[$indicador],
      'parametros' => $parametros,
      'nota' => $v['notas'][$indicador] ?? $v['nota'] ?? '',
     ]);
    }
   }
   C::log('Control manual registrado', "Alternativa #{$alternativa->id}");
  });
  return back()->with('ok','Cálculos manuales guardados para comparación.');
 }
 public function valorTiempo(Request $r){
  $v=$r->validate(['capital'=>'nullable|numeric|decimal:0,2|min:0|max:1000000000','tasa'=>'nullable|numeric|decimal:0,2|min:0|max:100','periodos'=>'nullable|integer|min:1|max:30','m'=>'nullable|integer|min:1|max:365']);
  $p=(float)($v['capital']??1000);$tasa=(float)($v['tasa']??(C::cfg()['tmar']??12));$n=(int)($v['periodos']??5);$m=(int)($v['m']??1);$i=$tasa/100;
  $resultados=['interes_simple'=>$p*$i*$n,'monto_simple'=>$p*(1+$i*$n),'monto_compuesto'=>$p*pow(1+$i,$n),
     'interes_compuesto'=>$p*(pow(1+$i,$n)-1), 'tasa_efectiva'=>pow(1+$i/$m,$m)-1,'tasa_nominal'=>$m*(pow(1+$i,1/$m)-1)];
  $factores=[];for($k=1;$k<=$n;$k++)$factores[]=['n'=>$k,'pf'=>F::pf($i,$k),'fp'=>F::fp($i,$k),'pa'=>F::pa($i,$k),'ap'=>F::ap($i,$k),'fa'=>F::fa($i,$k),'af'=>F::af($i,$k)];
  $prestamo=$r->validate(['sistema'=>'nullable|in:cuota,capital','flujo_proyecto'=>'nullable|numeric|decimal:0,2|min:-1000000000|max:1000000000']);
  $sistema=$prestamo['sistema']??'cuota';
  $flujoProyecto=(float)($prestamo['flujo_proyecto']??0);
  $amortizacion=[]; $saldo=$p; $cuota=$p*F::ap($i,$n);
  for($j=1;$j<=$n;$j++){
     $interes=$saldo*$i;
     $abono=$sistema==='capital'?$p/$n:$cuota-$interes;
     $pago=$interes+$abono;
     $cierre=$j===$n?0:$saldo-$abono;
     $amortizacion[]=[$j,$saldo,$interes,$abono,$pago,$cierre,$flujoProyecto-$pago];
     $saldo=$cierre;
  }
  $fuentesCapital=[];
  foreach(['prestamo'=>'Préstamo','bonos'=>'Bonos','propio'=>'Capital propio'] as $clave=>$nombre){
    $datos=$r->validate(["monto_$clave"=>'nullable|numeric|decimal:0,2|min:0|max:1000000000',"tasa_$clave"=>'nullable|numeric|decimal:0,2|min:0|max:100']);
    $fuentesCapital[$clave]=['nombre'=>$nombre,'monto'=>(float)($datos["monto_$clave"]??0),'tasa'=>(float)($datos["tasa_$clave"]??0)];
  }
  $capitalTotal=array_sum(array_column($fuentesCapital,'monto'));
  $costoCapital=0;
  foreach($fuentesCapital as &$fuente){
    $fuente['peso']=$capitalTotal>0?$fuente['monto']/$capitalTotal:0;
    $fuente['aporte']=$fuente['peso']*$fuente['tasa'];
    $costoCapital+=$fuente['aporte'];
  }
  unset($fuente);
  return view('inversion.valor-tiempo',compact('fuentesCapital','capitalTotal','costoCapital','sistema','flujoProyecto','amortizacion','p','tasa','n','m','resultados','factores'));
 }
 public function sensibilidad(Request $request){
  $data=self::calculos(DecisionInversion::seleccionada($request));
  $analisis=[];
  foreach($data['evals'] as $e){
   try{
    $cfg=$data['cfg'];
    $analisis[]=['nombre'=>$e['alt']['nombre'],'resultado'=>F::sensibilidad((array)$e['alt'],$e['serv'],$cfg)];
   }catch(\Throwable $ex){$analisis[]=['nombre'=>$e['alt']['nombre'],'error'=>$ex->getMessage()];}
  }
  $data['analisis']=$analisis;
  return view('inversion.sensibilidad',$data);
 }

 public function reemplazo(Request $request){
  $decision = DecisionInversion::seleccionada($request);
  $cfg = $decision?->only(['tmar']) ?? [];
  $i=(float)($cfg['tmar']??12)/100;
  $activos=Activo::orderBy('id')->get();
  $alternativas=$decision?->alternativas()->whereNotNull('servicio_id')->where('vida_util', '>=', 1)->whereNotNull('costo_inicial')->orderBy('id')->get() ?? collect();
  $retadores=[];
  foreach($alternativas as $a){
   $retadores[]=['categoria'=>mb_strtolower(trim((string) $a->categoria_equipo)), 'nombre'=>$a->nombre,'costo_inicial'=>(float)$a->costo_inicial,'valor_salvamento'=>(float)$a->valor_salvamento,
    'vida_util'=>(int)$a->vida_util,'cao'=>(float)$a->energia_anual+(float)$a->mantenimiento_anual];
  }
  $resultados=[];
  foreach($activos as $act){
   $vm=(float)($act->valor_mercado ?? (float)$act->costo * pow(1-0.15,(int)$act->vida_util));
   $vr=(int)$act->vida_restante>=1 ? (int)$act->vida_restante : max(1,(int)$act->vida_util);
   $cao=(float)($act->cao_anual ?? 0);
   $defensor=['nombre'=>$act->nombre,'valor_mercado'=>$vm,'valor_salvamento'=>(float)$act->valor_salvamento,
    'vida_restante'=>$vr,'cao'=>$cao];
   $categoria = mb_strtolower(trim((string) $act->categoria_equipo));
   $compatibles = array_filter($retadores, fn ($retador) => $categoria !== '' && $retador['categoria'] === $categoria);
   try{$resultados[]=F::analizarReemplazo($defensor,$compatibles,$i);}catch(\Throwable $e){$resultados[]=['error'=>$e->getMessage(),'defensor'=>$defensor];}
  }
  return view('inversion.reemplazo',compact('activos','alternativas','resultados','cfg','decision'));
 }

 public function activosDepreciacion(Request $request){
  $periodo = PeriodoContable::deSolicitud($request);
  $cfg = C::cfg();
  $metodo = $cfg['metodo_dep'] ?? 'lr';
  $periodoAjuste = PeriodoContable::configurado($cfg);
  $plan = DepreciacionContable::calcular($periodo, $metodo);
  $registrados = DB::table('asientos as a')->join('movimientos as m', 'm.asiento_id', '=', 'a.id')
    ->whereIn('a.origen', ['auto_dep', 'auto_dep_legacy'])->where('m.cuenta', '5105')
    ->whereBetween('a.fecha', [$periodo->desde, $periodo->hasta])
    ->orderBy('a.fecha')->get(['a.id', 'a.fecha', 'a.origen', 'm.debe']);
  $activos=[];
  foreach(Activo::orderBy('id')->get() as $a){
   $tablas=[];
   try{foreach(['lr'=>'Línea recta','sda'=>'Suma de dígitos','ddb'=>'Saldo decreciente doble'] as $k=>$nombre)$tablas[$nombre]=F::cuadro((float)$a->costo,F::depreciacion($k,(float)$a->costo,(float)$a->valor_salvamento,(int)$a->vida_util));}
   catch(\Throwable $e){$tablas=['Error'=>[['anio'=>'—','dep'=>0,'acum'=>0,'libro'=>0]]];}
   $activos[]=['a'=>$a,'tablas'=>$tablas];
  }
  return view('inversion.activos', compact('activos', 'periodo', 'plan', 'metodo', 'registrados', 'periodoAjuste'));
 }
}
