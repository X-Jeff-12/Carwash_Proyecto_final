<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ContabilidadService as C;
use App\Models\Bitacora;

use App\Services\SimpleXlsx;

class ReporteController extends Controller {
 public function index(){
  $cfg=C::cfg();$e=C::estados();$costos=C::costos();$diag=C::conciliacion();
  $inversion=InversionController::calculos();
  return view('reportes',compact('cfg','e','costos','diag','inversion'));
 }
 public function historial(){ $filas=Bitacora::orderByDesc('id')->paginate(40);return view('historial',compact('filas')); }
 public function respaldo(){
   $tables=['config','fuentes','trazas','cuentas','asientos','movimientos','servicios','activos','alternativas','verificacion_manual','ventas','pagos_personal','pendientes','mantenimientos','productos','bitacora'];
   $data=[];foreach($tables as $t)$data[$t]=DB::table($t)->get()->all();
   $json=json_encode(['exportado'=>now()->toIso8601String(),'empresa'=>C::cfg()['empresa']??'Car Wash Hernández','tablas'=>$data],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   return response()->streamDownload(function()use($json){echo $json;},'carwash_backup_'.now()->format('Ymd_His').'.json',['Content-Type'=>'application/json']);
 }

 /** T12: Exportar reporte PDF con DomPDF */
 public function exportarPdf(){
   $cfg=C::cfg();$e=C::estados();$costos=C::costos();
   $inversion=InversionController::calculos();
   $html=view('reportes.pdf',compact('cfg','e','costos','inversion'))->render();
   $dompdf=new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'defaultFont'=>'Helvetica']);
   $dompdf->loadHtml($html);
   $dompdf->setPaper('letter','portrait');
   $dompdf->render();
   return response($dompdf->output(),200,['Content-Type'=>'application/pdf',
     'Content-Disposition'=>'attachment; filename="reporte_carwash_'.now()->format('Ymd').'.pdf"']);
 }

 /** T12: Exportar reporte Excel (.xlsx) sin dependencias externas */
 public function exportarExcel(){
   $cfg=C::cfg();$e=C::estados();$costos=C::costos();
   $inversion=InversionController::calculos();
   $xlsx=new SimpleXlsx();

   // Hoja 1: Estado de Resultados
   $filas=[['Cuenta','Tipo','Saldo']];
   foreach(C::hoja()['filas'] as $c){$filas[]=[$c['codigo'].' '.$c['nombre'],$c['tipo'],$c['ba_d']-$c['ba_h']];}
   $filas[]=['','Ingresos totales',(float)$e['totales']['ingresos']];
   $filas[]=['','Costos totales',(float)$e['totales']['costos']];
   $filas[]=['','Gastos totales',(float)$e['totales']['gastos']];
   $filas[]=['','Utilidad del periodo',(float)$e['utilidad']];
   $xlsx->addSheet('Estados Financieros',$filas);

   // Hoja 2: Costos por servicio
   $filas2=[['Servicio','Peso','MD','MOD','CIF','Costo total','Precio','Margen']];
   foreach($costos['filas'] as $f){
    $ct=(float)$f['md']+(float)$f['mod']+(float)$f['cif'];
    $filas2[]=[$f['nombre'],(float)$f['peso'],(float)$f['md'],(float)$f['mod'],(float)$f['cif'],$ct,(float)$f['precio'],(float)$f['precio']-$ct];
   }
   $filas2[]=['TOTAL','',(float)$costos['totales']['md'],(float)$costos['totales']['mod'],(float)$costos['totales']['cif'],(float)$costos['totales']['md']+(float)$costos['totales']['mod']+(float)$costos['totales']['cif'],'',''];
   $xlsx->addSheet('Costos',$filas2);

   // Hoja 3: Evaluación económica
   $filas3=[['Alternativa','Inversión','Vida útil','VPN AI','TIR AI','VPN DI','TIR DI','CAUE DI','B/C DI','TIRV DI','Nivel']];
   foreach($inversion['evals'] as $alt){
    $filas3[]=[$alt['alt']['nombre'],(float)$alt['alt']['costo_inicial'],(int)$alt['n'],
     (float)$alt['ai']['vpn'],$alt['ai']['tir']!==null?(float)$alt['ai']['tir']:'N/D',
     (float)$alt['di']['vpn'],$alt['di']['tir']!==null?(float)$alt['di']['tir']:'N/D',
     (float)$alt['di']['caue'],$alt['di']['bc']!==null?(float)$alt['di']['bc']:'N/D',
     isset($alt['di']['tirv'])&&$alt['di']['tirv']!==null?(float)$alt['di']['tirv']:'N/D',
     $alt['alt']['nivel']??''];
   }
   $xlsx->addSheet('Evaluación',$filas3);

   // Hoja 4: Flujos de efectivo por alternativa
   foreach($inversion['evals'] as $alt){
    $nombre=substr($alt['alt']['nombre'],0,25);
    $filasF=[['Año','Ingreso','Costo','Depreciación','UAI','Impuesto','FNE','Salvamento','Flujo DI']];
    $filasF[]=[0,'','','','','','','',(float)$alt['flujo_di'][0]];
    foreach($alt['filas_di'] as $fila){
     $filasF[]=[(int)$fila['anio'],(float)$fila['ingreso'],(float)$fila['costo'],(float)$fila['dep'],
      (float)$fila['uai'],(float)$fila['imp'],(float)$fila['fne'],(float)$fila['salv'],
      (float)$alt['flujo_di'][$fila['anio']]];
    }
    $xlsx->addSheet('Flujos '.$nombre,$filasF);
   }

   $registros=\App\Models\VerificacionManual::all()->groupBy('alt_id');
   $control=[['Alternativa',...\App\Models\VerificacionManual::COLUMNAS]];
   foreach($inversion['evals'] as $evaluacion){
     $manual=($registros[$evaluacion['alt']['id']]??collect())->keyBy('indicador');
     foreach(\App\Models\VerificacionManual::filas($evaluacion,$manual) as $fila) $control[]=[$evaluacion['alt']['nombre'],...$fila];
   }
   $xlsx->addSheet('Verificación cruzada',$control);
   $content=$xlsx->generate();
   return response($content,200,[
     'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
     'Content-Disposition'=>'attachment; filename="reporte_carwash_'.now()->format('Ymd').'.xlsx"',
     'Content-Length'=>strlen($content)]);
 }
}
