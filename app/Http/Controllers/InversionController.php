<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\FinanzasService as F;
use App\Services\ContabilidadService as C;
use App\Models\Alternativa;
use App\Models\Servicio;
use App\Models\Activo;
use App\Models\Traza;
use App\Models\VerificacionManual;
use App\Services\DepreciacionContable;
use App\Services\PeriodoContable;
use App\Http\Requests\VerificacionRequest;

class InversionController extends Controller {
 public static function calculos(): array {
  $cfg=C::cfg();$referencia=PeriodoContable::referencia($cfg);$costos=C::costos($referencia);$map=[];
  foreach($costos['filas'] as $fila)$map[$fila['id']]=$fila;
  $evals=[];$errores=[];
  foreach(Alternativa::orderBy('id')->get() as $a){
   $s=Servicio::find($a->servicio_id);
   if(!$s){$errores[]="Alternativa #{$a->id}: servicio inexistente";continue;}
   $serv=$s->toArray();
   if(isset($map[$s->id]))foreach(['md','mod','cif'] as $k)$serv[$k]=$map[$s->id][$k];
   try{
      $e=F::evaluar($a->toArray(),$serv,$cfg);
      $e['fuentes']=Traza::join('fuentes as f','f.id','=','trazas.fuente_id')
        ->where('trazas.entidad','alt')->where('trazas.ref_id',$a->id)
        ->select('trazas.campo','trazas.fuente_id','f.descripcion','f.tipo')->get()->all();
      $evals[]=$e;
   }catch(\Throwable $e){$errores[]="Alternativa #{$a->id}: ".$e->getMessage();}
  }
  try{$comparacion=F::comparar($evals);}catch(\Throwable $e){$comparacion=null;$errores[]=$e->getMessage();}
  return compact('evals','comparacion','cfg','errores','referencia');
 }
 public function evaluacion(){return view('inversion.evaluacion',self::calculos());}
 public function comparar(){return view('inversion.comparar',self::calculos());}
 public function verificacion(){
  $a=self::calculos();$manual=VerificacionManual::all()->groupBy('alt_id');$a['manual']=$manual;
  return view('inversion.verificacion',$a);
 }
 public function guardarVerificacion(VerificacionRequest $r){
  $v=$r->validated();
  if (isset($v['tir'])) {
   $v['tir'] = (float) $v['tir'] / 100;
  }
  DB::transaction(function()use($v){
   VerificacionManual::where('alt_id',$v['alt_id'])->delete();
   foreach(['vpn','tir','caue','bc'] as $indicador){if(isset($v[$indicador]))VerificacionManual::create([
     'alt_id'=>$v['alt_id'],'indicador'=>$indicador,'valor'=>$v[$indicador],'nota'=>$v['nota']??'']);}
   C::log('Control manual registrado',"Alternativa #{$v['alt_id']}");
  });
  return back()->with('ok','Cálculos manuales guardados para comparación.');
 }
 public function valorTiempo(Request $r){
  $v=$r->validate(['capital'=>'nullable|numeric|decimal:0,2|min:0|max:1000000000','tasa'=>'nullable|numeric|decimal:0,2|min:0|max:100','periodos'=>'nullable|integer|min:1|max:30','m'=>'nullable|integer|min:1|max:365']);
  $p=(float)($v['capital']??1000);$tasa=(float)($v['tasa']??(C::cfg()['tmar']??12));$n=(int)($v['periodos']??5);$m=(int)($v['m']??1);$i=$tasa/100;
  $resultados=['interes_simple'=>$p*$i*$n,'monto_simple'=>$p*(1+$i*$n),'monto_compuesto'=>$p*pow(1+$i,$n),
     'interes_compuesto'=>$p*(pow(1+$i,$n)-1), 'tasa_efectiva'=>pow(1+$i/$m,$m)-1,'tasa_nominal'=>$m*(pow(1+$i,1/$m)-1)];
  $factores=[];for($k=1;$k<=$n;$k++)$factores[]=['n'=>$k,'pf'=>F::pf($i,$k),'fp'=>F::fp($i,$k),'pa'=>F::pa($i,$k),'ap'=>F::ap($i,$k),'fa'=>F::fa($i,$k),'af'=>F::af($i,$k)];
  return view('inversion.valor-tiempo',compact('p','tasa','n','m','resultados','factores'));
 }
 public function sensibilidad(){
  $data=self::calculos();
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

 public function reemplazo(){
  $cfg=C::cfg();
  $i=(float)($cfg['tmar']??12)/100;
  $activos=Activo::orderBy('id')->get();
  $alternativas=Alternativa::orderBy('id')->get();
  $retadores=[];
  foreach($alternativas as $a){
   $retadores[]=['nombre'=>$a->nombre,'costo_inicial'=>(float)$a->costo_inicial,'valor_salvamento'=>(float)$a->valor_salvamento,
    'vida_util'=>(int)$a->vida_util,'cao'=>(float)$a->energia_anual+(float)$a->mantenimiento_anual];
  }
  $resultados=[];
  foreach($activos as $act){
   $vm=(float)($act->valor_mercado ?? (float)$act->costo * pow(1-0.15,(int)$act->vida_util));
   $vr=(int)$act->vida_restante>=1 ? (int)$act->vida_restante : max(1,(int)$act->vida_util);
   $cao=(float)($act->cao_anual ?? 0);
   $defensor=['nombre'=>$act->nombre,'valor_mercado'=>$vm,'valor_salvamento'=>(float)$act->valor_salvamento,
    'vida_restante'=>$vr,'cao'=>$cao];
   try{$resultados[]=F::analizarReemplazo($defensor,$retadores,$i);}catch(\Throwable $e){$resultados[]=['error'=>$e->getMessage(),'defensor'=>$defensor];}
  }
  return view('inversion.reemplazo',compact('activos','alternativas','resultados','cfg'));
 }

 public function activosDepreciacion(Request $request){
  $periodo = PeriodoContable::deSolicitud($request);
  $cfg = C::cfg();
  $metodo = $cfg['metodo_dep'] ?? 'lr';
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
  return view('inversion.activos', compact('activos', 'periodo', 'plan', 'metodo', 'registrados'));
 }
}
