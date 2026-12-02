<?php
namespace App\Services;

/** Adaptación a PHP del motor finanzas.py del proyecto original.
 * Convención: CAUE positivo = beneficio anual equivalente, no costo positivo.
 */
class FinanzasService
{
    public static function pf(float $i, int $n): float { return 1 / pow(1+$i, $n); }
    public static function pa(float $i, int $n): float { return abs($i)<1e-12 ? $n : (1-pow(1+$i,-$n))/$i; }
    public static function ap(float $i, int $n): float { return abs($i)<1e-12 ? 1/$n : $i*pow(1+$i,$n)/(pow(1+$i,$n)-1); }
    public static function af(float $i, int $n): float { return abs($i)<1e-12 ? 1/$n : $i/(pow(1+$i,$n)-1); }
    public static function fp(float $i, int $n): float { return pow(1+$i,$n); }
    public static function fa(float $i, int $n): float { return abs($i)<1e-12 ? $n : (pow(1+$i,$n)-1)/$i; }
    public static function vpn(float $i, array $flujos): float { $s=0; foreach($flujos as $t=>$f){$s+=(float)$f/pow(1+$i,$t);}return $s; }
    public static function tir(array $flujos, ?array &$pasos = null): ?float {
        if(!count($flujos)||min($flujos)>=0||max($flujos)<=0)return null;
        $lo=-0.9;$hi=10.0; $fl=self::vpn($lo,$flujos);$fh=self::vpn($hi,$flujos);
        if($fl*$fh>0)return null;
        for($k=0;$k<300;$k++){
            $m=($lo+$hi)/2; $fm=self::vpn($m,$flujos);
            if ($pasos !== null) $pasos[] = [$lo,$hi,$m,$fm];
            if(abs($fm)<1e-9)return $m;
            if($fl*$fm<0){$hi=$m;}else{$lo=$m;$fl=$fm;}
        }
        return ($lo+$hi)/2;
    }
    public static function caue(float $i,array $f): float {return self::vpn($i,$f)*self::ap($i,count($f)-1);}
    public static function bc(float $i,array $b,array $c): ?float {
        $pb=self::vpn($i,$b);$pc=self::vpn($i,$c);
        return abs($pc)<1e-12?null:$pb/$pc;
    }

    /* ───── TIRV / MIRR (TIR Verdadera) ─────
    Material de la semana 11
     * Fórmula:  TIRV = [ Σ Yₙ(1+TIO)^(T−n) / (I₀ + Σ Cₙ(1+k)^(−n)) ]^(1/T) − 1
     * Yₙ = flujos positivos, Cₙ = flujos negativos.
     * Los positivos se reinvierten a la TIO; los negativos se financian a la tasa k.
     */
    public static function tirv(array $flujos, float $tio, ?float $k = null): ?float {
        $k = $k ?? $tio;
        $T = count($flujos) - 1;
        if ($T < 1) return null;
        $vfPos = 0.0; $vpNeg = 0.0;
        foreach ($flujos as $t => $f) {
            $f = (float)$f;
            if ($f >= 0) { $vfPos += $f * pow(1 + $tio, $T - $t); }
            else         { $vpNeg += abs($f) * pow(1 + $k, -$t); }
        }
        if ($vpNeg < 1e-12) return null;
        if ($vfPos < 1e-12) return -1.0;
        return pow($vfPos / $vpNeg, 1.0 / $T) - 1;
    }

    /* Coeficiente de sensibilidad del material (semana 11):
     * S = (ΔTIR / TIR_original) / (ΔX / X_original) × 100; aquí ΔX/X_original = $delta (variación relativa de la variable).
     * Devuelve null si la TIR base o la modificada no existen, o si la TIR base es 0 (cociente indefinido). */
    public static function coefSensibilidad(?float $tirBase, ?float $tirMod, float $delta): ?float {
        if ($tirBase === null || $tirMod === null || abs($tirBase) < 1e-12 || abs($delta) < 1e-12) return null;
        return (($tirMod - $tirBase) / $tirBase) / $delta * 100;
    }

    /* ───── Análisis de sensibilidad ─────
     * Varía una variable a la vez (±%) y recalcula VPN, TIR, CAUE.
     * S = (ΔTIR / TIR_original) / (ΔX / X_original) × 100
     */
    public static function sensibilidad(array $alt, array $serv, array $cfg, array $variaciones = [0.10, 0.20]): array {
        $base = self::evaluar($alt, $serv, $cfg);
        $baseVPN = $base['indicadores']['vpn']; $baseTIR = $base['indicadores']['tir']; $baseCAUE = $base['indicadores']['caue'];
        $variables = [
            'costo_inicial' => 'Inversión inicial ($)',
            'valor_salvamento' => 'Valor de salvamento ($)',
            'lavados_mes' => 'Lavados por mes',
            'ahorro_anual' => 'Ahorro anual ($)',
            'energia_anual' => 'Energía anual ($)',
            'mantenimiento_anual' => 'Mantenimiento anual ($)',
        ];
        if (isset($alt['costo_por_servicio'])) {
            $variables['costo_por_servicio'] = 'Costo variable por servicio ($)';
        }
        if (isset($alt['precio_proyectado'])) {
            $variables['precio_proyectado'] = 'Precio proyectado por servicio ($)';
        }
        $resultados = []; $maxImpacto = 0; $varMasSensible = '';
        foreach ($variables as $campo => $etiqueta) {
            $valorOriginal = (float)($alt[$campo] ?? 0);
            $filasCampo = [];
            foreach ($variaciones as $pct) {
                foreach ([-1, 1] as $signo) {
                    $delta = $signo * $pct;
                    $altMod = $alt; $altMod[$campo] = $valorOriginal * (1 + $delta);
                    try {
                        $res = self::evaluar($altMod, $serv, $cfg);
                        $filasCampo[] = ['delta'=>$delta,'valor_mod'=>$altMod[$campo],'vpn'=>$res['indicadores']['vpn'],'tir'=>$res['indicadores']['tir'],'caue'=>$res['indicadores']['caue'],'tirv'=>$res['indicadores']['tirv']??null,'s_tir'=>self::coefSensibilidad($baseTIR,$res['indicadores']['tir'],$delta)];
                    } catch (\Throwable $e) {
                        $filasCampo[] = ['delta'=>$delta,'valor_mod'=>$altMod[$campo],'vpn'=>null,'tir'=>null,'caue'=>null,'tirv'=>null,'s_tir'=>null,'error'=>$e->getMessage()];
                    }
                }
            }
            $impactoMax = 0;
            foreach ($filasCampo as $f) { if ($f['vpn'] !== null && abs($baseVPN) > 1e-12) { $imp = abs(($f['vpn'] - $baseVPN) / abs($baseVPN)); if ($imp > $impactoMax) $impactoMax = $imp; } }
            if ($impactoMax > $maxImpacto) { $maxImpacto = $impactoMax; $varMasSensible = $campo; }
            $resultados[$campo] = ['etiqueta'=>$etiqueta,'original'=>$valorOriginal,'filas'=>$filasCampo,'impacto'=>$impactoMax];
        }
        // También sensibilidad de la TMAR
        $tmarOrig = (float)($cfg['tmar'] ?? 12);
        $filasTMAR = [];
        foreach ($variaciones as $pct) {
            foreach ([-1, 1] as $signo) {
                $delta = $signo * $pct;
                $cfgMod = $cfg; $cfgMod['tmar'] = $tmarOrig * (1 + $delta);
                try { $res = self::evaluar($alt, $serv, $cfgMod); $filasTMAR[] = ['delta'=>$delta,'valor_mod'=>$cfgMod['tmar'],'vpn'=>$res['indicadores']['vpn'],'tir'=>$res['indicadores']['tir'],'caue'=>$res['indicadores']['caue'],'tirv'=>$res['indicadores']['tirv']??null,'s_tir'=>self::coefSensibilidad($baseTIR,$res['indicadores']['tir'],$delta)]; }
                catch (\Throwable $e) { $filasTMAR[] = ['delta'=>$delta,'valor_mod'=>$cfgMod['tmar'],'vpn'=>null,'tir'=>null,'caue'=>null,'tirv'=>null,'s_tir'=>null,'error'=>$e->getMessage()]; }
            }
        }
        $impTMAR = 0;
        foreach ($filasTMAR as $f) { if ($f['vpn'] !== null && abs($baseVPN) > 1e-12) { $imp = abs(($f['vpn'] - $baseVPN) / abs($baseVPN)); if ($imp > $impTMAR) $impTMAR = $imp; } }
        if ($impTMAR > $maxImpacto) { $varMasSensible = 'tmar'; }
        $resultados['tmar'] = ['etiqueta'=>'TMAR (%)','original'=>$tmarOrig,'filas'=>$filasTMAR,'impacto'=>$impTMAR];
        return ['base'=>['vpn'=>$baseVPN,'tir'=>$baseTIR,'caue'=>$baseCAUE],'variables'=>$resultados,'mas_sensible'=>$varMasSensible];
    }

    /* ───── Defensor vs. retador (análisis de reemplazo) ─────
     * El defensor usa su valor de MERCADO (no valor en libros) como inversión.
     * CAUE = P(A/P,i,n) − VS(A/F,i,n) + CAO
     * Se elige la alternativa con menor CAUE (costo).
     */
    public static function caueReemplazo(float $valorMercado, float $vs, int $vida, float $cao, float $i): float {
        if ($vida < 1) throw new \InvalidArgumentException('La vida útil o restante debe ser de al menos 1 año');
        return $valorMercado * self::ap($i, $vida) - $vs * self::af($i, $vida) + $cao;
    }

    public static function analizarReemplazo(array $defensor, array $retadores, float $i): array {
        $caueD = self::caueReemplazo((float)$defensor['valor_mercado'], (float)$defensor['valor_salvamento'], (int)$defensor['vida_restante'], (float)$defensor['cao'], $i);
        $res = ['defensor' => array_merge($defensor, ['caue' => $caueD]), 'retadores' => []];
        $mejorCAUE = $caueD; $mejorNombre = $defensor['nombre'] ?? 'Defensor (conservar actual)';
        foreach ($retadores as $r) {
            $caueR = self::caueReemplazo((float)$r['costo_inicial'], (float)$r['valor_salvamento'], (int)$r['vida_util'], (float)$r['cao'], $i);
            $res['retadores'][] = array_merge($r, ['caue' => $caueR]);
            if ($caueR < $mejorCAUE) { $mejorCAUE = $caueR; $mejorNombre = $r['nombre']; }
        }
        $res['decision'] = $mejorNombre;
        $res['conviene_reemplazar'] = ($mejorCAUE < $caueD);
        return $res;
    }
    public static function depreciacion(string $metodo,float $c,float $s,int $n): array {
        if($n<1||$s>$c||$c<0||$s<0)throw new \InvalidArgumentException('Costo, salvamento o vida útil inválidos');
        $out=[];
        if($metodo==='lr')return array_fill(0,$n,($c-$s)/$n);
        if($metodo==='sda'){
            $total=$n*($n+1)/2;
            for($t=0;$t<$n;$t++)$out[]=($c-$s)*($n-$t)/$total;
            return $out;
        }
        $libro=$c;
        for($t=0;$t<$n;$t++){
            $d=max(min($libro*2/$n,$libro-$s),($libro-$s)/($n-$t));
            $out[]=$d;$libro-=$d;
        }
        return $out;
    }
    public static function cuadro(float $c,array $dep): array {
        $l=$c;$a=0;$r=[];
        foreach($dep as $t=>$d){$a+=$d;$l-=$d;$r[]=['anio'=>$t+1,'dep'=>$d,'acum'=>$a,'libro'=>$l];}
        return $r;
    }
    public static function flujoNeto(float $p,float $s,int $n,float $ing,float $costo): array {
        $f=array_merge([-$p],array_fill(0,$n,$ing-$costo));$f[$n]+=$s;return $f;
    }
    public static function vidaEconomica(float $p,int $n,float $i,float $costos,float $caida): array {
        $filas=[];$min=INF;$mejor=null;
        for($k=1;$k<=$n;$k++){
            $vm=$p*pow(1-$caida,$k);$caue=$p*self::ap($i,$k)-$vm*self::af($i,$k)+$costos;
            $filas[]=['anio'=>$k,'valor_mercado'=>$vm,'caue'=>$caue];
            if($caue<$min){$min=$caue;$mejor=$k;}
        }
        return [$filas,$mejor];
    }
    public static function evaluar(array $alt,array $serv,array $cfg): array {
        $i = (float) ($cfg['tmar'] ?? 12) / 100;
        $p=(float)$alt['costo_inicial'];$s=(float)$alt['valor_salvamento'];$n=(int)$alt['vida_util'];
        if($n<1||$p<0||$s<0||$s>$p||$i<=-1)throw new \InvalidArgumentException('Alternativa inválida');
        $precioProyectado = (float) ($alt['precio_proyectado'] ?? $serv['precio']);
        $precioActual = (float) ($alt['precio_actual'] ?? 0);
        $precio = $precioProyectado - $precioActual;
        if ($precio < 0) {
            throw new \InvalidArgumentException('El precio actual supera el precio proyectado.');
        }
        $cv = (float) ($alt['costo_por_servicio'] ?? ((float) $serv['md'] + (float) $serv['mod']));
        $lav=(float)$alt['lavados_mes']*12;$ahorro=(float)($alt['ahorro_anual']??0);
        $ing=$lav*$precio+$ahorro;
        $costo=$lav*$cv+(float)$alt['energia_anual']+(float)$alt['mantenimiento_anual'];
        $deps=[];
        foreach(['lr'=>'Línea recta','sda'=>'Suma de dígitos','ddb'=>'Saldo decreciente doble'] as $clave=>$nombre){
            $d=self::depreciacion($clave,$p,$s,$n);
            $deps[$clave]=['nombre'=>$nombre,'dep'=>$d,'cuadro'=>self::cuadro($p,$d)];
        }
        $metodo=$cfg['metodo_dep']??'lr';if(!isset($deps[$metodo]))$metodo='lr';
        $flujo = self::flujoNeto($p, $s, $n, $ing, $costo);
        $filas = [];
        for ($anio = 1; $anio <= $n; $anio++) {
            $filas[] = [
                'anio' => $anio,
                'ingreso' => $ing,
                'costo' => $costo,
                'fne' => $ing - $costo,
                'salv' => $anio === $n ? $s : 0.0,
            ];
        }
        $beneficios = array_merge([0], array_fill(0, $n, $ing));
        $beneficios[$n] += $s;
        $costos = array_merge([$p], array_fill(0, $n, $costo));
        [$ve, $veAnio] = self::vidaEconomica($p, $n, $i, $costo, (float) ($alt['dep_mercado'] ?? 0.15));
        $costosFijos = (float) $alt['energia_anual'] + (float) $alt['mantenimiento_anual'];
        $vpnSinLavados = self::vpn($i, self::flujoNeto($p, $s, $n, $ahorro, $costosFijos));
        $aportePorLavadoMensual = 12 * ($precio - $cv) * self::pa($i, $n);
        $kFin = (float) ($cfg['tasa_financiamiento'] ?? $cfg['tmar'] ?? 12) / 100;

        return [
            'tasa_financiamiento' => $kFin, 'alt' => $alt, 'serv' => $serv, 'i' => $i, 'n' => $n,
            'precio_unitario' => $precio, 'precio_proyectado' => $precioProyectado, 'precio_actual' => $precioActual,
            'ahorro' => $ahorro, 'equilibrio_lavados' => $aportePorLavadoMensual <= 0 ? null : max(0, -$vpnSinLavados / $aportePorLavadoMensual),
            'ingreso' => $ing, 'costo' => $costo, 'cv_unit' => $cv, 'lavados_anio' => $lav,
            'deps' => $deps, 'metodo' => $metodo, 'flujo' => $flujo, 'filas' => $filas,
            'indicadores' => [
                'vpn' => self::vpn($i, $flujo), 'tir' => self::tir($flujo), 'caue' => self::caue($i, $flujo),
                'bc' => self::bc($i, $beneficios, $costos), 'tirv' => self::tirv($flujo, $i, $kFin),
            ],
            'vida_eco' => $ve, 'vida_eco_anio' => $veAnio,
        ];
    }
    private static function gcd(int $a,int $b): int {while($b!==0){[$a,$b]=[$b,$a%$b];}return $a;}

    /* ───── TIR incremental (E6) ─────
     * Cuando se comparan ≥2 alternativas mutuamente excluyentes:
     * 1. Ordenar por inversión de menor a mayor
     * 2. Calcular flujo incremental (B – A)
     * 3. Obtener TIR del flujo incremental
     * 4. Si TIR_incr > TMAR, se elige la mayor inversión; si no, la menor
     * Se repite de forma iterativa para N alternativas.
     */
    public static function tirIncremental(array $evals, float $tmar): array {
        if (count($evals) < 2) return ['pares' => [], 'ganador' => $evals[0] ?? null, 'mensaje' => 'Se necesitan al menos 2 alternativas'];
        // Ordenar por costo inicial ascendente
        usort($evals, fn($a, $b) => (float)$a['alt']['costo_inicial'] <=> (float)$b['alt']['costo_inicial']);
        $i = $tmar / 100;
        $pares = [];
        $actual = $evals[0]; // La de menor inversión es la base
        for ($k = 1; $k < count($evals); $k++) {
            $retador = $evals[$k];
            // Igualar horizontes al MCM
            $nA = $actual['n']; $nB = $retador['n'];
            $mcm = (int)($nA * $nB / self::gcd($nA, $nB));
            if ($mcm > 300) { $pares[] = ['a' => $actual['alt']['nombre'] ?? '', 'b' => $retador['alt']['nombre'] ?? '', 'error' => 'Horizonte > 300 años']; continue; }
            // Expandir flujos al MCM
            $fA = array_fill(0, $mcm + 1, 0.0);
            $fB = array_fill(0, $mcm + 1, 0.0);
            for ($c = 0; $c < $mcm / $nA; $c++) for ($j = 0; $j <= $nA; $j++) $fA[$c * $nA + $j] += $actual['flujo'][$j];
            for ($c = 0; $c < $mcm / $nB; $c++) for ($j = 0; $j <= $nB; $j++) $fB[$c * $nB + $j] += $retador['flujo'][$j];
            // Flujo incremental: retador (mayor inversión) – actual (menor inversión)
            $fIncr = [];
            for ($j = 0; $j <= $mcm; $j++) $fIncr[$j] = $fB[$j] - $fA[$j];
            $tirIncr = self::tir($fIncr);
            $vpnIncr = self::vpn($i, $fIncr);
            $elegir = ($tirIncr === null ? $vpnIncr > 0 : $tirIncr > $i) ? $retador : $actual;
            $pares[] = [
                'a' => $actual['alt']['nombre'] ?? '', 'inv_a' => (float)$actual['alt']['costo_inicial'],
                'b' => $retador['alt']['nombre'] ?? '', 'inv_b' => (float)$retador['alt']['costo_inicial'],
                'horizonte' => $mcm,
                'flujos_incrementales' => $fIncr,
                'tir_incremental' => $tirIncr,
                'vpn_incremental' => $vpnIncr,
                'tmar' => $tmar,
                'decision' => $elegir['alt']['nombre'] ?? '',
                'justificacion' => $tirIncr===null ? 'TIR indefinida. VAN incremental a la TMAR: '.number_format($vpnIncr,2).($vpnIncr>0?' justifica la inversión adicional.':' no justifica la inversión adicional.') : (($tirIncr !== null && $tirIncr > $i)
                    ? "TIR incremental (" . number_format($tirIncr * 100, 2) . "%) > TMAR ({$tmar}%): se elige la mayor inversión"
                    : "TIR incremental " . ($tirIncr !== null ? "(" . number_format($tirIncr * 100, 2) . "%)" : "(indefinida)") . " ≤ TMAR ({$tmar}%): se conserva la menor inversión")
            ];
            $actual = $elegir; // El ganador de esta ronda se enfrenta al siguiente
        }
        return ['pares' => $pares, 'ganador' => $actual];
    }

    public static function comparar(array $evals): ?array {
        if(!count($evals))return null;
        $h=1;
        foreach ($evals as $e) {
            $n = $e['n'];
            $h = intdiv($h, self::gcd($h, $n)) * $n;
            if ($h > 300) {
                throw new \InvalidArgumentException('Las vidas útiles requieren un horizonte común superior a 300 años. Puedes consultar los indicadores individuales.');
            }
        }
        foreach($evals as &$e){
            $ciclo = $e['flujo'];
            $n = $e['n'];
            $f = array_fill(0, $h + 1, 0.0);
            for ($k = 0; $k < $h / $n; $k++) {
                for ($j = 0; $j <= $n; $j++) {
                    $f[$k * $n + $j] += $ciclo[$j];
                }
            }
            $e['vpn_hc'] = self::vpn($e['i'], $f);
        }unset($e);
        usort($evals,fn($a,$b)=>$b['vpn_hc']<=>$a['vpn_hc']);
        $mejorVPN=$evals[0];$mejorCAUE=$evals;
        usort($mejorCAUE,fn($a,$b)=>$b['indicadores']['caue']<=>$a['indicadores']['caue']);
        // TIR incremental
        $tirIncr = count($evals) >= 2 ? self::tirIncremental($evals, (float)($evals[0]['i'] * 100)) : null;
        return ['horizonte'=>$h,'mejor_vpn'=>$mejorVPN,'mejor_caue'=>$mejorCAUE[0],
            'viables'=>array_values(array_filter($evals,fn($e)=>$e['vpn_hc']>0)),
            'ganador'=>$mejorVPN['vpn_hc']>0?$mejorVPN:null,'evals'=>$evals,
            'tir_incremental'=>$tirIncr];
    }
}
