<?php
namespace App\Http\Controllers;

use App\Http\Requests\AsientoRequest;
use App\Models\Asiento;
use App\Models\Movimiento;
use App\Models\Cuenta;
use App\Models\Fuente;
use App\Models\Venta;
use App\Models\Mantenimiento;
use App\Models\PagoPersonal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Services\ContabilidadService as C;

class ContabilidadController extends Controller
{
    public function diario()
    {
        $asientos = Asiento::orderByDesc('fecha')->orderByDesc('id')->paginate(20);
        $movs = Movimiento::join('cuentas as c', 'c.codigo', '=', 'movimientos.cuenta')
            ->select('movimientos.*', 'c.nombre')
            ->whereIn('movimientos.asiento_id', $asientos->pluck('id')->all())
            ->orderBy('movimientos.id')->get()->groupBy('asiento_id');
        $cuentas = Cuenta::orderBy('codigo')->get();
        $fuentes = Fuente::orderBy('id')->get();
        return view('contabilidad.diario', compact('asientos', 'movs', 'cuentas', 'fuentes'));
    }

    public function guardar(AsientoRequest $r)
    {
        $v = $r->validated();
        $lineas = [];
        foreach ($v['cuenta'] as $i => $cta) {
            $d = (float)($v['debe'][$i] ?? 0);
            $h = (float)($v['haber'][$i] ?? 0);
            if ($cta && ($d > 0 || $h > 0)) $lineas[] = ['cuenta' => $cta, 'debe' => $d, 'haber' => $h];
        }
        C::asiento($v['fecha'], $v['descripcion'], $v['tipo'], $v['nivel'], $v['fuente_id'] ?? null, $lineas);
        C::recalcularCostos();
        return redirect()->route('diario')->with('ok', 'Asiento de partida doble guardado.');
    }

    public function borrar(int $id)
    {
        $a = Asiento::findOrFail($id);
        if ($a->origen === 'auto_dep') return back()->withErrors(['asiento' => 'El ajuste automático se administra desde Activos.']);
        if (Venta::where('contabilizado', 1)->exists() && str_contains((string) $a->origen, 'ventas')) {
            return back()->withErrors(['asiento' => 'Asiento asociado con ventas: no se puede borrar sin revertir operaciones.']);
        }
        if (Mantenimiento::where('asiento_id', $id)->exists() || PagoPersonal::where('asiento_id', $id)->exists()) {
            return back()->withErrors(['asiento' => 'Asiento referenciado en operaciones.']);
        }
        C::borrarAsiento($id);
        C::recalcularCostos();
        return back()->with('ok', 'Asiento eliminado.');
    }

    public function mayor()
    {
        $movs = Movimiento::join('asientos as a', 'a.id', '=', 'movimientos.asiento_id')
            ->join('cuentas as c', 'c.codigo', '=', 'movimientos.cuenta')
            ->select('movimientos.*', 'a.fecha', 'a.descripcion', 'a.tipo', 'c.nombre as nombre_cuenta')
            ->orderBy('movimientos.cuenta')->orderBy('a.fecha')->orderBy('a.id')->get()->groupBy('cuenta');
        $cuentas = Cuenta::orderBy('codigo')->get()->keyBy('codigo');
        return view('contabilidad.mayor', compact('movs', 'cuentas'));
    }

    public function balanza() { $h = C::hoja(); return view('contabilidad.balanza', compact('h')); }
    public function hoja() { $h = C::hoja(); return view('contabilidad.hoja', compact('h')); }
    public function estados() { $e = C::estados(); $no = Asiento::where('nivel', '!=', 'confirmado')->count(); return view('contabilidad.estados', compact('e', 'no')); }

    public function caja()
    {
        $lista = Movimiento::join('asientos as a', 'a.id', '=', 'movimientos.asiento_id')
            ->where('movimientos.cuenta', '1101')
            ->orderBy('a.fecha')->orderBy('a.id')
            ->select('movimientos.*', 'a.fecha', 'a.descripcion', 'a.nivel')->get();
        $saldo = 0;
        $filas = [];
        foreach ($lista as $r) {
            $saldo += (float) $r->debe - (float) $r->haber;
            $filas[] = ['mov' => $r, 'saldo' => $saldo];
        }
        return view('contabilidad.caja', compact('filas', 'saldo'));
    }

    public function costos()
    {
        $c = C::costos();
        $filas = C::saldos();
        $costos = array_values(array_filter($filas, fn($r) => in_array($r['tipo'], ['costo', 'gasto'])));
        return view('costos', compact('c', 'costos'));
    }

    public function volumen(Request $r)
    {
        $v = $r->validate([
            'base_volumen'    => ['required', Rule::in(['promedio', 'conteo'])],
            'dias_trabajo'    => 'required|numeric|min:0|max:31',
            'veh_dia_promedio'=> 'required|numeric|min:0|max:1000'
        ]);
        DB::transaction(function () use ($v) {
            foreach ($v as $k => $valor) DB::table('config')->updateOrInsert(['k' => $k], ['v' => (string) $valor]);
            C::recalcularCostos();
            C::log('Cambio de volumen de costeo', json_encode($v));
        });
        return back()->with('ok', 'Parámetros del costeo actualizados.');
    }
}
