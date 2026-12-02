<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Services\ContabilidadService as C;
use App\Models\Servicio;
use App\Models\Activo;
use App\Models\Cuenta;
use App\Models\Fuente;
use App\Models\Traza;
use App\Models\Alternativa;
use App\Models\DecisionInversion;
use App\Models\Venta;
use App\Models\PagoPersonal;
use App\Models\Mantenimiento;
use App\Models\VerificacionManual;
use App\Services\PeriodoContable;
use Illuminate\Support\Carbon;

class CatalogoController extends Controller {
 private function modulo(string $modulo): array { $cfg=config("sic.modulos.{$modulo}"); abort_unless($cfg,404);return $cfg; }
 private function modelo(string $modulo): string {
  return match($modulo){
   'servicios'=>Servicio::class, 'productos'=>\App\Models\Producto::class,
   'activos'=>Activo::class, 'alternativas'=>Alternativa::class,
   'ventas'=>Venta::class, 'pagos_personal'=>PagoPersonal::class,
   'pendientes'=>\App\Models\Pendiente::class, 'mantenimientos'=>Mantenimiento::class,
  };
 }
 private function entidades(?string $cuentaExistente = null): array {
  $cuentas = Cuenta::operativas();
  if ($cuentaExistente !== null) {
   $cuentas->orWhere('codigo', $cuentaExistente);
  }

  return ['servicios'=>Servicio::orderBy('nombre')->get(), 'activos'=>Activo::orderBy('nombre')->get(),
          'cuentas'=>$cuentas->orderBy('codigo')->get(),'fuentes'=>Fuente::orderBy('id')->get()];
 }
 public function index(string $modulo,Request $request){
  $cfg = $this->modulo($modulo);
  $modelo = $this->modelo($modulo);
  $consulta = $modelo::query();
  $decision = $modulo === 'alternativas' ? DecisionInversion::seleccionada($request) : null;
  if ($modulo === 'alternativas') {
   if (!$decision) return redirect()->route('decisiones.index');
   $consulta->where('decision_id', $decision->id)->with('servicio');
  }
  $periodo = $modulo === 'ventas' ? PeriodoContable::deSolicitud($request) : null;
  if ($periodo) {
   $consulta->with('servicio')->delPeriodo($periodo);
  }
  $parametros = $decision ? ['decision' => $decision->id] : ($periodo?->parametros() ?? []);
  $puedeEditar = $request->user()->isEditor();
  $edicion = $decision ? clone $consulta : $modelo::query();
  $busqueda = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
  $campoBusqueda = match ($modulo) {
   'ventas' => 'servicio',
   'mantenimientos' => 'activo',
   'pagos_personal' => 'trabajador',
   'pendientes' => 'tercero',
   default => 'nombre',
  };
  if ($busqueda !== '') {
   $patron = '%'.$busqueda.'%';
   if (in_array($campoBusqueda, ['servicio', 'activo'], true)) {
    $consulta->whereHas($campoBusqueda, fn ($relacion) => $relacion->whereLike('nombre', $patron));
   } else {
    $consulta->whereLike($campoBusqueda, $patron);
   }
   $parametros['q'] = $busqueda;
  }
  $filas = $consulta->orderByDesc('id')->paginate(15)->appends($parametros);
  $ed = $puedeEditar && $request->filled('editar') ? $edicion->findOrFail($request->integer('editar')) : null;
  if ($modulo === 'ventas' && $ed?->contabilizado) {
   return redirect()->route('catalogo', ['modulo' => $modulo] + $periodo->parametros())
    ->withErrors(['registro' => 'Esta venta ya está contabilizada.']);
  }
  $mostrarFormulario = $puedeEditar && ($ed || $request->boolean('nuevo'));
  $ventasPendientes = $modulo === 'ventas' && $puedeEditar && !$mostrarFormulario
   ? Venta::pendientes()->delPeriodo($periodo)->count()
   : 0;
  $entidades = $mostrarFormulario ? $this->entidades($ed?->cuenta_contra) : [];
  $trazas = [];
  if($ed && isset(config('sic.campos_traza')[$modulo])){
   $tipo=$modulo==='alternativas'?'alt':'serv';
   foreach(Traza::where('entidad',$tipo)->where('ref_id',$ed->id)->get() as $r)$trazas[$r->campo][]=$r->fuente_id;
  }
  $importe = null;
  if ($modulo === 'ventas' && !$mostrarFormulario && $request->boolean('calcular_venta')) {
   $datos = $request->validate([
    'unidades' => 'required|integer|min:1|max:1000000',
    'precio' => 'required|numeric|decimal:0,2|min:0|max:1000000',
   ]);
   $importe = Venta::importe($datos['unidades'], $datos['precio']);
  }

  if ($decision && $mostrarFormulario) {
   $costos = array_column(C::costos($decision->referencia())['filas'], null, 'id');
   $servicios = $entidades['servicios']->map(fn ($servicio) => [
    'id' => $servicio->id, 'nombre' => $servicio->nombre, 'precio' => (float) $servicio->precio,
    'costo' => isset($costos[$servicio->id])
     ? $costos[$servicio->id]['md'] + $costos[$servicio->id]['mod']
     : ($servicio->es_adicional ? 0.0 : null),
   ]);
   return view('inversion.alternativas.formulario', compact('cfg', 'ed', 'entidades', 'trazas', 'decision', 'servicios'));
  }

  return view('catalogo.index',compact('importe', 'modulo', 'cfg', 'filas', 'ed', 'entidades', 'trazas', 'mostrarFormulario', 'puedeEditar', 'ventasPendientes', 'periodo', 'decision', 'busqueda'));
 }
 private function recoger(Request $r,string $modulo,array $cfg): array {
  $rules=[];$required=['nombre','fecha','tipo','trabajador','tercero','concepto','servicio_id','vida_util'];
  foreach($cfg['campos'] as $k=>$def){
    $tipo=$def[1];$base=in_array($k,$required,true)?'required':'nullable';
    if(in_array($tipo, ['number', 'money'], true))$base.='|numeric|decimal:0,2|min:0|max:1000000000';
    elseif($tipo==='percent')$base.='|numeric|decimal:0,2|min:0|max:99.99';
    elseif($tipo==='count')$base.='|integer|min:0|max:1000000000';
    elseif($tipo==='integer')$base.='|integer|min:1|max:300';
    elseif($tipo==='boolean')$base.='|boolean';
    elseif($tipo==='date')$base.='|date_format:Y-m-d';
    elseif($tipo==='nivel')$base.='|'.Rule::in(array_keys(config('sic.niveles')));
    elseif($tipo==='servicio')$base.='|integer|exists:servicios,id';
    elseif($tipo==='activo')$base.='|integer|exists:activos,id';
    elseif($tipo==='cuenta')$base.='|string|exists:cuentas,codigo';
    elseif($tipo==='tipo_pendiente')$base.='|'.Rule::in(['cobrar','pagar']);
    else $base.='|string|max:'.($tipo==='textarea'?'5000':'255');
    $rules[$k]=$base;
  }
  if ($modulo === 'alternativas') {
   $rules['costo_inicial'] = 'required|numeric|decimal:0,2|min:0|max:1000000000';
   $rules['precio_proyectado'] .= '|required_with:precio_actual';
   $rules['precio_actual'] .= '|lte:precio_proyectado';
  }
  if ($modulo === 'ventas') {
   $rules['cantidad'] = 'required|integer|min:1|max:1000000';
   $rules['precio_unit'] = 'required|numeric|decimal:0,2|min:0.01|max:1000000';
  }
  foreach($cfg['campos'] as $k=>$def)if($def[1]==='boolean')$r->merge([$k=>$r->input($k,0)]);
  $v=Validator::make($r->all(),$rules)->validate();
  foreach($cfg['campos'] as $k=>$def)if(!array_key_exists($k,$v))$v[$k]=null;
  $conservaNulo=['valor_mercado','vida_restante', ...Alternativa::DATOS_OPCIONALES];
  foreach($cfg['campos'] as $k=>$def)if(in_array($def[1],['number','integer','money','percent','count','boolean'],true)&&($v[$k]===null||$v[$k]==='')&&!in_array($k,$conservaNulo,true))$v[$k]=0;
  foreach($conservaNulo as $k)if(array_key_exists($k,$v)&&$v[$k]==='')$v[$k]=null;
  if($modulo==='servicios' && !(int)$v['es_adicional'] && (float)$v['peso']<=0)throw \Illuminate\Validation\ValidationException::withMessages(['peso'=>'El peso de un servicio de lavado debe ser mayor que cero.']);
  if($modulo==='alternativas'){
   if((float)$v['valor_salvamento']>(float)$v['costo_inicial'])throw \Illuminate\Validation\ValidationException::withMessages(['valor_salvamento'=>'No puede superar el costo inicial.']);
   $v['dep_mercado'] = (float) $v['dep_mercado'] / 100;
  }
  if ($modulo === 'activos') {
   $baseDepreciable = (float) $v['costo'] - (float) $v['valor_salvamento'];
   if ($baseDepreciable < 0) {
    throw \Illuminate\Validation\ValidationException::withMessages(['valor_salvamento' => 'El salvamento no puede superar el costo.']);
   }
   if ((float) $v['dep_acum_previa'] > $baseDepreciable) {
    throw \Illuminate\Validation\ValidationException::withMessages(['dep_acum_previa' => 'La depreciación previa no puede superar el costo menos el salvamento.']);
   }
   if ((float) $v['dep_acum_previa'] > 0 &&
       (!$v['dep_previa_hasta'] || !$v['fecha_adq'] || $v['dep_previa_hasta'] < $v['fecha_adq'] ||
        $v['dep_previa_hasta'] !== Carbon::parse($v['dep_previa_hasta'])->endOfMonth()->toDateString())) {
    throw \Illuminate\Validation\ValidationException::withMessages(['dep_previa_hasta' => 'Indica la fecha de adquisición y el último día del mes hasta el cual se reconoció la depreciación previa.']);
   }
  }
  if($modulo==='pendientes'&&(float)$v['abonado']>(float)$v['monto'])throw \Illuminate\Validation\ValidationException::withMessages(['abonado'=>'Los abonos no pueden superar el monto.']);
  return $v;
 }
 public function guardar(string $modulo,Request $r){
  $cfg=$this->modulo($modulo);$v=$this->recoger($r,$modulo,$cfg);
  $periodo = $modulo === 'ventas' ? PeriodoContable::deSolicitud($r) : null;
  $decision = $modulo === 'alternativas' ? DecisionInversion::seleccionada($r) : null;
  abort_if($modulo === 'alternativas' && !$decision, 404);
  $camposFuente = config('sic.campos_traza.alternativas');
  $fuenteNueva = [];
  if ($decision && $r->anyFilled(['cotizacion.campo', 'cotizacion.referencia', 'cotizacion.url', 'cotizacion.importe'])) {
   $fuenteNueva = $r->validate([
    'cotizacion.campo' => ['required', Rule::in($camposFuente)],
    'cotizacion.referencia' => 'required|string|max:500',
    'cotizacion.url' => 'required|url:http,https|max:2048',
    'cotizacion.fecha' => 'required|date_format:Y-m-d',
    'cotizacion.importe' => 'nullable|numeric|decimal:0,2|min:0|max:1000000000',
   ])['cotizacion'];
  }
  DB::transaction(function()use($r,$modulo,$v,$decision,$fuenteNueva){
   $id=$r->filled('id')?$r->integer('id'):null;$modelo=$this->modelo($modulo);
   $actual = null;
   if($id){
      $consulta = $modelo::query();
      if ($decision || $modulo === 'ventas') {
       $consulta->lockForUpdate();
      }
      if ($decision) {
       $consulta->where('decision_id', $decision->id);
      }
      $actual = $consulta->findOrFail($id);
      if($modulo==='ventas' && $actual->contabilizado)abort(422,'No se puede editar una venta contabilizada');
   }
   if (in_array($v['cuenta_contra'] ?? null, Cuenta::CUENTAS_ISR_HISTORICAS, true)
       && $actual?->cuenta_contra !== $v['cuenta_contra']) {
    throw \Illuminate\Validation\ValidationException::withMessages(['cuenta_contra' => 'Esta cuenta está reservada para el historial.']);
   }
   if ($actual) {
      $actual->update($v);
   }else{
       if($modulo==='ventas')$v['contabilizado']=0;
       if($modulo==='servicios')$v+=['md'=>0,'mod'=>0,'cif'=>0,'demo'=>0];
       $registro = $decision
        ? $decision->alternativas()->create($v + ['demo' => 0])
        : $modelo::query()->create($v);
       $id = $registro->getKey();
   }
   if(isset(config('sic.campos_traza')[$modulo])&&$r->input('_edit_fuentes')==='1'){
       $tipo=$modulo==='alternativas'?'alt':'serv';
       Traza::where('entidad',$tipo)->where('ref_id',$id)->delete();
       foreach(config("sic.campos_traza.{$modulo}") as $campo){
          $fids=$r->input('f_'.$campo,[]);
          if(!is_array($fids))continue;
          foreach(array_unique($fids) as $fid){
            if(Fuente::where('id',$fid)->exists())Traza::create(['entidad'=>$tipo,'ref_id'=>$id,'campo'=>$campo,'fuente_id'=>$fid]);
          }
       }
   }
   if ($fuenteNueva) {
    $campo = $fuenteNueva['campo'];
    unset($fuenteNueva['campo']);
    $fuente = Fuente::create($fuenteNueva + [
     'tipo' => 'cotizacion', 'anexo' => '', 'demo' => 0,
     'descripcion' => $v['nombre'].' · '.config("sic.modulos.alternativas.campos.$campo.0"),
    ]);
    Traza::create(['entidad' => 'alt', 'ref_id' => $id, 'campo' => $campo, 'fuente_id' => $fuente->id]);
   }
   if($modulo==='activos'){C::regenerarAjusteDepreciacion();C::recalcularCostos();}
   if($modulo==='servicios')C::recalcularCostos();
   C::log(ucfirst($modulo).' guardado',"#{$id}");
  });
  $parametros = ['modulo' => $modulo] + ($decision ? ['decision' => $decision->id] : []);
  if ($periodo) {
   $fecha = Carbon::parse($v['fecha']);
   $parametros += $v['fecha'] >= $periodo->desde && $v['fecha'] <= $periodo->hasta
     ? $periodo->parametros()
     : ['desde' => $fecha->copy()->startOfMonth()->toDateString(), 'hasta' => $fecha->endOfMonth()->toDateString()];
  }
  return redirect()->route('catalogo', $parametros)->with('ok', 'Registro guardado.');
 }
 public function borrar(string $modulo,int $id, Request $request){
  $this->modulo($modulo);
  $modelo = $this->modelo($modulo);
  $decision = $modulo === 'alternativas' ? DecisionInversion::seleccionada($request) : null;
  abort_if($modulo === 'alternativas' && !$decision, 404);
  $eliminado = DB::transaction(function () use ($modulo, $id, $modelo, $decision) {
   $consulta = $modelo::query();
   if ($decision || $modulo === 'ventas') {
    $consulta->lockForUpdate();
   }
   if ($decision) {
    $consulta->where('decision_id', $decision->id);
   }
   $row = $consulta->findOrFail($id);
   $dep = match ($modulo) {
    'servicios' => Alternativa::where('servicio_id', $id)->exists() || Venta::where('servicio_id', $id)->exists(),
    'activos' => Mantenimiento::where('activo_id', $id)->exists(),
    'ventas' => (bool) $row->contabilizado,
    'pagos_personal', 'mantenimientos' => (bool) $row->asiento_id,
    default => false,
   };
   if ($dep) {
    return false;
   }

   $row->delete();
   if($modulo==='alternativas'){
    Traza::where('entidad','alt')->where('ref_id',$id)->delete();
    VerificacionManual::where('alt_id',$id)->delete();
   }elseif($modulo==='servicios')Traza::where('entidad','serv')->where('ref_id',$id)->delete();
   if($modulo==='activos'){C::regenerarAjusteDepreciacion();C::recalcularCostos();}
   if($modulo==='servicios')C::recalcularCostos();
   C::log(ucfirst($modulo).' eliminado',"#{$id}");

   return true;
  });

  return $eliminado
   ? back()->with('ok', 'Registro eliminado.')
   : back()->withErrors(['registro' => 'No se puede borrar: tiene registros asociados o contabilizados.']);
 }
}
