<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\FinanzasService as F;
class FinanzasServiceTest extends TestCase {
 public function test_valor_presente():void{$this->assertEqualsWithDelta(0,F::vpn(.10,[-100,110]),1e-8);}
 public function test_tir_simple():void{$this->assertEqualsWithDelta(.10,F::tir([-100,110]),1e-7);}
 public function test_depreciacion_linea_recta():void{$this->assertEquals([20.,20.,20.,20.,20.],F::depreciacion('lr',100,0,5));}
 public function test_depreciacion_de_tres_metodos_llega_al_salvamento():void{
  foreach(['lr','sda','ddb'] as $metodo){$d=F::depreciacion($metodo,500,50,5);$this->assertEqualsWithDelta(450,array_sum($d),1e-6);}
 }
 public function test_flujo_neto_con_salvamento():void{$this->assertEquals([-100.,20.,20.,30.],F::flujoNeto(100,10,3,50,30));}
 public function test_equivalencia_anual():void{$this->assertEqualsWithDelta(F::vpn(.1,[-100,50,50])*F::ap(.1,2),F::caue(.1,[-100,50,50]),1e-7);}

 /* ── Factores de equivalencia (tablas de interés compuesto, i=10 %, n=5) ── */
 public function test_factores_de_equivalencia_contra_tablas():void{
  $this->assertEqualsWithDelta(0.62092,F::pf(.10,5),1e-5);
  $this->assertEqualsWithDelta(1.61051,F::fp(.10,5),1e-5);
  $this->assertEqualsWithDelta(3.79079,F::pa(.10,5),1e-5);
  $this->assertEqualsWithDelta(0.26380,F::ap(.10,5),1e-5);
  $this->assertEqualsWithDelta(6.10510,F::fa(.10,5),1e-5);
  $this->assertEqualsWithDelta(0.16380,F::af(.10,5),1e-5);
 }
 public function test_factores_con_tasa_cero():void{
  $this->assertEqualsWithDelta(5,F::pa(0,5),1e-9);$this->assertEqualsWithDelta(.2,F::ap(0,5),1e-9);
  $this->assertEqualsWithDelta(5,F::fa(0,5),1e-9);$this->assertEqualsWithDelta(.2,F::af(0,5),1e-9);
 }
 public function test_tir_sin_cambio_de_signo_no_existe():void{$this->assertNull(F::tir([100,200]));$this->assertNull(F::tir([-100,-200]));$this->assertNull(F::tir([]));}
 public function test_depreciacion_suma_de_digitos_y_saldo_decreciente():void{
  $this->assertEqualsWithDelta(0,array_sum(array_map(fn($a,$b)=>$a-$b,F::depreciacion('sda',500,50,5),[150,120,90,60,30])),1e-9);
  $ddb=F::depreciacion('ddb',500,50,5);
  $this->assertEqualsWithDelta(200,$ddb[0],1e-9);$this->assertEqualsWithDelta(120,$ddb[1],1e-9);$this->assertEqualsWithDelta(72,$ddb[2],1e-9);
 }
 public function test_depreciacion_invalida_lanza_excepcion():void{$this->expectException(\InvalidArgumentException::class);F::depreciacion('lr',100,200,5);}
 public function test_evaluacion_calcula_un_flujo_independiente_de_la_depreciacion():void{
  $alternativa = ['costo_inicial'=>1000,'valor_salvamento'=>100,'vida_util'=>3,'lavados_mes'=>10,
   'energia_anual'=>0,'mantenimiento_anual'=>20,'ahorro_anual'=>0,'dep_mercado'=>.15];
  $servicio = ['precio'=>5,'md'=>2,'mod'=>2];
  $recta = F::evaluar($alternativa,$servicio,['tmar'=>12,'metodo_dep'=>'lr']);
  $acelerada = F::evaluar($alternativa,$servicio,['tmar'=>12,'metodo_dep'=>'sda']);
  $this->assertSame([-1000.0,100.0,100.0,200.0],$recta['flujo']);
  $this->assertSame($recta['indicadores'],$acelerada['indicadores']);
  $this->assertNotSame($recta['deps']['lr']['dep'],$acelerada['deps']['sda']['dep']);
 }

 /* ── TIRV (material semana 11: empresa minera, TIO 15 %, k 12 % => 25.41 %) ── */
 public function test_tirv_empresa_minera():void{$this->assertEqualsWithDelta(25.41,F::tirv([-500000,800000,-300000,400000],.15,.12)*100,0.01);}
 public function test_tirv_casos_limite():void{
  $this->assertNull(F::tirv([0,50,50],.10));$this->assertNull(F::tirv([-100],.10));$this->assertEqualsWithDelta(-1.0,F::tirv([-100,0,0],.10),1e-9);
 }

 /* ── Sensibilidad: S = (ΔTIR/TIR)/(ΔX/X) × 100 ── */
 public function test_coeficiente_de_sensibilidad():void{
  $this->assertEqualsWithDelta(-100,F::coefSensibilidad(0.10,0.09,0.10),1e-9);
  $this->assertNull(F::coefSensibilidad(null,0.09,0.10));$this->assertNull(F::coefSensibilidad(0.0,0.09,0.10));
 }

 /* ── Defensor vs. retador: CAUE = P(A/P) − VS(A/F) + CAO ── */
 public function test_caue_reemplazo():void{
  $this->assertEqualsWithDelta(10000*F::ap(.10,5)-2000*F::af(.10,5)+3000,F::caueReemplazo(10000,2000,5,3000,.10),1e-9);
 }
 public function test_reemplazo_elige_menor_caue():void{
  $r=F::analizarReemplazo(['nombre'=>'Vieja','valor_mercado'=>2000,'valor_salvamento'=>0,'vida_restante'=>3,'cao'=>1500],
   [['nombre'=>'Nueva','costo_inicial'=>5000,'valor_salvamento'=>500,'vida_util'=>8,'cao'=>300]],.10);
  $cd=2000*F::ap(.1,3)+1500;$cr=5000*F::ap(.1,8)-500*F::af(.1,8)+300;
  $this->assertSame($cr<$cd?'Nueva':'Vieja',$r['decision']);
 }
 public function test_reemplazo_con_vida_cero_lanza_excepcion_clara():void{$this->expectException(\InvalidArgumentException::class);F::caueReemplazo(1000,0,0,100,.10);}

 /* ── Horizonte común: mcm(3,5)=15 y VPN con reposición ── */
 public function test_horizonte_comun_mcm():void{
  $mk=fn($n,$p)=>F::evaluar(['costo_inicial'=>$p,'valor_salvamento'=>0,'vida_util'=>$n,'lavados_mes'=>10,'energia_anual'=>0,'mantenimiento_anual'=>0,'ahorro_anual'=>0,'dep_mercado'=>.15],['precio'=>10,'md'=>1,'mod'=>1],['tmar'=>12,'metodo_dep'=>'lr']);
  $c=F::comparar([$mk(3,100),$mk(5,150)]);
  $this->assertSame(15,$c['horizonte']);
 }
}
