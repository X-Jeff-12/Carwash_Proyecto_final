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
   $consulta = $model === Alternativa::class ? Alternativa::whereHas('decision', fn ($q) => $q->vigentes()) : $model::query();
   foreach($consulta->selectRaw('nivel, COUNT(*) AS n')->groupBy('nivel')->get() as $r){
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
   $consulta = $model === Alternativa::class ? Alternativa::whereHas('decision', fn ($q) => $q->vigentes()) : $model::query();
   foreach($consulta->selectRaw('nivel, COUNT(*) AS n')->groupBy('nivel')->get() as $r){
    $nivel[$r->nivel]=($nivel[$r->nivel]??0)+$r->n;
   }
  }
  $faltantes=[];$total=0;
  $alternativas = Alternativa::whereHas('decision', fn ($q) => $q->vigentes())->get();
  $trazas = Traza::where('entidad', 'alt')->whereIn('ref_id', $alternativas->modelKeys())
   ->selectRaw('ref_id, campo, COUNT(DISTINCT fuente_id) AS cantidad')->groupBy('ref_id', 'campo')->get()->groupBy('ref_id');
  foreach ($alternativas as $alternativa) {
   $conteos = $trazas->get($alternativa->id, collect())->pluck('cantidad', 'campo');
   foreach (config('sic.campos_traza.alternativas') as $campo) {
    if (in_array($campo, Alternativa::DATOS_OPCIONALES, true) && $alternativa->$campo === null) {
     continue;
    }
    $total++;
    $cantidad = $conteos->get($campo, 0);
    if ($cantidad < 2) {
     $etiqueta = config("sic.modulos.alternativas.campos.$campo.0", $campo);
     $faltantes[] = "{$alternativa->nombre} · {$etiqueta} ({$cantidad}/2)";
    }
   }
  }
  foreach(Servicio::where('es_adicional',0)->get() as $s){$total++;$n=Traza::where('entidad','serv')->where('ref_id',$s->id)->where('campo','precio')->distinct()->count('fuente_id');if($n<2)$faltantes[]="{$s->nombre} · precio ({$n}/2)";}
  $parametros = Traza::where('entidad', 'decision')->where('campo', 'tmar')
   ->selectRaw('ref_id, COUNT(DISTINCT fuente_id) AS cantidad')
   ->groupBy('ref_id')->pluck('cantidad', 'ref_id');
  foreach (DecisionInversion::vigentes()->orderBy('id')->get(['id', 'nombre']) as $decision) {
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
