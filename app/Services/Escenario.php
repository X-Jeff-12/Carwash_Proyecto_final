<?php

namespace App\Services;

use App\Models\Alternativa;
use App\Models\DecisionInversion;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Escenario
{
    public const FINANZAS = ['evaluacion', 'comparar', 'sensibilidad', 'verificacion', 'reemplazo'];
    public const LIBROS = ['diario', 'mayor', 'balanza', 'hoja', 'estados', 'caja', 'dashboard', 'reportes'];
    public const PAGINAS = [...self::FINANZAS, ...self::LIBROS, 'activos.depreciacion', 'diagnostico', 'costos'];
    private const ENTEROS = ['vida_util', 'vida_restante', 'dias_trabajo', 'lavados_mes'];

    public static function esEntero(string $campo): bool
    {
        return in_array($campo, self::ENTEROS, true);
    }

    public static function usaAsiento(string $pagina, ?PeriodoContable $periodo): bool
    {
        return in_array($pagina, self::LIBROS, true)
            || ($pagina === 'diagnostico' && $periodo != PeriodoContable::referencia(ContabilidadService::cfg()));
    }

    public static function grupos(string $pagina, ?DecisionInversion $decision = null, ?PeriodoContable $periodo = null): array
    {
        $grupos = [];
        if (in_array($pagina, self::FINANZAS, true)) {
            $decision ??= DecisionInversion::vigentes()->orderBy('id')->first();
            if (!$decision) {
                return [];
            }
            $grupos['tasas'] = ['Tasas', ['tmar' => 'TMAR (%)'], [$decision->only(['tmar'])]];
            $campos = [
                'costo_inicial' => 'Inversión ($)', 'valor_salvamento' => 'Salvamento ($)', 'vida_util' => 'Vida útil (años)',
                'lavados_mes' => 'Servicios adicionales por mes', 'energia_anual' => 'Energía anual ($)',
                'mantenimiento_anual' => 'Mantenimiento anual ($)', 'ahorro_anual' => 'Ahorro anual ($)',
                'dep_mercado' => 'Caída anual de valor (%)',
            ];
            $campos += [
                'precio_proyectado' => 'Precio proyectado ($)',
                'precio_actual' => 'Precio actual que se sustituye ($)',
                'costo_por_servicio' => 'Costo variable por servicio ($)',
            ];
            $alternativas = self::registros(DB::table('alternativas')->where('decision_id', $decision->id)
                ->whereNotNull('servicio_id')->whereNotNull('costo_inicial')->where('vida_util', '>=', 1));
            foreach ($alternativas as &$alternativa) {
                $alternativa['dep_mercado'] = round((float) ($alternativa['dep_mercado'] ?? 0.15) * 100, 2);
            }
            unset($alternativa);
            $grupos['alternativas'] = ['Alternativas', $campos, $alternativas];
            $servicios = DB::table('servicios')->whereIn('id', array_column($alternativas, 'servicio_id'));
            $grupos['servicios'] = ['Precio del servicio', ['precio' => 'Precio por lavado ($)'], self::registros($servicios)];
        }

        if (in_array($pagina, ['reemplazo', 'activos.depreciacion'], true)) {
            $campos = $pagina === 'reemplazo'
                ? ['valor_mercado' => 'Valor actual de mercado ($)', 'vida_restante' => 'Vida restante (años)', 'cao_anual' => 'Operación anual ($)', 'valor_salvamento' => 'Salvamento ($)']
                : ['costo' => 'Costo de adquisición ($)', 'valor_salvamento' => 'Salvamento ($)', 'vida_util' => 'Vida útil (años)'];
            $activos = self::registros(DB::table('activos'));
            foreach ($activos as &$activo) {
                $activo['valor_mercado'] ??= round($activo['costo'] * .85 ** $activo['vida_util'], 2);
                $activo['vida_restante'] ??= max(1, $activo['vida_util']);
            }
            unset($activo);
            $grupos['activos'] = ['Equipos', $campos, $activos];
        }

        if (in_array($pagina, ['costos', 'diagnostico'], true)) {
            $cfg = ContabilidadService::cfg();
            $periodo ??= PeriodoContable::configurado($cfg);
            $esReferencia = $periodo == PeriodoContable::referencia($cfg);
            $servicios = DB::table('servicios');
            if ($esReferencia) {
                $campos = ['dias_trabajo' => 'Días trabajados', 'veh_dia_promedio' => 'Vehículos diarios'];
                if ($pagina === 'diagnostico') {
                    $campos['ingreso_bruto_estimado'] = 'Ingreso estimado ($)';
                }
                $grupos['volumen'] = ['Volumen del período', $campos, [$cfg]];
            }
            if ($pagina === 'costos' || $esReferencia) {
                $campos = ['precio' => 'Precio ($)'];
                if ($esReferencia) {
                    $campos['lavados_mes'] = 'Cantidad mensual';
                }
                if ($pagina === 'costos') {
                    $campos['peso'] = 'Peso de distribución';
                    $servicios->where('es_adicional', 0);
                }
                $grupos['servicios'] = ['Servicios', $campos, self::registros($servicios)];
            }
        }

        return $grupos;
    }

    private static function registros(Builder $consulta): array
    {
        return $consulta->orderBy('id')->get()->map(fn ($fila) => (array) $fila)->all();
    }

    public static function aplicar(string $pagina, Request $request, ?DecisionInversion $decision, ?PeriodoContable $periodo): void
    {
        foreach (self::grupos($pagina, $decision, $periodo) as $grupo => [$titulo, $campos, $filas]) {
            foreach ($filas as $fila) {
                $id = $fila['id'] ?? 0;
                $prefijo = "$grupo.$id";
                $reglas = [];
                foreach ($campos as $campo => $etiqueta) {
                    $regla = match ($campo) {
                        'vida_util', 'vida_restante' => 'integer|min:1|max:300',
                        'tmar' => 'numeric|decimal:0,2|min:0|max:100',
                        'dep_mercado' => 'numeric|decimal:0,2|min:0|max:99.99',
                        'dias_trabajo' => 'integer|min:0|max:31',
                        'lavados_mes' => 'integer|min:0|max:1000000000',
                        default => 'numeric|decimal:0,2|min:0|max:1000000000',
                    };
                    $presencia = in_array($campo, Alternativa::DATOS_OPCIONALES, true) ? 'nullable' : 'required';
                    $reglas["$prefijo.$campo"] = "$presencia|$regla";
                }
                $request->validate($reglas, [], array_combine(array_keys($reglas), array_values($campos)));
                $valores = array_intersect_key($request->input($prefijo), $campos);
                if ($grupo === 'alternativas') {
                    $precios = $valores + $fila;
                    if ($precios['precio_actual'] !== null
                        && ($precios['precio_proyectado'] === null || $precios['precio_actual'] > $precios['precio_proyectado'])) {
                        throw ValidationException::withMessages(["$prefijo.precio_actual" => 'El precio actual debe ser menor o igual al precio proyectado.']);
                    }
                }
                $costo = $valores['costo_inicial'] ?? $valores['costo'] ?? null;
                if ($costo !== null && $valores['valor_salvamento'] > $costo) {
                    throw ValidationException::withMessages(["$prefijo.valor_salvamento" => 'El salvamento supera el costo de '.$fila['nombre'].'.']);
                }
                if (isset($valores['dep_mercado'])) {
                    $valores['dep_mercado'] /= 100;
                }
                if ($grupo === 'tasas') {
                    $decision->update($valores);
                } elseif ($id) {
                    DB::table($grupo)->where('id', $id)->update($valores);
                } else {
                    foreach ($valores as $campo => $valor) {
                        DB::table('config')->where('k', $campo)->update(['v' => (string) $valor]);
                    }
                }
            }
        }
        if ($decision && in_array($pagina, self::FINANZAS, true)) {
            $valores = $request->validate(['metodo' => 'required|in:lr,sda,ddb']);
            $decision->update(['metodo_dep' => $valores['metodo']]);
        }
        if ($pagina === 'costos' && $periodo == PeriodoContable::referencia(ContabilidadService::cfg())) {
            $valores = $request->validate(['base' => 'required|in:promedio,conteo']);
            DB::table('config')->where('k', 'base_volumen')->update(['v' => $valores['base']]);
        }
        if (self::usaAsiento($pagina, $periodo)) {
            $v = $request->validate([
                'cargo' => 'required|string|exists:cuentas,codigo', 'abono' => 'required|string|different:cargo|exists:cuentas,codigo',
                'importe' => 'required|numeric|decimal:0,2|min:0.01|max:999999999', 'tipo' => 'required|in:normal,ajuste',
            ]);
            ContabilidadService::asiento($periodo->hasta, 'Movimiento de simulación', $v['tipo'], 'supuesto', null, [
                ['cuenta' => $v['cargo'], 'debe' => $v['importe'], 'haber' => 0],
                ['cuenta' => $v['abono'], 'haber' => $v['importe'], 'debe' => 0],
            ]);
        }
    }
}
