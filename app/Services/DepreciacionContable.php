<?php

namespace App\Services;

use App\Models\Activo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class DepreciacionContable
{
    public static function calcular(PeriodoContable $periodo, string $metodo): array
    {
        $activos = Activo::orderBy('id')->get();
        $previos = self::ajustesPrevios($periodo);
        $importes = [];
        $omitidos = [];
        foreach ($activos as $activo) {
            $base = (float) $activo->costo - (float) $activo->valor_salvamento;
            $previa = (float) $activo->dep_acum_previa;
            if ($base <= 0) {
                continue;
            }
            if (!$activo->fecha_adq || $activo->vida_util < 1 || ($previa > 0 && !$activo->dep_previa_hasta)) {
                $omitidos[] = $activo->nombre;
                continue;
            }

            // Se reconoce un mes completo desde el primer mes íntegro de uso.
            $adquisicion = Carbon::parse($activo->fecha_adq);
            $inicio = $adquisicion->day === 1 ? $adquisicion : $adquisicion->startOfMonth()->addMonth();
            $anual = FinanzasService::depreciacion($metodo, (float) $activo->costo, (float) $activo->valor_salvamento, (int) $activo->vida_util);
            $mensuales = [];
            foreach ($anual as $importeAnual) {
                array_push($mensuales, ...array_fill(0, 12, $importeAnual / 12));
            }

            $pendiente = max(0, $base - $previa);
            if ($previa > 0) {
                $corte = Carbon::parse($activo->dep_previa_hasta)->startOfMonth();
                $mesesPrevios = max(0, ($corte->year - $inicio->year) * 12 + $corte->month - $inicio->month + 1);
                $mensuales = array_slice($mensuales, $mesesPrevios);
                $inicio->addMonths($mesesPrevios);
            }
            if ($mensuales === [] || $pendiente <= 0) {
                continue;
            }
            $baseTeorica = array_sum($mensuales);
            if ($baseTeorica <= 0) {
                $mensuales = array_fill(0, count($mensuales), 1);
                $baseTeorica = count($mensuales);
            }
            // Distribuye el saldo por depreciar según las proporciones del método elegido.
            $factor = $pendiente / $baseTeorica;
            $acumulada = 0.0;
            foreach ($mensuales as $importeMensual) {
                $fecha = $inicio->copy()->endOfMonth()->toDateString();
                if ($fecha > $periodo->hasta) {
                    break;
                }
                $inicio->addMonth();
                $antes = round($acumulada, 2);
                $acumulada = min($pendiente, $acumulada + $importeMensual * $factor);
                if ($fecha >= $periodo->desde && !isset($previos[substr($fecha, 0, 7)])) {
                    $importes[$fecha] = ($importes[$fecha] ?? 0) + round($acumulada, 2) - $antes;
                }
            }
        }
        $importes = array_filter(array_map(fn ($monto) => round($monto, 2), $importes), fn ($monto) => $monto > 0);
        ksort($importes);

        return compact('importes', 'omitidos', 'previos');
    }

    private static function ajustesPrevios(PeriodoContable $periodo): array
    {
        return DB::table('asientos')->where('origen', 'auto_dep_legacy')
            ->whereBetween('fecha', [
                Carbon::parse($periodo->desde)->startOfMonth()->toDateString(),
                Carbon::parse($periodo->hasta)->endOfMonth()->toDateString(),
            ])
            ->pluck('fecha')->mapWithKeys(fn ($fecha) => [substr($fecha, 0, 7) => $fecha])->all();
    }
}
