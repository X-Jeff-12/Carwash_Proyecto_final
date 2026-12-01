<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Services\ContabilidadService as C;
use App\Services\PeriodoContable;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperacionController extends Controller
{
    public function revisarVentas(Request $request)
    {
        $periodo = PeriodoContable::deSolicitud($request);
        [$ventas, $bloqueadas] = $this->ventasParaLote($periodo);
        $fechaMin = $ventas->last()?->fecha;
        $fechaMax = $fechaMin ? min($periodo->hasta, Carbon::parse($fechaMin)->endOfMonth()->toDateString()) : null;
        $lineas = [];
        $revision = null;
        $aviso = null;

        if ($ventas->isNotEmpty()) {
            try {
                if (substr($ventas->first()->fecha, 0, 7) !== substr($fechaMin, 0, 7)) {
                    throw ValidationException::withMessages(['ventas' => 'El lote abarca varios meses. Selecciona un solo mes para contabilizarlo.']);
                }
                $lineas = $this->movimientos($ventas);
                $revision = $this->firmaRevision($ventas, $request, $periodo);
            } catch (ValidationException $exception) {
                $aviso = $exception->getMessage();
            }
        }

        $cuentas = DB::table('cuentas')->whereIn('codigo', array_column($lineas, 'cuenta'))->pluck('nombre', 'codigo');
        if ($cuentas->count() !== count($lineas)) {
            $revision = null;
            $aviso = 'El catálogo contable debe incluir las cuentas del asiento antes de confirmar el lote.';
        }

        return view('operacion.revisar-ventas', compact('ventas', 'lineas', 'revision', 'aviso', 'cuentas', 'periodo', 'fechaMin', 'fechaMax', 'bloqueadas'));
    }

    public function contabilizarVentas(Request $request)
    {
        $datos = $request->validate(PeriodoContable::reglas() + [
            'fecha' => 'required|date_format:Y-m-d|after_or_equal:desde|before_or_equal:hasta',
            'confirmar' => 'accepted',
            'revision' => 'required|string|size:64',
        ], ['revision.required' => 'Abre Revisar lote antes de confirmar el asiento.']);

        $periodo = new PeriodoContable($datos['desde'], $datos['hasta']);
        $regreso = route('ventas.revisar', $periodo->parametros());

        $id = DB::transaction(function () use ($request, $datos, $periodo, $regreso) {
            [$ventas] = $this->ventasParaLote($periodo, true);
            if ($ventas->isEmpty() || !hash_equals($this->firmaRevision($ventas, $request, $periodo), $datos['revision'])) {
                throw ValidationException::withMessages([
                    'ventas' => 'El lote cambió desde la revisión. Comprueba el listado actualizado antes de confirmar.',
                ])->redirectTo($regreso);
            }

            $mes = substr($datos['fecha'], 0, 7);
            if ($datos['fecha'] < $ventas->last()->fecha || substr($ventas->first()->fecha, 0, 7) !== $mes
                || substr($ventas->last()->fecha, 0, 7) !== $mes) {
                throw ValidationException::withMessages([
                    'fecha' => 'El asiento debe fecharse dentro del mes del lote, a partir de la última venta incluida.',
                ])->redirectTo($regreso);
            }

            $nivel = $ventas->every(fn (Venta $venta) => $venta->nivel === 'confirmado') ? 'confirmado' : 'estimado';
            $id = C::asiento(
                $datos['fecha'],
                'Ventas individuales contabilizadas (lote de '.$ventas->count().')',
                'normal',
                $nivel,
                null,
                $this->movimientos($ventas),
                'ventas'
            );
            Venta::whereIn('id', $ventas->modelKeys())->update(['contabilizado' => 1, 'asiento_id' => $id]);
            C::log('Ventas contabilizadas', "Lote asiento #{$id}");
            C::recalcularCostos();

            return $id;
        }, 3);

        return redirect()->route('catalogo', ['modulo' => 'ventas'] + $periodo->parametros())
            ->with('ok', "Ventas contabilizadas en el asiento #{$id}. Puedes consultarlo en el libro diario.");
    }

    private function ventasParaLote(PeriodoContable $periodo, bool $bloquear = false): array
    {
        $consulta = Venta::pendientes()->delPeriodo($periodo)->with('servicio')->orderBy('fecha')->orderBy('id');
        if ($bloquear) {
            $consulta->lockForUpdate();
        }
        $meses = C::mesesReconstruidos($periodo);

        return $consulta->get()->partition(fn (Venta $venta) => !in_array(substr($venta->fecha, 0, 7), $meses, true))
            ->map(fn (Collection $grupo) => $grupo->values())->all();
    }

    private function movimientos(Collection $ventas): array
    {
        $ingresos = ['4101' => 0, '4102' => 0];
        foreach ($ventas as $venta) {
            if (!$venta->servicio) {
                throw ValidationException::withMessages(['ventas' => "La venta #{$venta->id} no tiene un servicio vigente."]);
            }
            $monto = $venta->subtotal();
            if ($monto <= 0) {
                throw ValidationException::withMessages(['ventas' => "El importe de la venta #{$venta->id} debe ser mayor que cero."]);
            }
            $cuenta = $venta->servicio->es_adicional ? '4102' : '4101';
            $ingresos[$cuenta] += $monto;
        }

        $total = round(array_sum($ingresos), 2);
        if ($total > 999999999999.99) {
            throw ValidationException::withMessages(['ventas' => 'El total supera el importe máximo de un asiento. Selecciona un rango más corto.']);
        }
        $lineas = [['cuenta' => '1101', 'debe' => $total, 'haber' => 0]];
        foreach (array_filter($ingresos) as $cuenta => $monto) {
            $lineas[] = ['cuenta' => (string) $cuenta, 'debe' => 0, 'haber' => round($monto, 2)];
        }

        return $lineas;
    }

    private function firmaRevision(Collection $ventas, Request $request, PeriodoContable $periodo): string
    {
        $registros = $ventas->map(fn (Venta $venta) => [
            $venta->id, $venta->fecha, $venta->servicio_id, $venta->cantidad, $venta->precio_unit,
            $venta->nivel, $venta->servicio?->nombre, $venta->servicio?->es_adicional,
        ]);

        return hash_hmac(
            'sha256',
            json_encode([$request->user()->id, $periodo->parametros(), $registros], JSON_THROW_ON_ERROR),
            config('app.key')
        );
    }
}
