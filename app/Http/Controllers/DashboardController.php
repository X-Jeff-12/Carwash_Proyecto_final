<?php
namespace App\Http\Controllers;
use App\Services\ContabilidadService as C;
use App\Models\Venta;
use Illuminate\Http\Request;
use App\Services\PeriodoContable;

class DashboardController extends Controller {
 public function index(Request $request)
 {
  $periodo = PeriodoContable::deSolicitud($request);
  $est = C::estados($periodo);
  $saldoCaja = C::saldoFinalCaja($periodo);
  $resultadosMensuales = C::resultadosMensuales($periodo);
  $pendientes = Venta::pendientes()->delPeriodo($periodo)->count();
  return view('dashboard', compact('est', 'saldoCaja', 'resultadosMensuales', 'pendientes', 'periodo'));
 }
 public function manual(){ return view('manual'); }
}
