<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\Escenario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EscenarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculos_y_ventanas_con_datos_del_periodo(): void
    {
        $this->withoutExceptionHandling();
        $this->seed();
        $this->actingAs(User::create(['name'=>'Prueba','email'=>'prueba@example.test','password'=>'prueba-temporal','role_id'=>1]));
        $asientos=DB::table('asientos')->count();
        foreach(Escenario::PAGINAS as $pagina) {
            $this->get(route($pagina))->assertOk()->assertSee('Ingresar datos de cálculo');
            $datos=['cargo'=>'1101','abono'=>DB::table('cuentas')->where('codigo','!=','1101')->value('codigo'),'importe'=>10,'tipo'=>'normal','base'=>'promedio','metodo'=>'lr'];
            foreach(Escenario::grupos($pagina) as $grupo=>[$titulo,$campos,$filas]) {
                foreach($filas as $fila) $datos[$grupo][$fila['id'] ?? 0]=array_intersect_key($fila,$campos);
            }
            if (isset($datos['alternativas'][1])) $datos['alternativas'][1]['ahorro_anual']=125;
            $respuesta=$this->post(route('escenario',$pagina),$datos);
            $respuesta->assertOk()->assertSee('proceso-calculo')->assertSee('resultado-simulado');
            if ($pagina==='evaluacion') $respuesta->assertSee('15.98');
            self::assertEquals(25,DB::table('alternativas')->where('id',1)->value('ahorro_anual'));
            self::assertSame($asientos,DB::table('asientos')->count());
        }
        $this->get(route('valor.tiempo',['capital'=>200,'tasa'=>10,'periodos'=>2]))->assertOk()->assertSee('242.00');
        $this->get(route('catalogo',['modulo'=>'ventas','calcular_venta'=>1,'unidades'=>3,'precio'=>5.25]))->assertOk()->assertSee('15.75');
        foreach(['reportes.pdf','reportes.excel','manual','empresa','fuentes','historial','usuarios.index'] as $pagina) $this->get(route($pagina))->assertOk();
    }

    public function test_verificacion_y_ejercicios_del_curso(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name'=>'Control','email'=>'control@example.test','password'=>'temporal','role_id'=>1]));
        $respuesta=$this->get(route('valor.tiempo',['capital'=>100000,'tasa'=>11,'periodos'=>5,'monto_prestamo'=>180000,'tasa_prestamo'=>10,'monto_bonos'=>120000,'tasa_bonos'=>12,'monto_propio'=>300000,'tasa_propio'=>18]));
        $respuesta->assertOk()->assertSee('14.40');
        $tabla=$respuesta->viewData('amortizacion');
        self::assertEqualsWithDelta(100000,array_sum(array_column($tabla,3)),0.01);
        self::assertEquals(0,$tabla[4][5]);
        self::assertEqualsWithDelta(100,\App\Services\FinanzasService::coefSensibilidad(-.10,-.11,.10),0.0001);
        $this->get(route('evaluacion'))->assertSee('TIR por interpolación');
        $this->post(route('verificacion.guardar'),['alt_id'=>1,'vpn'=>-236.36,'notas'=>['vpn'=>'Control por redondeo']])->assertRedirect();
        $this->get(route('verificacion'))->assertSee('Control por redondeo')->assertSee('Coincide');
        DB::table('alternativas')->where('id',1)->update(['ahorro_anual'=>125]);
        $this->get(route('verificacion'))->assertSee('Los datos cambiaron');
        $reemplazos=$this->get(route('reemplazo'))->assertOk()->viewData('resultados');
        self::assertCount(2,$reemplazos[0]['retadores']);
        self::assertCount(0,$reemplazos[1]['retadores']);
    }

    public function test_entrada_invalida_rechazada(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name'=>'Visita','email'=>'visita@example.test','password'=>'temporal','role_id'=>2]));
        $this->postJson(route('escenario','evaluacion'),['tasas'=>[['tmar'=>-1,'isr'=>30]]])->assertUnprocessable();
        $this->post(route('escenario','usuarios.index'))->assertNotFound();
    }
}
