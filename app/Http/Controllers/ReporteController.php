<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\DecisionInversion;
use App\Models\Fuente;
use App\Services\ContabilidadService;
use App\Services\PeriodoContable;
use App\Services\ReporteFinanciero;
use App\Services\SimpleXlsx;
use Dompdf\Dompdf;
use Illuminate\Http\Request;

class ReporteController extends Controller
{
    private function datos(Request $request): array
    {
        $periodo = PeriodoContable::deSolicitud($request);
        $cfg = ContabilidadService::cfg();
        $e = ContabilidadService::estados($periodo);
        $decision = DecisionInversion::seleccionada($request);
        $inversion = InversionController::calculos($decision);
        $informe = ReporteFinanciero::preparar($periodo, $cfg, $e, $decision, $inversion);

        return compact('cfg', 'e', 'periodo', 'decision', 'informe');
    }

    public function index(Request $request)
    {
        return view('reportes', $this->datos($request) + [
            'decisiones' => DecisionInversion::vigentes()->orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    public function historial()
    {
        return view('historial', ['filas' => Bitacora::orderByDesc('id')->paginate(40)]);
    }

    public function exportarPdf(Request $request)
    {
        $html = view('reportes.pdf', $this->datos($request))->render();
        $dompdf = new Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'portrait');
        $dompdf->render();
        $dompdf->getCanvas()->page_text(470, 756, 'Página {PAGE_NUM} de {PAGE_COUNT}',
            $dompdf->getFontMetrics()->getFont('DejaVu Sans'), 8, [0.3, 0.35, 0.4]);

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="reporte_carwash_'.now()->format('Ymd').'.pdf"',
        ]);
    }

    public function exportarExcel(Request $request)
    {
        ['informe' => $informe] = $this->datos($request);
        $xlsx = new SimpleXlsx();
        $notas = [['Sección', 'Nota']];
        foreach ($informe['secciones'] as $seccion) {
            $filas = [$seccion['columnas']];
            foreach ($seccion['filas'] as $fila) {
                $filas[] = array_map(fn ($valor) => $valor ?? 'N/D', $fila);
            }
            if (count($filas) === 1) {
                $filas[] = ['Sin datos disponibles.'];
            }
            $xlsx->addSheet($seccion['titulo'], $filas,
                array_keys($seccion['formatos'], '%', true), array_keys($seccion['formatos'], '$', true));

            foreach ($seccion['notas'] as $nota) {
                $notas[] = [$seccion['titulo'], $nota];
            }
        }
        $enlaces = [];
        foreach ($informe['fuentes'] as $fuente) {
            foreach (Fuente::enlacesComerciales($fuente->url) as $etiqueta => $url) {
                $enlaces[] = ['#'.$fuente->id, $etiqueta, $url];
            }
            if ($fuente->tieneArchivo()) {
                $enlaces[] = ['#'.$fuente->id, 'Abrir documento', route('fuentes.archivo', $fuente)];
            }
        }
        if ($enlaces) {
            $xlsx->addSheet('Enlaces de evidencias', [['Fuente', 'Tipo de acceso', 'Enlace'], ...$enlaces]);
        }
        $xlsx->addSheet('Notas del informe', $notas);

        $contenido = $xlsx->generate();

        return response($contenido, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="reporte_carwash_'.now()->format('Ymd').'.xlsx"',
            'Content-Length' => strlen($contenido),
        ]);
    }
}
