<?php

namespace App\Http\Controllers;

use App\Models\Venta;
use App\Services\ContabilidadService as C;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OperacionController extends Controller
{
    public function revisarVentas(Request $request)
    {
        $ventas = Venta::with('servicio')->where('contabilizado', 0)->orderBy('id')->get();
        $lineas = [];
        $revision = null;
        $aviso = null;

        if ($ventas->isNotEmpty()) {
            try {
                $lineas = $this->movimientos($ventas);
                $revision = $this->firmaRevision($ventas, $request);
            } catch (ValidationException $exception) {
                $aviso = $exception->getMessage();
            }
        }

        $cuentas = DB::table('cuentas')->whereIn('codigo', array_column($lineas, 'cuenta'))->pluck('nombre', 'codigo');
        if ($cuentas->count() !== count($lineas)) {
            $revision = null;
            $aviso = 'El catálogo contable debe incluir las cuentas del asiento antes de confirmar el lote.';
        }

        return view('operacion.revisar-ventas', compact('ventas', 'lineas', 'revision', 'aviso', 'cuentas'));
    }

    public function contabilizarVentas(Request $request)
    {
        $datos = $request->validate([
            'fecha' => 'required|date',
            'confirmar' => 'accepted',
            'revision' => 'required|string|size:64',
        ], ['revision.required' => 'Abre Revisar lote antes de confirmar el asiento.']);

        $id = DB::transaction(function () use ($request, $datos) {
            $ventas = Venta::with('servicio')->where('contabilizado', 0)->orderBy('id')->lockForUpdate()->get();
            if ($ventas->isEmpty() || !hash_equals($this->firmaRevision($ventas, $request), $datos['revision'])) {
                throw ValidationException::withMessages([
                    'ventas' => 'El lote cambió desde la revisión. Comprueba el listado actualizado antes de confirmar.',
                ])->redirectTo(route('ventas.revisar'));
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
            Venta::whereIn('id', $ventas->modelKeys())->update(['contabilizado' => 1]);
            C::log('Ventas contabilizadas', "Lote asiento #{$id}");
            C::recalcularCostos();

            return $id;
        }, 3);

        return redirect()->route('catalogo', ['modulo' => 'ventas'])
            ->with('ok', "Ventas contabilizadas en el asiento #{$id}. Puedes consultarlo en el libro diario.");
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

        $lineas = [['cuenta' => '1101', 'debe' => round(array_sum($ingresos), 2), 'haber' => 0]];
        foreach (array_filter($ingresos) as $cuenta => $monto) {
            $lineas[] = ['cuenta' => (string) $cuenta, 'debe' => 0, 'haber' => round($monto, 2)];
        }

        return $lineas;
    }

    private function firmaRevision(Collection $ventas, Request $request): string
    {
        $registros = $ventas->map(fn (Venta $venta) => [
            $venta->id, $venta->fecha, $venta->servicio_id, $venta->cantidad, $venta->precio_unit,
            $venta->nivel, $venta->servicio?->nombre, $venta->servicio?->es_adicional,
        ]);

        return hash_hmac(
            'sha256',
            json_encode([$request->user()->id, $registros], JSON_THROW_ON_ERROR),
            config('app.key')
        );
    }
}
