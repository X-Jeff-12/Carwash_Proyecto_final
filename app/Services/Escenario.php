<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Escenario
{
    public const FINANZAS = ['evaluacion','comparar','sensibilidad','verificacion','reemplazo'];
    public const LIBROS = ['diario','mayor','balanza','hoja','estados','caja','dashboard','reportes'];
    public const PAGINAS = [...self::FINANZAS,...self::LIBROS,'activos.depreciacion','diagnostico','costos'];

    // Cada grupo define las mismas entradas para el formulario y su validación.
    public static function grupos(string $pagina): array
    {
        $grupos = [];
        $cfg = ContabilidadService::cfg();
        if (in_array($pagina,self::FINANZAS,true)) {
            $grupos['tasas'] = ['Tasas', ['tmar'=>'TMAR (%)','isr'=>'Impuesto (%)'], [$cfg]];
            $campos = ['costo_inicial'=>'Inversión ($)','valor_salvamento'=>'Salvamento ($)','vida_util'=>'Vida útil (años)','lavados_mes'=>'Lavados adicionales por mes','energia_anual'=>'Energía anual ($)','mantenimiento_anual'=>'Mantenimiento anual ($)','ahorro_anual'=>'Ahorro anual ($)','dep_mercado'=>'Caída anual de valor (0 a 1)'];
            $grupos['alternativas'] = ['Alternativas',$campos,self::registros('alternativas')];
            $grupos['servicios'] = ['Precio del servicio',['precio'=>'Precio por lavado ($)'],self::registros('servicios')];
        }
        if (in_array($pagina,['reemplazo','activos.depreciacion'],true)) {
            $campos=['costo'=>'Costo de adquisición ($)','valor_salvamento'=>'Salvamento ($)','vida_util'=>'Vida útil (años)'];
            if ($pagina==='reemplazo') $campos=['valor_mercado'=>'Valor actual de mercado ($)','vida_restante'=>'Vida restante (años)','cao_anual'=>'Operación anual ($)','valor_salvamento'=>'Salvamento ($)'];
            $activos=self::registros('activos');
            foreach ($activos as &$a) {
                $a['valor_mercado'] ??= round($a['costo'] * .85 ** $a['vida_util'],2);
                $a['vida_restante'] ??= $a['vida_util'];
            }
            $grupos['activos']=['Equipos',$campos,$activos];
        }
        if (in_array($pagina,['costos','diagnostico'],true)) {
            $grupos['volumen']=['Volumen del período',['dias_trabajo'=>'Días trabajados','veh_dia_promedio'=>'Vehículos diarios','ingreso_bruto_estimado'=>'Ingreso estimado ($)'],[$cfg]];
            $grupos['servicios']=['Servicios',['precio'=>'Precio ($)','lavados_mes'=>'Cantidad mensual','peso'=>'Peso de distribución'],self::registros('servicios')];
        }
        return $grupos;
    }

    private static function registros(string $tabla): array
    {
        return DB::table($tabla)->orderBy('id')->get()->map(fn($fila)=>(array)$fila)->all();
    }

    public static function aplicar(string $pagina, \Illuminate\Http\Request $request): void
    {
        foreach (self::grupos($pagina) as $grupo=>[$titulo,$campos,$filas]) {
            foreach ($filas as $fila) {
                $id=$fila['id'] ?? 0;
                $prefijo="$grupo.$id";
                $reglas=[];
                foreach ($campos as $campo=>$etiqueta) {
                    $regla=match($campo) {
                        'vida_util','vida_restante'=>'integer|min:1|max:50',
                        'isr','tmar'=>'numeric|min:0|max:100',
                        'dep_mercado'=>'numeric|min:0|max:1',
                        'dias_trabajo'=>'integer|min:0|max:31',
                        default=>'numeric|min:0|max:1000000000',
                    };
                    $reglas["$prefijo.$campo"]="required|$regla";
                }
                $request->validate($reglas,[],array_combine(array_keys($reglas),array_values($campos)));
                $valores=array_intersect_key($request->input($prefijo),$campos);
                $costo=$valores['costo_inicial'] ?? $valores['costo'] ?? null;
                if ($costo!==null && $valores['valor_salvamento']>$costo) {
                    throw ValidationException::withMessages(["$prefijo.valor_salvamento"=>'El salvamento supera el costo de '.$fila['nombre'].'.']);
                }
                if ($id) DB::table($grupo)->where('id',$id)->update($valores);
                else foreach ($valores as $k=>$v) DB::table('config')->where('k',$k)->update(['v'=>(string)$v]);
            }
        }
        if (in_array($pagina,self::FINANZAS,true)) {
            $v=$request->validate(['metodo'=>'required|in:lr,sda,ddb']);
            DB::table('config')->where('k','metodo_dep')->update(['v'=>$v['metodo']]);
        }
        if ($pagina==='costos') {
            $v=$request->validate(['base'=>'required|in:promedio,conteo']);
            DB::table('config')->where('k','base_volumen')->update(['v'=>$v['base']]);
        }
        if (in_array($pagina,self::LIBROS,true)) {
            $v=$request->validate(['cargo'=>'required|exists:cuentas,codigo','abono'=>'required|different:cargo|exists:cuentas,codigo','importe'=>'required|numeric|min:0.01|max:999999999','tipo'=>'required|in:normal,ajuste']);
            ContabilidadService::asiento(ContabilidadService::cfg()['periodo_fin'],'Movimiento de simulación',$v['tipo'],'supuesto',null,[
                ['cuenta'=>$v['cargo'],'debe'=>$v['importe'],'haber'=>0],
                ['cuenta'=>$v['abono'],'haber'=>$v['importe'],'debe'=>0],
            ]);
        }
    }
}
