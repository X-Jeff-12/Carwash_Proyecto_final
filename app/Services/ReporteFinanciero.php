<?php

namespace App\Services;

use App\Models\Alternativa;
use App\Models\Asiento;
use App\Models\DecisionInversion;
use App\Models\Fuente;
use App\Models\Traza;
use App\Models\VerificacionManual;
use Illuminate\Support\Collection;

final class ReporteFinanciero
{
    public static function preparar(PeriodoContable $periodo, array $cfg, array $estado, ?DecisionInversion $decision, array $inversion): array
    {
        $saldoInicial = ContabilidadService::saldoInicialCaja($periodo);
        $saldoFinal = ContabilidadService::saldoFinalCaja($periodo);
        $secciones = [
            'resumen' => self::tabla('Resumen del informe', ['Dato', 'Valor'], [
                ['Negocio', ($cfg['empresa'] ?? '') ?: 'Car Wash Hernández'],
                ['Giro', $cfg['giro'] ?? ''],
                ['Propietario', $cfg['propietario'] ?? ''],
                ['Carta de autorización', ($cfg['carta_firmada'] ?? '0') === '1' ? 'Registrada como firmada' : 'Pendiente'],
                ['Período desde', $periodo->desde],
                ['Período hasta', $periodo->hasta],
                ['Propuesta', $decision?->nombre ?? 'Sin propuesta seleccionada'],
                ['Ingresos', $estado['totales']['ingresos']],
                ['Costos', $estado['totales']['costos']],
                ['Gastos', $estado['totales']['gastos']],
                ['Resultado neto', $estado['utilidad']],
                ['Saldo final de caja', $saldoFinal],
                ['Generado', now()->format('d/m/Y H:i')],
            ], [1 => '$']),
            'resultados' => self::estadoResultados($estado),
            'balance' => self::balance($estado),
            'caja' => self::tabla('Caja', ['Concepto', 'Importe ($)'], [
                ['Saldo inicial de caja', $saldoInicial],
                ['Saldo final de caja', $saldoFinal],
            ], [1 => '$']),
        ];

        $diagrama = [];
        $referencia = PeriodoContable::referencia($cfg);
        $costos = ContabilidadService::costos($periodo);
        $incluyeReferenciaParcial = $periodo != $referencia
            && $periodo->desde <= $referencia->hasta
            && $periodo->hasta >= $referencia->desde;

        $hayCostosNetos = (bool) array_filter($costos['totales']);
        $avisoCostos = match (true) {
            $incluyeReferenciaParcial => 'El rango incluye fechas del período histórico de referencia. Para consultar costos unitarios con su volumen estimado, selecciona el período completo del '.$referencia->desde.' al '.$referencia->hasta.'.',
            !$costos['filas'] => 'El período carece de volumen registrado suficiente para calcular costos unitarios y márgenes.',
            !$hayCostosNetos => 'El período no presenta costos netos para estimar costos unitarios y márgenes.',
            $costos['usaReferencia'] => 'Costeo histórico basado en el volumen estimado de referencia.',
            default => 'Costeo basado en las cantidades de ventas individuales registradas durante el período.',
        };
        $detalleCostos = $incluyeReferenciaParcial || !$hayCostosNetos ? [] : $costos['filas'];
        ['md' => $md, 'mod' => $mod, 'cif' => $cif] = $costos['totales'];
        $totalesCostos = [['Materiales directos', $md, ''], ['Mano de obra directa', $mod, ''],
            ['Costos indirectos', $cif, ''], ['Total del período', $md + $mod + $cif, '']];
        if ($detalleCostos) {
            $totalesCostos[] = ['Lavados en la base de costeo', '', $costos['base']];
            $totalesCostos[] = ['Unidades equivalentes', '', $costos['equivalentes']];
        }
        $secciones['costos_totales'] = self::tabla('Costos del período', ['Concepto', 'Importe ($)', 'Cantidad'], $totalesCostos, [1 => '$', 2 => 'decimal'], [$avisoCostos]);
        $filasCostos = [];
        foreach ($detalleCostos as $fila) {
            $margen = $fila['precio'] > 0 ? $fila['margen'] / $fila['precio'] : null;
            $filasCostos[] = [$fila['nombre'], $fila['cantidad'], $fila['peso'], $fila['md'], $fila['mod'], $fila['cif'],
                $fila['costo'], $fila['precio'], $fila['margen'], $margen];
            foreach (['md' => 'MD', 'mod' => 'MOD', 'cif' => 'CIF'] as $clave => $etiqueta) {
                $diagrama['costos'][] = [$fila['nombre'], $etiqueta, $fila[$clave]];
            }
            if ($margen !== null) {
                $diagrama['margen'][] = [$fila['nombre'], 'Margen', $margen];
            }
        }
        $secciones['costos'] = self::tabla('Costos por servicio', ['Servicio', 'Cantidad', 'Peso', 'MD ($)', 'MOD ($)', 'CIF ($)',
            'Costo unitario ($)', 'Precio ($)', 'Margen ($)', 'Margen (%)'], $filasCostos,
            [1 => 'decimal', 2 => 'decimal', 3 => '$', 4 => '$', 5 => '$', 6 => '$', 7 => '$', 8 => '$', 9 => '%']);

        $diag = ContabilidadService::conciliacion($periodo);
        $conciliacion = [
            ['Ingresos en libros', $diag['registrado']],
            ['Importe de ventas individuales registradas', $diag['detalleVentas']],
        ];
        if ($diag['usaReferencia']) {
            $conciliacion = array_merge($conciliacion, [
                ['Lavados y adicionales por conteo', $diag['ingVeh'] + $diag['ingAd']],
                ['Lavados y adicionales en libros', $diag['lavadoLibro']],
                ['Aromatizantes por conteo', $diag['aroma']],
                ['Aromatizantes en libros', $diag['productosLibro']],
                ['Desglose estimado por conteo', $diag['conteo']],
                ['Diferencia del libro frente al desglose', $diag['diferencia_conteo']],
            ]);
        }
        $secciones['conciliacion'] = self::tabla('Período y conciliación', ['Concepto', 'Importe ($)'], $conciliacion, [1 => '$'],
            $diag['usaReferencia'] ? ['El desglose por conteo es una estimación del período de referencia.'] : []);

        [$inversiones, $graficasInversion] = self::inversiones($decision, $inversion);
        [$evidencias, $fuentes] = self::evidencias($periodo, $decision);

        return [
            'secciones' => $secciones + $inversiones + $evidencias,
            'graficas' => $diagrama + $graficasInversion,
            'fuentes' => $fuentes,
            'referencia' => $referencia,
        ];
    }

    private static function estadoResultados(array $estado): array
    {
        $filas = self::cuentas($estado, ['ingresos' => 'Ingresos', 'costos' => 'Costos', 'gastos' => 'Gastos']);
        $filas[] = ['Resultado', '', 'Utilidad bruta', $estado['utilidad_bruta']];
        $filas[] = ['Resultado', '', 'Resultado neto', $estado['utilidad']];

        return self::tabla('Estado de resultados', ['Sección', 'Código', 'Cuenta', 'Importe ($)'], $filas, [3 => '$']);
    }

    private static function balance(array $estado): array
    {
        $totales = $estado['totales'];
        $filas = self::cuentas($estado, ['activos' => 'Activos', 'pasivos' => 'Pasivos', 'patrimonio' => 'Patrimonio']);
        $patrimonioConResultado = $totales['patrimonio'] + $estado['utilidad'];
        $filas[] = ['Patrimonio', '', 'Resultado del período', $estado['utilidad']];
        $filas[] = ['Patrimonio', '', 'Total patrimonio con resultado', $patrimonioConResultado];
        $filas[] = ['Balance', '', 'Total pasivos y patrimonio con resultado', $totales['pasivos'] + $patrimonioConResultado];
        $filas[] = ['Balance', '', 'Cuadre del balance con resultado del período', $estado['cuadre']];

        return self::tabla('Balance general', ['Sección', 'Código', 'Cuenta', 'Importe ($)'], $filas, [3 => '$']);
    }

    private static function cuentas(array $estado, array $grupos): array
    {
        $filas = [];
        foreach ($grupos as $grupo => $nombre) {
            foreach ($estado[$grupo] as $cuenta) {
                $filas[] = [$nombre, (string) $cuenta['codigo'], $cuenta['nombre'], $cuenta['valor']];
            }
            $etiqueta = $grupo === 'patrimonio' ? 'Patrimonio antes del resultado' : 'Total '.$nombre;
            $filas[] = [$nombre, '', $etiqueta, $estado['totales'][$grupo]];
        }

        return $filas;
    }

    private static function inversiones(?DecisionInversion $decision, array $inversion): array
    {
        $evaluaciones = $inversion['evals'];
        $comparacion = $inversion['comparacion'];
        $incremental = $comparacion['tir_incremental'] ?? [];
        $notas = [];
        $supuestos = [];
        if ($decision) {
            $supuestos[] = [(float) $decision->tmar / 100, DecisionInversion::METODOS[$decision->metodo_dep],
                $decision->referencia_desde, $decision->referencia_hasta, $inversion['borradores']];
            $notas[] = $decision->nombre;
            if ($decision->descripcion) {
                $notas[] = $decision->descripcion;
            }
            array_push($notas, ...$inversion['errores']);
        } else {
            $notas[] = 'Aún no se ha registrado una propuesta de inversión.';
        }

        $evals = $flujos = $comparadas = $pares = $verificaciones = $grafica = [];
        $manuales = VerificacionManual::whereIn('alt_id', array_column($evaluaciones, 'alt_id'))->get()->groupBy('alt_id');
        foreach ($evaluaciones as $evaluacion) {
            $nombre = $evaluacion['alt']['nombre'];
            $indicadores = $evaluacion['indicadores'];
            $vpn = $indicadores['vpn'];
            $evals[] = [$nombre, (float) $evaluacion['alt']['costo_inicial'], (int) $evaluacion['n'], $vpn, $indicadores['tir'],
                $indicadores['caue'], $indicadores['bc'], $indicadores['tirv'], $vpn > 0 ? 'Viable' : 'No viable'];
            $grafica[] = [$nombre, 'VPN', $vpn];
            $flujos[] = [$nombre, 0, null, null, null, null, $evaluacion['flujo'][0]];
            foreach ($evaluacion['filas'] as $fila) {
                $flujos[] = [$nombre, (int) $fila['anio'], $fila['ingreso'], $fila['costo'], $fila['fne'],
                    $fila['salv'], $evaluacion['flujo'][$fila['anio']]];
            }
            $registros = $manuales->get($evaluacion['alt_id'], collect())->keyBy('indicador');
            foreach (VerificacionManual::filas($evaluacion, $registros) as $fila) {
                $verificaciones[] = [$nombre, ...$fila];
            }
        }

        foreach ($comparacion['evals'] ?? [] as $evaluacion) {
            $comparadas[] = [$evaluacion['alt']['nombre'], $comparacion['horizonte'], $evaluacion['vpn_hc'],
                config('sic.niveles.'.$evaluacion['alt']['nivel'], $evaluacion['alt']['nivel'])];
        }
        $recomendacion = $comparacion ? [
            'Mayor VPN a horizonte común · '.$comparacion['mejor_vpn']['alt']['nombre'].'.',
            $comparacion['ganador'] ? 'Recomendación por VPN · '.$comparacion['ganador']['alt']['nombre'].'.' : 'Ninguna alternativa alcanza un VPN positivo.',
        ] : [];
        foreach ($incremental['pares'] ?? [] as $par) {
            $pares[] = [$par['a'], $par['b'], $par['inv_a'] ?? null, $par['inv_b'] ?? null, $par['horizonte'] ?? null,
                $par['tir_incremental'] ?? null, $par['vpn_incremental'] ?? null, $par['decision'] ?? '', $par['justificacion'] ?? $par['error'] ?? ''];
        }
        $recomendacionIncremental = $pares && isset($incremental['ganador'])
            ? ['Opción preferida del grupo por TIR incremental · '.$incremental['ganador']['alt']['nombre'].'.'] : [];

        return [[
            'propuesta' => self::tabla('Propuesta de inversión', ['TMAR', 'Depreciación', 'Costos desde', 'Costos hasta', 'Borradores'],
                $supuestos, [0 => '%'], $notas),
            'evaluacion' => self::tabla('Evaluación financiera', ['Alternativa', 'Inversión ($)', 'Vida (años)', 'VPN ($)', 'TIR',
                'CAUE ($)', 'B/C', 'TIRV', 'Viabilidad'], $evals, [1 => '$', 3 => '$', 4 => '%', 5 => '$', 6 => 'decimal', 7 => '%'],
                ['La viabilidad se determina con un VPN mayor que cero.']),
            'comparacion' => self::tabla('Comparación a horizonte común', ['Alternativa', 'Horizonte (años)', 'VPN común ($)', 'Nivel de evidencia'],
                $comparadas, [2 => '$'], $recomendacion),
            'incremental' => self::tabla('TIR incremental', ['Defensor', 'Retador', 'Inv. defensor ($)', 'Inv. retador ($)', 'Años', 'TIR incr.',
                'VPN incr. ($)', 'Opción elegida', 'Justificación'], $pares, [2 => '$', 3 => '$', 5 => '%', 6 => '$'], $recomendacionIncremental),
            'verificacion' => self::tabla('Verificación cruzada', ['Alternativa', ...VerificacionManual::COLUMNAS], $verificaciones,
                [2 => 'decimal', 3 => 'decimal', 4 => 'decimal', 5 => 'decimal']),
            'flujos' => self::tabla('Flujos', ['Alternativa', 'Año', 'Ingreso ($)', 'Costo ($)', 'Flujo de operación ($)', 'Salvamento ($)', 'Flujo neto'],
                $flujos, [2 => '$', 3 => '$', 4 => '$', 5 => '$', 6 => '$']),
        ], ['vpn' => $grafica]];
    }

    private static function evidencias(PeriodoContable $periodo, ?DecisionInversion $decision): array
    {
        $alternativas = $decision?->alternativas()->with('servicio')->orderBy('id')->get() ?? collect();
        $servicios = $alternativas->pluck('servicio')->filter()->unique('id');
        $trazas = Traza::with('fuente')->where(function ($consulta) use ($decision, $alternativas, $servicios) {
            $consulta->where(fn ($q) => $q->where('entidad', 'alt')->whereIn('ref_id', $alternativas->pluck('id')))
                ->orWhere(fn ($q) => $q->where('entidad', 'serv')->whereIn('ref_id', $servicios->pluck('id')));
            if ($decision) {
                $consulta->orWhere(fn ($q) => $q->where('entidad', 'decision')->where('ref_id', $decision->id));
            }
        })->orderBy('fuente_id')->get()->filter(fn (Traza $traza) => $traza->fuente !== null);
        $vinculos = $trazas->groupBy(fn (Traza $traza) => "$traza->entidad.$traza->ref_id.$traza->campo");

        $filas = [];
        if ($decision) {
            $filas[] = self::datoTrazado('Propuesta de inversión', 'TMAR', $vinculos->get("decision.$decision->id.tmar", collect()));
        }
        foreach ($alternativas as $alt) {
            foreach (config('sic.campos_traza.alternativas') as $campo) {
                if (in_array($campo, Alternativa::DATOS_OPCIONALES, true) && $alt->$campo === null) {
                    continue;
                }
                $etiqueta = config("sic.modulos.alternativas.campos.$campo.0", $campo);
                $filas[] = self::datoTrazado($alt->nombre, $etiqueta, $vinculos->get("alt.$alt->id.$campo", collect()));
            }
        }
        foreach ($servicios as $servicio) {
            $filas[] = self::datoTrazado($servicio->nombre, 'Precio del servicio', $vinculos->get("serv.$servicio->id.precio", collect()));
        }

        $idsContables = Asiento::whereBetween('fecha', [$periodo->desde, $periodo->hasta])
            ->whereNotNull('fuente_id')->distinct()->pluck('fuente_id');
        $fuentes = Fuente::whereIn('id', $idsContables->merge($trazas->pluck('fuente_id'))->unique())
            ->orderBy('id')->get();
        $registros = $fuentes->map(fn (Fuente $fuente) => [
            '#'.$fuente->id, $fuente->anexo ?: 'Pendiente', $fuente->tipo, $fuente->descripcion,
            $fuente->referencia, $fuente->fecha ?: 'Pendiente',
            $fuente->importe === null ? null : (float) $fuente->importe,
        ])->all();

        return [[
            'evidencias' => self::tabla('Evidencias y anexos', ['Fuente', 'Anexo', 'Tipo', 'Descripción', 'Referencia', 'Fecha', 'Importe ($)'],
                $registros, [6 => '$'], ['Fuentes vinculadas con los asientos del período o con los datos de la propuesta elegida.']),
            'trazabilidad' => self::tabla('Trazabilidad de datos', ['Propuesta, alternativa o servicio', 'Dato', 'Fuentes', 'Estado'],
                $filas, [], ['La revisión del proyecto pide dos fuentes distintas por dato clave.']),
        ], $fuentes];
    }

    private static function datoTrazado(string $origen, string $dato, Collection $trazas): array
    {
        $fuentes = $trazas->pluck('fuente')->unique('id');
        $referencias = $fuentes->map(fn (Fuente $fuente) => '#'.$fuente->id.($fuente->anexo ? ' ('.$fuente->anexo.')' : ''))->implode(', ');
        $cantidad = $fuentes->count();
        $estado = $cantidad >= 2 ? "$cantidad fuentes registradas" : "$cantidad de 2 fuentes registradas · Pendiente";

        return [$origen, $dato, $referencias, $estado];
    }

    private static function tabla(string $titulo, array $columnas, array $filas, array $formatos = [], array $notas = []): array
    {
        return compact('titulo', 'columnas', 'filas', 'formatos', 'notas');
    }
}
