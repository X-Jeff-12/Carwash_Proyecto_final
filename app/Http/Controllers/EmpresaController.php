<?php
namespace App\Http\Controllers;

use App\Http\Requests\EmpresaRequest;
use App\Models\Fuente;
use App\Models\Traza;
use Illuminate\Support\Facades\DB;
use App\Services\ContabilidadService as C;

class EmpresaController extends Controller
{
    public function index()
    {
        $cfg = C::cfg();
        $fuentes = Fuente::orderBy('id')->get();
        $trazas = [];
        foreach (Traza::where('entidad', 'cfg')->where('ref_id', 0)->get() as $t) {
            $trazas[$t->campo][] = $t->fuente_id;
        }
        return view('empresa', compact('cfg', 'fuentes', 'trazas'));
    }

    public function guardar(EmpresaRequest $r)
    {
        $permitidos = [
            'empresa', 'propietario', 'giro', 'decision', 'alternativas_txt',
            'integrantes_contables', 'integrantes_sistemas', 'resp_contable',
            'resp_economico', 'resp_app', 'contacto', 'periodo', 'periodo_inicio',
            'periodo_fin', 'tmar', 'isr', 'metodo_dep', 'carta_firmada',
            'ingreso_bruto_estimado', 'ingreso_mes_normal', 'ingreso_incluye_aromas'
        ];

        DB::transaction(function () use ($r, $permitidos) {
            foreach ($permitidos as $k) {
                if ($r->exists($k)) {
                    DB::table('config')->updateOrInsert(['k' => $k], ['v' => (string) $r->input($k)]);
                }
            }
            foreach (['tmar', 'isr'] as $campo) {
                Traza::where('entidad', 'cfg')->where('ref_id', 0)->where('campo', $campo)->delete();
                foreach (array_unique($r->input('f_' . $campo, [])) as $fid) {
                    if (Fuente::where('id', $fid)->exists()) {
                        Traza::create(['entidad' => 'cfg', 'ref_id' => 0, 'campo' => $campo, 'fuente_id' => $fid]);
                    }
                }
            }
            C::regenerarAjusteDepreciacion();
            C::recalcularCostos();
            C::log('Empresa y parámetros actualizados', 'El usuario modificó parámetros de la evaluación');
        });

        return back()->with('ok', 'Datos guardados. Comprueba nuevamente los cálculos y las fuentes.');
    }
}
