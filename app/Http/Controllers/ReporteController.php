<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\ContabilidadService as C;
use App\Models\Bitacora;
use App\Models\DecisionInversion;
use App\Models\VerificacionManual;

use App\Services\SimpleXlsx;
use App\Services\PeriodoContable;

class ReporteController extends Controller {
 private function datos(Request $request): array
 {
   $periodo = PeriodoContable::deSolicitud($request);
   $cfg = C::cfg();
   $e = C::estados($periodo);
   $costos = C::costos($periodo);
   $diag = C::conciliacion($periodo);
   $decision = DecisionInversion::seleccionada($request);
   $inversion = InversionController::calculos($decision);

   return compact('cfg', 'e', 'costos', 'diag', 'inversion', 'periodo', 'decision');
 }

 public function index(Request $request)
 {
   return view('reportes', $this->datos($request) + [
     'decisiones' => DecisionInversion::vigentes()->orderBy('nombre')->get(['id', 'nombre']),
   ]);
 }
 public function historial(){ $filas=Bitacora::orderByDesc('id')->paginate(40);return view('historial',compact('filas')); }
 public function respaldo(){
   $tables=['config','fuentes','trazas','cuentas','asientos','movimientos','servicios','activos','decisiones_inversion','alternativas','verificacion_manual','ventas','pagos_personal','pendientes','mantenimientos','productos','bitacora'];
   $data=[];foreach($tables as $t)$data[$t]=DB::table($t)->get()->all();
   $json=json_encode(['exportado'=>now()->toIso8601String(),'empresa'=>C::cfg()['empresa']??'Car Wash Hernández','tablas'=>$data],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
   return response()->streamDownload(function()use($json){echo $json;},'carwash_backup_'.now()->format('Ymd_His').'.json',['Content-Type'=>'application/json']);
 }

 /** T12: Exportar reporte PDF con DomPDF */
 public function exportarPdf(Request $request)
 {
   $html = view('reportes.pdf', $this->datos($request))->render();
   $dompdf=new \Dompdf\Dompdf(['isRemoteEnabled'=>false,'defaultFont'=>'Helvetica']);
   $dompdf->loadHtml($html);
   $dompdf->setPaper('letter','portrait');
   $dompdf->render();
   return response($dompdf->output(),200,['Content-Type'=>'application/pdf',
     'Content-Disposition'=>'attachment; filename="reporte_carwash_'.now()->format('Ymd').'.pdf"']);
 }

 /** T12: Exportar reporte Excel (.xlsx) sin dependencias externas */
 public function exportarExcel(Request $request)
 {
   ['periodo' => $periodo, 'e' => $e, 'costos' => $costos, 'diag' => $diag, 'inversion' => $inversion, 'decision' => $decision] = $this->datos($request);
   $xlsx = new SimpleXlsx();

   $resumen = [
     ['Concepto', 'Valor'],
     ['Período desde', $periodo->desde],
     ['Período hasta', $periodo->hasta],
     ['Ingresos en libros', $e['totales']['ingresos']],
     ['Saldo inicial de caja', C::saldoInicialCaja($periodo)],
     ['Ventas individuales registradas', $diag['detalleVentas']],
   ];
   if ($diag['usaReferencia']) {
     $resumen[] = ['Lavados y adicionales por conteo', (float) ($diag['ingVeh'] + $diag['ingAd'])];
     $resumen[] = ['Lavados y adicionales en libros', (float) $diag['lavadoLibro']];
     $resumen[] = ['Aromatizantes por conteo', (float) $diag['aroma']];
     $resumen[] = ['Aromatizantes en libros', (float) $diag['productosLibro']];
     $resumen[] = ['Desglose estimado por conteo', $diag['conteo']];
     $resumen[] = ['Diferencia del libro frente al desglose', $diag['diferencia_conteo']];
   }
   $xlsx->addSheet('Período y conciliación', $resumen);
   if ($decision) {
     $supuestos = [
       ['Concepto', 'Valor', 'Porcentaje'],
       ['Decisión', $decision->nombre],
       ['Descripción', $decision->descripcion ?? ''],
       ['TMAR', '', (float) $decision->tmar / 100],
       ['Método de depreciación', DecisionInversion::METODOS[$decision->metodo_dep]],
       ['Costos desde', $decision->referencia_desde],
       ['Costos hasta', $decision->referencia_hasta],
       ['Alternativas por completar', $inversion['borradores']],
     ];
     if ($inversion['comparacion']) {
       $comparacion = $inversion['comparacion'];
       $supuestos[] = ['Horizonte común (años)', $comparacion['horizonte']];
       $supuestos[] = ['Mayor VPN en el horizonte común', $comparacion['mejor_vpn']['alt']['nombre']];
       $supuestos[] = ['Recomendación por VPN', $comparacion['ganador']['alt']['nombre'] ?? 'Sin alternativa con VPN positivo'];
     }
     foreach ($inversion['errores'] as $error) {
       $supuestos[] = ['Observación', $error];
     }
     $xlsx->addSheet('Decisión de inversión', $supuestos, [2]);
   }

   $resultados = [['Sección', 'Código', 'Cuenta', 'Importe']];
   foreach (['ingresos' => 'Ingresos', 'costos' => 'Costos', 'gastos' => 'Gastos'] as $grupo => $etiqueta) {
     foreach ($e[$grupo] as $cuenta) {
       $resultados[] = [$etiqueta, (string) $cuenta['codigo'], $cuenta['nombre'], (float) $cuenta['valor']];
     }
     $resultados[] = [$etiqueta, '', 'Total', (float) $e['totales'][$grupo]];
   }
   $resultados[] = ['Resultado', '', 'Utilidad bruta', $e['utilidad_bruta']];
   $resultados[] = ['Resultado', '', 'Utilidad neta', $e['utilidad']];
   $xlsx->addSheet('Estado de resultados', $resultados);

   $balance = [['Sección', 'Código', 'Cuenta', 'Importe']];
   foreach (['activos' => 'Activos', 'pasivos' => 'Pasivos', 'patrimonio' => 'Patrimonio'] as $grupo => $etiqueta) {
     foreach ($e[$grupo] as $cuenta) {
       $balance[] = [$etiqueta, (string) $cuenta['codigo'], $cuenta['nombre'], (float) $cuenta['valor']];
     }
     $balance[] = [$etiqueta, '', 'Total', (float) $e['totales'][$grupo]];
   }
   $balance[] = ['Patrimonio', '', 'Resultado del período', $e['utilidad']];
   $balance[] = ['Balance', '', 'Diferencia', $e['cuadre']];
   $xlsx->addSheet('Balance general', $balance);

   $filas = [['Servicio', 'Peso', 'MD', 'MOD', 'CIF', 'Costo unitario', 'Precio', 'Margen']];
   foreach ($costos['filas'] as $f) {
     $filas[] = [$f['nombre'], $f['peso'], $f['md'], $f['mod'], $f['cif'], $f['costo'], $f['precio'], $f['margen']];
   }
   ['md' => $md, 'mod' => $mod, 'cif' => $cif] = $costos['totales'];
   $filas[] = ['Totales del período', '', $md, $mod, $cif, $md + $mod + $cif, '', ''];
   $xlsx->addSheet('Costos', $filas);

   $evaluacion = [['Alternativa', 'Inversión', 'Vida útil', 'VPN', 'TIR', 'CAUE', 'B/C', 'TIRV', 'Nivel', 'VPN horizonte común']];
   $flujos = [['Alternativa', 'Año', 'Ingreso', 'Costo', 'Flujo de operación', 'Salvamento', 'Flujo neto']];
   foreach (($inversion['comparacion']['evals'] ?? $inversion['evals']) as $alt) {
     $nombre = $alt['alt']['nombre'];
     $indicadores = $alt['indicadores'];
     $evaluacion[] = [$nombre, (float) $alt['alt']['costo_inicial'], (int) $alt['n'],
       $indicadores['vpn'], $indicadores['tir'] ?? 'N/D', $indicadores['caue'],
       $indicadores['bc'] ?? 'N/D', $indicadores['tirv'] ?? 'N/D', $alt['alt']['nivel'] ?? '', $alt['vpn_hc'] ?? 'N/D'];
     $flujos[] = [$nombre, 0, '', '', '', '', $alt['flujo'][0]];
     foreach ($alt['filas'] as $fila) {
       $flujos[] = [$nombre, (int) $fila['anio'], $fila['ingreso'], $fila['costo'],
         $fila['fne'], $fila['salv'], $alt['flujo'][$fila['anio']]];
     }
   }
   $xlsx->addSheet('Evaluación', $evaluacion, [4, 7]);
   $xlsx->addSheet('Flujos', $flujos);

   $ids = array_column(array_column($inversion['evals'], 'alt'), 'id');
   $registros = VerificacionManual::whereIn('alt_id', $ids)->get()->groupBy('alt_id');
   $control = [['Alternativa', ...VerificacionManual::COLUMNAS]];
   foreach ($inversion['evals'] as $evaluacion) {
     $manual = $registros->get($evaluacion['alt']['id'], collect())->keyBy('indicador');
     foreach (VerificacionManual::filas($evaluacion, $manual) as $fila) {
       $control[] = [$evaluacion['alt']['nombre'], ...array_map(fn ($valor) => is_float($valor) ? round($valor, 2) : ($valor ?? ''), $fila)];
     }
   }
   $xlsx->addSheet('Verificación cruzada', $control);

   $content=$xlsx->generate();
   return response($content,200,[
     'Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
     'Content-Disposition'=>'attachment; filename="reporte_carwash_'.now()->format('Ymd').'.xlsx"',
     'Content-Length'=>strlen($content)]);
 }
}
