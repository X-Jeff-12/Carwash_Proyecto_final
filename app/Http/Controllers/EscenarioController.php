<?php

namespace App\Http\Controllers;

use App\Models\DecisionInversion;
use App\Services\Escenario;
use App\Services\PeriodoContable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class EscenarioController extends Controller
{
    public function calcular(Request $request, string $pagina)
    {
        abort_unless(in_array($pagina, Escenario::PAGINAS, true), 404);
        $esFinanciera = in_array($pagina, Escenario::FINANZAS, true);
        $decision = $esFinanciera ? DecisionInversion::seleccionada($request) : null;
        abort_if($esFinanciera && !$decision, 422, 'Crea una decisión antes de simular una evaluación.');
        $periodo = $esFinanciera ? null : PeriodoContable::deSolicitud($request);
        $accion = Route::getRoutes()->getByName($pagina)->getActionName();

        DB::beginTransaction();
        try {
            $base = $decision && $pagina !== 'reemplazo' ? InversionController::calculos($decision)['evals'] : [];
            Escenario::aplicar($pagina, $request, $decision, $periodo);
            $vista = app()->call($accion);
            $html = $vista->with('paginaEscenario', $pagina)->with('esSimulacion', true)->with('evaluacionesGuardadas', array_column($base, null, 'alt_id'))->render();

            return response($html)->header('Cache-Control', 'no-store');
        } finally {
            DB::rollBack();
        }
    }
}
