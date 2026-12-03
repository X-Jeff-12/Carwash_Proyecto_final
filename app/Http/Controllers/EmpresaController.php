<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmpresaRequest;
use App\Models\DecisionInversion;
use App\Services\ContabilidadService as C;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmpresaController extends Controller
{
    public function index()
    {
        $cfg = C::cfg();
        $inversion = DecisionInversion::supuestosPorDefecto($cfg);

        return view('empresa', compact('cfg', 'inversion'));
    }

    public function guardar(EmpresaRequest $request)
    {
        DB::transaction(function () use ($request) {
            foreach ($request->validated() as $campo => $valor) {
                DB::table('config')->updateOrInsert(['k' => $campo], ['v' => (string) $valor]);
            }
            C::log('Datos del negocio actualizados');
        });

        return back()->with('ok', 'Datos del negocio guardados.');
    }

    public function guardarInversion(Request $request)
    {
        $datos = $request->validateWithBag('inversion', [
            'tmar' => 'required|numeric|decimal:0,2|min:0|max:100',
            'metodo_dep_inversion' => ['required', Rule::in(array_keys(DecisionInversion::METODOS))],
        ]);

        DB::transaction(function () use ($datos) {
            foreach ($datos as $campo => $valor) {
                DB::table('config')->updateOrInsert(['k' => $campo], ['v' => (string) $valor]);
            }
            C::log('Valores para nuevas inversiones actualizados');
        });

        return back()->with('ok', 'Valores para nuevas inversiones guardados.');
    }
}
