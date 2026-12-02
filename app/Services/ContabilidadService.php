<?php

namespace App\Services;

use App\Models\Cuenta;
use App\Models\Venta;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ContabilidadService
{
  public static function cfg(): array
  {
    return DB::table('config')->pluck('v', 'k')->all();
  }
  public static function log(string $accion, string $detalle = ''): void
  {
    DB::table('bitacora')->insert(['cuando' => now()->toDateTimeString(), 'accion' => $accion, 'detalle' => $detalle]);
  }
  /** Asientos no negativos, con al menos 2 líneas, sin debe y haber simultáneos por línea. */
  public static function asiento(string $fecha, string $descripcion, string $tipo, string $nivel, ?int $fuenteId, array $lineas, ?string $origen = null): int
  {
    if (count($lineas) < 2) throw ValidationException::withMessages(['lineas' => 'El asiento necesita al menos dos movimientos.']);
    $td = 0;
    $th = 0;
    foreach ($lineas as $l) {
      if (in_array((string) $l['cuenta'], Cuenta::CUENTAS_ISR_HISTORICAS, true)) {
        throw ValidationException::withMessages(['lineas' => 'La cuenta '.$l['cuenta'].' está reservada para el historial.']);
      }
      if (!DB::table('cuentas')->where('codigo', $l['cuenta'])->exists()) throw ValidationException::withMessages(['lineas' => 'Cuenta no encontrada: ' . $l['cuenta']]);
      $d = (float)$l['debe'];
      $h = (float)$l['haber'];
      if ($d < 0 || $h < 0 || ($d > 0 && $h > 0) || ($d == 0 && $h == 0)) throw ValidationException::withMessages(['lineas' => 'Cada movimiento requiere un importe positivo en debe o haber, no ambos.']);
      $td += round($d, 2);
      $th += round($h, 2);
    }
    if (round($td, 2) != round($th, 2)) throw ValidationException::withMessages(['lineas' => 'Partida doble no cuadra: debe $' . number_format($td, 2) . ' / haber $' . number_format($th, 2)]);
    return DB::transaction(function () use ($fecha, $descripcion, $tipo, $nivel, $fuenteId, $lineas, $origen) {
      $id = DB::table('asientos')->insertGetId(['fecha' => $fecha, 'descripcion' => $descripcion, 'tipo' => $tipo, 'nivel' => $nivel, 'fuente_id' => $fuenteId, 'origen' => $origen, 'demo' => 0]);
      foreach ($lineas as $l) {
        DB::table('movimientos')->insert(['asiento_id' => $id, 'cuenta' => $l['cuenta'], 'debe' => round((float)$l['debe'], 2), 'haber' => round((float)$l['haber'], 2)]);
      }
      self::log('Asiento creado', "#{$id} {$descripcion}");
      return $id;
    });
  }
  public static function borrarAsiento(int $id): void
  {
    DB::transaction(function () use ($id) {
      DB::table('movimientos')->where('asiento_id', $id)->delete();
      DB::table('asientos')->where('id', $id)->delete();
      self::log('Asiento eliminado', "#{$id}");
    });
  }
  private static function movimientos(): Builder
  {
    return DB::table('movimientos as m')->join('asientos as a', 'a.id', '=', 'm.asiento_id');
  }

  private static function totalesPorCuenta(Builder $consulta): array
  {
    return $consulta->select('m.cuenta')->selectRaw('SUM(m.debe) AS debe, SUM(m.haber) AS haber')
      ->groupBy('m.cuenta')->get()->keyBy('cuenta')->all();
  }

  public static function saldos(array $tipos = ['normal', 'ajuste'], ?PeriodoContable $periodo = null): array
  {
    $periodo ??= PeriodoContable::configurado();
    $sumas = self::totalesPorCuenta(self::movimientos()->whereIn('a.tipo', $tipos)
      ->whereBetween('a.fecha', [$periodo->desde, $periodo->hasta]));

    return DB::table('cuentas')->orderBy('codigo')->get()->map(fn ($cuenta) => (array) $cuenta + [
      'debe' => (float) ($sumas[$cuenta->codigo]->debe ?? 0),
      'haber' => (float) ($sumas[$cuenta->codigo]->haber ?? 0),
    ])->all();
  }

  public static function saldoInicialCaja(PeriodoContable $periodo): float
  {
    return self::saldoCaja($periodo->desde, '<');
  }

  public static function saldoFinalCaja(PeriodoContable $periodo): float
  {
    return self::saldoCaja($periodo->hasta, '<=');
  }

  private static function saldoCaja(string $fecha, string $operador): float
  {
    return (float) self::movimientos()->where('m.cuenta', '1101')->where('a.fecha', $operador, $fecha)
      ->selectRaw('COALESCE(SUM(COALESCE(m.debe, 0) - COALESCE(m.haber, 0)), 0) AS saldo')->value('saldo');
  }

  public static function resultadosMensuales(PeriodoContable $periodo): array
  {
    $meses = self::movimientos()
      ->join('cuentas as c', 'c.codigo', '=', 'm.cuenta')
      ->whereIn('a.tipo', ['normal', 'ajuste'])
      ->whereIn('c.tipo', ['ingreso', 'costo', 'gasto'])
      ->whereBetween('a.fecha', [$periodo->desde, $periodo->hasta])
      ->selectRaw('SUBSTR(a.fecha, 1, 7) AS mes')
      ->selectRaw("SUM(CASE WHEN c.tipo = 'ingreso' THEN COALESCE(m.haber, 0) - COALESCE(m.debe, 0) ELSE 0 END) AS ingresos")
      ->selectRaw("SUM(CASE WHEN c.tipo IN ('costo', 'gasto') THEN COALESCE(m.debe, 0) - COALESCE(m.haber, 0) ELSE 0 END) AS costos_gastos")
      ->groupBy('mes')->orderBy('mes')->get()->keyBy('mes')->map(fn ($fila) => (array) $fila)->all();

    $mes = Carbon::parse($periodo->desde)->startOfMonth();
    $ultimo = Carbon::parse($periodo->hasta)->startOfMonth();
    if (!$meses || $mes->diffInMonths($ultimo) > 36) {
      return array_values($meses);
    }

    $serie = [];
    while ($mes <= $ultimo) {
      $clave = $mes->format('Y-m');
      $serie[] = $meses[$clave] ?? ['mes' => $clave, 'ingresos' => 0, 'costos_gastos' => 0];
      $mes->addMonth();
    }

    return $serie;
  }

  public static function hoja(?PeriodoContable $periodo = null): array
  {
    $periodo ??= PeriodoContable::configurado();
    $sin = array_column(self::saldos(['normal'], $periodo), null, 'codigo');
    $aju = array_column(self::saldos(['ajuste'], $periodo), null, 'codigo');
    $anteriores = self::totalesPorCuenta(self::movimientos()->where('a.fecha', '<', $periodo->desde));
    $resultadoAnterior = 0.0;
    foreach ($sin as $codigo => &$cuenta) {
      $previo = $anteriores[$codigo] ?? null;
      $saldo = (float) ($previo->debe ?? 0) - (float) ($previo->haber ?? 0);
      if (in_array($cuenta['tipo'], ['ingreso', 'costo', 'gasto'], true)) {
        $resultadoAnterior -= $saldo;
      } else {
        $cuenta['debe'] += max($saldo, 0);
        $cuenta['haber'] += max(-$saldo, 0);
      }
    }
    unset($cuenta);
    if (abs($resultadoAnterior) > 1e-9) {
      $sin['—'] = [
        'nombre' => 'Resultado anterior pendiente de cierre', 'tipo' => 'patrimonio',
        'debe' => max(-$resultadoAnterior, 0), 'haber' => max($resultadoAnterior, 0),
      ];
    }
    $keys = ['bc_d', 'bc_h', 'aj_d', 'aj_h', 'ba_d', 'ba_h', 'er_d', 'er_h', 'bg_d', 'bg_h'];
    $tot = array_fill_keys($keys, 0.0);
    $filas = [];
    foreach ($sin as $cod => $r) {
      $a = $aju[$cod] ?? ['debe' => 0, 'haber' => 0];
      $n1 = $r['debe'] - $r['haber'];
      $n2 = $n1 + $a['debe'] - $a['haber'];
      $f = [
        'codigo' => $cod,
        'nombre' => $r['nombre'],
        'tipo' => $r['tipo'],
        'bc_d' => max($n1, 0),
        'bc_h' => max(-$n1, 0),
        'aj_d' => $a['debe'],
        'aj_h' => $a['haber'],
        'ba_d' => max($n2, 0),
        'ba_h' => max(-$n2, 0),
        'er_d' => 0,
        'er_h' => 0,
        'bg_d' => 0,
        'bg_h' => 0
      ];
      $dest = in_array($r['tipo'], ['ingreso', 'costo', 'gasto'], true) ? 'er' : 'bg';
      $f[$dest . '_d'] = $f['ba_d'];
      $f[$dest . '_h'] = $f['ba_h'];
      if (abs($n1) + abs($a['debe']) + abs($a['haber']) + abs($n2) > 1e-9) {
        $filas[] = $f;
        foreach ($keys as $k) $tot[$k] += $f[$k];
      }
    }
    $u = $tot['er_h'] - $tot['er_d'];
    return ['filas' => $filas, 'tot' => $tot, 'utilidad' => $u, 'cierre' => ['er_d' => max($u, 0), 'er_h' => max(-$u, 0), 'bg_d' => max(-$u, 0), 'bg_h' => max($u, 0)]];
  }
  public static function estados(?PeriodoContable $periodo = null): array
  {
    $h = self::hoja($periodo);
    $groups = ['ingresos' => [], 'costos' => [], 'gastos' => [], 'activos' => [], 'pasivos' => [], 'patrimonio' => []];
    foreach ($h['filas'] as $f) {
      $s = $f['ba_d'] - $f['ba_h'];
      $t = $f['tipo'];
      $campo = match ($t) {
        'ingreso' => 'ingresos',
        'costo' => 'costos',
        'gasto' => 'gastos',
        'activo' => 'activos',
        'pasivo' => 'pasivos',
        'patrimonio' => 'patrimonio',
        default => null
      };
      if (!$campo) continue;
      $v = in_array($t, ['ingreso', 'pasivo', 'patrimonio']) ? -$s : $s;
      $groups[$campo][] = ['codigo' => $f['codigo'], 'nombre' => $f['nombre'], 'valor' => $v];
    }
    $t = [];
    foreach ($groups as $k => $rows) $t[$k] = array_sum(array_column($rows, 'valor'));
    return $groups + [
      'totales' => $t,
      'utilidad_bruta' => $t['ingresos'] - $t['costos'],
      'utilidad' => $t['ingresos'] - $t['costos'] - $t['gastos'],
      'cuadre' => $t['activos'] - ($t['pasivos'] + $t['patrimonio'] + $t['ingresos'] - $t['costos'] - $t['gastos'])
    ];
  }
  public static function costos(?PeriodoContable $periodo = null): array
  {
    $cfg = self::cfg();
    $referencia = PeriodoContable::referencia($cfg);
    $periodo ??= PeriodoContable::configurado($cfg);
    $usaReferencia = $periodo == $referencia;
    $saldos = array_column(self::saldos(['normal', 'ajuste'], $periodo), null, 'codigo');
    $neto = fn (string $codigo) => ($saldos[$codigo]['debe'] ?? 0) - ($saldos[$codigo]['haber'] ?? 0);
    $mov = ['md' => $neto('5101'), 'mod' => $neto('5102'), 'cif' => $neto('5103') + $neto('5104') + $neto('5105')];

    $serv = DB::table('servicios')->where('es_adicional', 0)->orderBy('id')->get();
    if (!$usaReferencia) {
      $cantidades = DB::table('ventas')->whereBetween('fecha', [$periodo->desde, $periodo->hasta])
        ->select('servicio_id')->selectRaw('SUM(cantidad) AS cantidad')->groupBy('servicio_id')->pluck('cantidad', 'servicio_id');
      foreach ($serv as $s) {
        $s->lavados_mes = $cantidades[$s->id] ?? 0;
      }
    }
    $suma = $serv->sum('lavados_mes');
    $base = $usaReferencia && ($cfg['base_volumen'] ?? 'promedio') === 'promedio'
      ? (float) ($cfg['dias_trabajo'] ?? 0) * (float) ($cfg['veh_dia_promedio'] ?? 0)
      : $suma;
    $escala = $suma > 0 ? $base / $suma : 0;
    $eq = $serv->sum(fn($s) => (float)$s->lavados_mes * $escala * (float)$s->peso);
    $rows = [];
    foreach ($eq > 0 ? $serv : [] as $s) {
      $p = (float)$s->peso;
      $md = $eq > 0 ? $mov['md'] / $eq * $p : 0;
      $mod = $eq > 0 ? $mov['mod'] / $eq * $p : 0;
      $cif = $eq > 0 ? $mov['cif'] / $eq * $p : 0;
      $rows[] = [
        'id' => $s->id,
        'nombre' => $s->nombre,
        'precio' => (float)$s->precio,
        'cantidad' => (float)$s->lavados_mes,
        'peso' => $p,
        'md' => $md,
        'mod' => $mod,
        'cif' => $cif,
        'costo' => $md + $mod + $cif,
        'margen' => (float)$s->precio - ($md + $mod + $cif)
      ];
    }
    return ['filas' => $rows, 'totales' => $mov, 'base' => $base, 'equivalentes' => $eq, 'escala' => $escala, 'usaReferencia' => $usaReferencia];
  }
  public static function recalcularCostos(): void
  {
    $c = self::costos(PeriodoContable::referencia(self::cfg()));
    foreach ($c['filas'] as $r) {
      DB::table('servicios')->where('id', $r['id'])->update(['md' => round($r['md'], 4), 'mod' => round($r['mod'], 4), 'cif' => round($r['cif'], 4)]);
    }
  }
  public static function regenerarAjusteDepreciacion(): void
  {
    DB::transaction(function () {
      DB::table('config')->where('k', 'periodo_inicio')->lockForUpdate()->first();
      $cfg = self::cfg();
      $periodo = PeriodoContable::configurado($cfg);
      $plan = DepreciacionContable::calcular($periodo, $cfg['metodo_dep'] ?? 'lr');
      $existentes = DB::table('asientos')->where('origen', 'auto_dep')
        ->whereBetween('fecha', [$periodo->desde, $periodo->hasta])->get()->keyBy('fecha');
      foreach ($existentes as $fecha => $asiento) {
        if (!isset($plan['importes'][$fecha])) {
          self::borrarAsiento((int) $asiento->id);
        }
      }
      foreach ($plan['importes'] as $fecha => $importe) {
        $lineas = [['cuenta' => '5105', 'debe' => $importe, 'haber' => 0], ['cuenta' => '1202', 'debe' => 0, 'haber' => $importe]];
        if (isset($existentes[$fecha])) {
          $id = $existentes[$fecha]->id;
          foreach ($lineas as $linea) {
            DB::table('movimientos')->where('asiento_id', $id)->where('cuenta', $linea['cuenta'])
              ->update(['debe' => $linea['debe'], 'haber' => $linea['haber']]);
          }
        } else {
          self::asiento($fecha, 'Ajuste mensual de depreciación', 'ajuste', 'estimado', null, $lineas, 'auto_dep');
        }
      }
    }, 3);
  }

  public static function mesesReconstruidos(PeriodoContable $periodo): array
  {
    return DB::table('asientos')->where('origen', 'ventas_reconstruidas')
      ->whereBetween('fecha', [Carbon::parse($periodo->desde)->startOfMonth()->toDateString(), Carbon::parse($periodo->hasta)->endOfMonth()->toDateString()])
      ->pluck('fecha')->map(fn (string $fecha) => substr($fecha, 0, 7))->unique()->values()->all();
  }

  public static function conciliacion(?PeriodoContable $periodo = null): array
  {
    $c = self::cfg();
    $referencia = PeriodoContable::referencia($c);
    $periodo ??= PeriodoContable::configurado($c);
    $usaReferencia = $periodo == $referencia;
    $libro = array_column(self::estados($periodo)['ingresos'], 'valor', 'codigo');
    $registrado = array_sum($libro);
    $lavadoLibro = ($libro['4101'] ?? 0) + ($libro['4102'] ?? 0);
    $productosLibro = $libro['4103'] ?? 0;
    $otrosLibro = $registrado - $lavadoLibro - $productosLibro;
    $ventas = Venta::delPeriodo($periodo)->get();
    $detalleVentas = $ventas->sum(fn ($venta) => $venta->subtotal());
    $serv = DB::table('servicios')->get();
    $veh = $serv->where('es_adicional', 0);
    $ad = $serv->where('es_adicional', 1);
    $q = $veh->sum('lavados_mes');
    $ingVeh = $veh->sum(fn($s) => (float)$s->lavados_mes * (float)$s->precio);
    $ingAd = $ad->sum(fn($s) => (float)$s->lavados_mes * (float)$s->precio);
    $aroma = DB::table('productos')->where('categoria', 'reventa')->get()->sum(fn($p) => (float)$p->vendido_mes * (float)$p->precio_venta);
    $conteo = $ingVeh + $ingAd + $aroma;
    $dias = (float)($c['dias_trabajo'] ?? 0);
    $prom = (float)($c['veh_dia_promedio'] ?? 0);
    $porProm = $dias * $prom * ($q > 0 ? $ingVeh / $q : 0) + $ingAd + $aroma;
    $trabajo = (float)($c['ingreso_bruto_estimado'] ?? 0);
    return compact('q', 'ingVeh', 'ingAd', 'aroma', 'conteo', 'porProm', 'trabajo', 'dias', 'prom', 'registrado', 'usaReferencia', 'detalleVentas', 'lavadoLibro', 'productosLibro', 'otrosLibro')
      + ['diferencia_conteo' => $registrado - $conteo, 'diferencia_promedio' => $registrado - $porProm];
  }
}
