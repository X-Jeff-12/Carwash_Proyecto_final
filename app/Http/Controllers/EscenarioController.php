<?php
namespace App\Http\Controllers;

use App\Services\Escenario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class EscenarioController extends Controller
{
    public function calcular(Request $request,string $pagina)
    {
        abort_unless(in_array($pagina,Escenario::PAGINAS,true),404);
        $accion=Route::getRoutes()->getByName($pagina)->getActionName();
        // Materializar la respuesta antes de revertir incluso las consultas diferidas de Blade.
        DB::beginTransaction();
        try {
            Escenario::aplicar($pagina,$request);
            $vista=app()->call($accion);
            $html=$vista->with('paginaEscenario',$pagina)->with('esSimulacion',true)->render();
            return response($html)->header('Cache-Control','no-store');
        } finally {
            DB::rollBack();
        }
    }
}
