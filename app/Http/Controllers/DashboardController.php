<?php
namespace App\Http\Controllers;
use App\Services\ContabilidadService as C;
use App\Models\Asiento;
use App\Models\Servicio;
use App\Models\Activo;
use App\Models\Alternativa;
use App\Models\DecisionInversion;
use App\Models\Traza;
use Illuminate\Http\Request;
use App\Services\PeriodoContable;

class DashboardController extends Controller {
 public function index(Request $request){
  $periodo = PeriodoContable::deSolicitud($request);
  $est=C::estados($periodo);$c=C::conciliacion($periodo);$costos=C::costos($periodo);$nivel=[];
  foreach([Asiento::class,Servicio::class,Activo::class,Alternativa::class] as $model){
   foreach($model::selectRaw('nivel, COUNT(*) AS n')->groupBy('nivel')->get() as $r){
    $nivel[$r->nivel]=($nivel[$r->nivel]??0)+$r->n;
   }
  }
  $totalUsers=\App\Models\User::count();
  return view('dashboard',compact('est','c','costos','nivel','totalUsers','periodo'));
 }
 public function diagnostico(Request $request){
  $periodo = PeriodoContable::deSolicitud($request);
  $c=C::conciliacion($periodo);$nivel=[];
  foreach([Asiento::class,Servicio::class,Activo::class,Alternativa::class] as $model){
   foreach($model::selectRaw('nivel, COUNT(*) AS n')->groupBy('nivel')->get() as $r){
    $nivel[$r->nivel]=($nivel[$r->nivel]??0)+$r->n;
   }
  }
  $faltantes=[];$total=0;
  foreach(Alternativa::all() as $a){foreach(config('sic.campos_traza.alternativas') as $campo){$total++;$n=Traza::where('entidad','alt')->where('ref_id',$a->id)->where('campo',$campo)->distinct()->count('fuente_id');if($n<2)$faltantes[]="{$a->nombre} · {$campo} ({$n}/2)";}}
  foreach(Servicio::where('es_adicional',0)->get() as $s){$total++;$n=Traza::where('entidad','serv')->where('ref_id',$s->id)->where('campo','precio')->distinct()->count('fuente_id');if($n<2)$faltantes[]="{$s->nombre} · precio ({$n}/2)";}
  $parametros = Traza::where('entidad', 'decision')->where('campo', 'tmar')
   ->selectRaw('ref_id, COUNT(DISTINCT fuente_id) AS cantidad')
   ->groupBy('ref_id')->pluck('cantidad', 'ref_id');
  foreach (DecisionInversion::orderBy('id')->get(['id', 'nombre']) as $decision) {
   $total++;
   $cantidad = $parametros->get($decision->id, 0);
   if ($cantidad < 2) {
    $faltantes[] = "{$decision->nombre} · TMAR ({$cantidad}/2)";
   }
  }
  return view('diagnostico',compact('c','nivel','faltantes','total','periodo'));
 }
 public function manual(){ return view('manual'); }
}
