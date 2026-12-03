<?php
namespace App\Http\Controllers;

use App\Http\Requests\AsientoRequest;
use App\Models\Asiento;
use App\Models\Movimiento;
use App\Models\Cuenta;
use App\Models\DecisionInversion;
use App\Models\Fuente;
use App\Models\Venta;
use App\Models\Mantenimiento;
use App\Models\PagoPersonal;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\ContabilidadService as C;
use App\Services\PeriodoContable;

class ContabilidadController extends Controller
{
    public function diario(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        $busqueda = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $consulta = Asiento::query();
        if ($busqueda !== '') {
            $patron = '%'.$busqueda.'%';
            $consulta->where(fn ($asientos) => $asientos->whereLike('descripcion', $patron)
                ->orWhereHas('movimientos', fn ($movimientos) => $movimientos
                    ->join('cuentas', 'cuentas.codigo', '=', 'movimientos.cuenta')
                    ->where(fn ($cuentas) => $cuentas->whereLike('cuentas.nombre', $patron)->orWhereLike('cuentas.codigo', $patron))));
        }
        if ($request->filled('asiento')) {
            $asiento = Asiento::findOrFail($request->integer('asiento'));
            $periodo = new PeriodoContable($asiento->fecha, $asiento->fecha);
            $consulta->whereKey($asiento->id);
        }
        $asientos = $consulta->whereBetween('fecha', [$periodo->desde, $periodo->hasta])
            ->orderByDesc('fecha')->orderByDesc('id')->paginate(20)->appends($periodo->parametros() + $request->only(['q', 'asiento']));
        $movs = Movimiento::join('cuentas as c', 'c.codigo', '=', 'movimientos.cuenta')
            ->select('movimientos.*', 'c.nombre')
            ->whereIn('movimientos.asiento_id', $asientos->pluck('id')->all())
            ->orderBy('movimientos.id')->get()->groupBy('asiento_id');
        $cuentas = Cuenta::operativas()->orderBy('codigo')->get();
        $fuentes = Fuente::orderBy('id')->get();
        return view('contabilidad.diario', compact('asientos', 'movs', 'cuentas', 'fuentes', 'periodo', 'busqueda'));
    }

    public function guardarCuenta(Request $request)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:40', 'regex:/^[0-9][0-9.\-]*$/D', Rule::notIn(Cuenta::CUENTAS_ISR_HISTORICAS), 'unique:cuentas,codigo'],
            'nombre' => 'required|string|max:255',
            'tipo' => ['required', Rule::in(array_keys(Cuenta::TIPOS))],
            'naturaleza' => 'required|in:deudora,acreedora',
            'comportamiento' => 'nullable|in:fijo,variable',
        ], [
            'codigo.regex' => 'El código debe empezar con un número. Puedes usar números, puntos y guiones.',
            'codigo.not_in' => 'Este código está reservado para el historial.',
            'codigo.unique' => 'Ya existe una cuenta con este código.',
        ]);

        try {
            $cuenta = DB::transaction(function () use ($datos) {
                $cuenta = Cuenta::create($datos);
                C::log('Cuenta contable creada', $cuenta->codigo.' · '.$cuenta->nombre);

                return $cuenta;
            });
        } catch (UniqueConstraintViolationException $e) {
            if (!Cuenta::whereKey($datos['codigo'])->exists()) {
                throw $e;
            }
            throw ValidationException::withMessages(['codigo' => 'Ya existe una cuenta con este código.']);
        }

        return $request->expectsJson()
            ? response()->json($cuenta->only(['codigo', 'nombre']), 201)
            : back()->with('ok', 'Cuenta contable creada.');
    }

    public function guardar(AsientoRequest $r)
    {
        $v = $r->validated();
        $lineas = [];
        foreach ($v['cuenta'] as $i => $cta) {
            $d = (float)($v['debe'][$i] ?? 0);
            $h = (float)($v['haber'][$i] ?? 0);
            if (!$cta && ($d > 0 || $h > 0)) {
                throw ValidationException::withMessages(['lineas' => 'Selecciona una cuenta en la fila '.($i + 1).'.']);
            }
            if ($cta && ($d > 0 || $h > 0)) $lineas[] = ['cuenta' => $cta, 'debe' => $d, 'haber' => $h];
        }
        $periodo = PeriodoContable::deSolicitud($r);
        DB::transaction(function () use ($v, $lineas) {
            C::asiento($v['fecha'], $v['descripcion'], $v['tipo'], $v['nivel'], $v['fuente_id'] ?? null, $lineas);
            C::recalcularCostos();
        });

        return redirect()->route('diario', $periodo->parametros())->with('ok', 'Asiento de partida doble guardado.');
    }

    public function borrar(int $id)
    {
        $a = Asiento::findOrFail($id);
        if (in_array($a->origen, ['auto_dep', 'auto_dep_legacy'], true)) {
            return back()->withErrors(['asiento' => 'El ajuste automático se administra desde Activos.']);
        }
        if (in_array($a->origen, ['ventas', 'ventas_reconstruidas'], true) || Venta::where('asiento_id', $id)->exists()) {
            return back()->withErrors(['asiento' => 'Asiento asociado con ventas: no se puede borrar sin revertir operaciones.']);
        }
        if (Mantenimiento::where('asiento_id', $id)->exists() || PagoPersonal::where('asiento_id', $id)->exists()) {
            return back()->withErrors(['asiento' => 'Asiento referenciado en operaciones.']);
        }
        C::borrarAsiento($id);
        C::recalcularCostos();
        return back()->with('ok', 'Asiento eliminado.');
    }

    public function mayor(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        $busqueda = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $movs = Movimiento::join('asientos as a', 'a.id', '=', 'movimientos.asiento_id')
            ->join('cuentas as c', 'c.codigo', '=', 'movimientos.cuenta')
            ->whereBetween('a.fecha', [$periodo->desde, $periodo->hasta])
            ->when($busqueda !== '', fn ($consulta) => $consulta->where(fn ($cuentas) => $cuentas
                ->whereLike('c.nombre', '%'.$busqueda.'%')->orWhereLike('c.codigo', '%'.$busqueda.'%')))
            ->select('movimientos.*', 'a.fecha', 'a.descripcion', 'a.tipo', 'c.nombre as nombre_cuenta')
            ->orderBy('movimientos.cuenta')->orderBy('a.fecha')->orderBy('a.id')->get()->groupBy('cuenta');
        $cuentas = Cuenta::orderBy('codigo')->get()->keyBy('codigo');
        return view('contabilidad.mayor', compact('movs', 'cuentas', 'periodo', 'busqueda'));
    }

    public function balanza(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        return view('contabilidad.balanza', ['h' => C::hoja($periodo), 'periodo' => $periodo]);
    }

    public function hoja(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        return view('contabilidad.hoja', ['h' => C::hoja($periodo), 'periodo' => $periodo]);
    }

    public function estados(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        $e = C::estados($periodo);
        return view('contabilidad.estados', compact('e', 'periodo'));
    }

    public function caja(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        $lista = Movimiento::join('asientos as a', 'a.id', '=', 'movimientos.asiento_id')
            ->where('movimientos.cuenta', '1101')
            ->whereBetween('a.fecha', [$periodo->desde, $periodo->hasta])
            ->orderBy('a.fecha')->orderBy('a.id')->orderBy('movimientos.id')
            ->select('movimientos.*', 'a.fecha', 'a.descripcion', 'a.nivel')->get();
        $saldo = $saldoInicial = C::saldoInicialCaja($periodo);
        $filas = [];
        foreach ($lista as $r) {
            $saldo += (float) $r->debe - (float) $r->haber;
            $filas[] = ['mov' => $r, 'saldo' => $saldo];
        }
        return view('contabilidad.caja', compact('filas', 'saldo', 'saldoInicial', 'periodo'));
    }

    public function costos(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        $c = C::costos($periodo);
        $filas = C::saldos(['normal', 'ajuste'], $periodo);
        $costos = array_values(array_filter($filas, fn($r) => in_array($r['tipo'], ['costo', 'gasto'])));
        return view('costos', compact('c', 'costos', 'periodo'));
    }

    public function aplicarDepreciacion(Request $request)
    {
        $datos = $request->validateWithBag('depreciacion', [
            'periodo_inicio' => 'required|date_format:Y-m-d',
            'periodo_fin' => 'required|date_format:Y-m-d|after_or_equal:periodo_inicio',
            'metodo_dep' => ['required', Rule::in(array_keys(DecisionInversion::METODOS))],
        ]);

        DB::transaction(function () use ($datos) {
            DB::table('config')->where('k', 'periodo_inicio')->lockForUpdate()->first();
            $cfg = C::cfg();
            DB::table('config')->insertOrIgnore([
                'k' => 'metodo_dep_inversion', 'v' => $cfg['metodo_dep'] ?? 'lr',
            ]);
            foreach ($datos as $campo => $valor) {
                DB::table('config')->updateOrInsert(['k' => $campo], ['v' => $valor]);
            }
            C::regenerarAjusteDepreciacion();
            C::recalcularCostos();
            C::log('Ajuste de depreciación aplicado', $datos['periodo_inicio'].' a '.$datos['periodo_fin']);
        }, 3);

        $periodo = new PeriodoContable($datos['periodo_inicio'], $datos['periodo_fin']);

        return redirect()->route('activos.depreciacion', $periodo->parametros())
            ->with('ok', 'Ajuste de depreciación aplicado al período indicado.');
    }

    public function volumen(Request $r)
    {
        $v = $r->validate([
            'base_volumen'    => ['required', Rule::in(['promedio', 'conteo'])],
            'dias_trabajo'    => 'required|integer|min:0|max:31',
            'veh_dia_promedio'=> 'required|numeric|decimal:0,2|min:0|max:1000'
        ]);
        DB::transaction(function () use ($v) {
            foreach ($v as $k => $valor) DB::table('config')->updateOrInsert(['k' => $k], ['v' => (string) $valor]);
            C::recalcularCostos();
            C::log('Cambio de volumen de costeo', json_encode($v));
        });
        return back()->with('ok', 'Parámetros del costeo actualizados.');
    }
}
