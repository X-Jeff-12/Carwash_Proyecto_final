<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class VerificacionManual extends Model {
    protected $table = 'verificacion_manual';
    public $timestamps = false;
    protected $fillable = ['alt_id', 'indicador', 'valor', 'nota', 'parametros'];

    protected $casts = ['parametros'=>'array'];

    public static function parametros(array $e): array
    {
        $datos=[];
        foreach(['costo_inicial','valor_salvamento','vida_util','lavados_mes','energia_anual','mantenimiento_anual','ahorro_anual'] as $campo) $datos[$campo]=(float)$e['alt'][$campo];
        return $datos+['tmar'=>$e['i'],'metodo'=>$e['metodo'],'precio'=>(float)$e['serv']['precio'],'costo_variable'=>$e['cv_unit']];
    }

    public const COLUMNAS=['Indicador','Aplicación','Manual','Diferencia (manual − aplicación)','Tolerancia','Estado','Explicación'];
    public static function filas(array $e, $registros): array
    {
        $filas=[];
        $parametrosActuales = self::parametros($e);
        foreach(['vpn'=>'VPN ($)','tir'=>'TIR (%) · diferencia en puntos porcentuales','caue'=>'Equivalente anual ($)','bc'=>'B/C'] as $k=>$nombre){
            $registro=$registros->get($k);
            $factor=$k==='tir'?100:1;
            $app=$e['indicadores'][$k]===null?null:$e['indicadores'][$k]*$factor;
            $manual=$registro?$registro->valor*$factor:null;
            $delta=$manual!==null && $app!==null?$manual-$app:null;
            $parametros = $registro?->parametros;
            if (isset($parametros['impuesto']) && (float) $parametros['impuesto'] === 0.0) {
                unset($parametros['impuesto']);
            }
            $estado=match(true){
                !$registro=>'Pendiente',
                $parametros===null=>'Verificación anterior sin parámetros',
                $parametros!=$parametrosActuales=>'Los datos cambiaron desde la verificación',
                $delta===null=>'Sin resultado comparable',
                abs($delta)<=0.01000000001=>'Coincide',
                default=>'Diferencia',
            };
            $filas[]=[$nombre,$app,$manual,$delta,0.01,$estado,$registro->nota??''];
        }
        return $filas;
    }
    public function alternativa() { return $this->belongsTo(Alternativa::class, 'alt_id'); }
}
