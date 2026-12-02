<?php
namespace Tests\Feature;

use App\Models\DecisionInversion;
use App\Models\User;
use App\Models\VerificacionManual;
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
        $ejemplo = DecisionInversion::vigentes()->orderBy('id')->firstOrFail()->alternativas()->orderBy('id')->firstOrFail();
        foreach(Escenario::PAGINAS as $pagina) {
            $vista = $this->get(route($pagina))->assertOk()
                ->assertDontSee('Simular escenario')->assertDontSee('Restablecer datos');
            if ($pagina === 'dashboard') {
                $vista->assertDontSee('Ver proceso matemático');
            } else {
                $vista->assertSee('Ver proceso matemático');
            }
            $datos=['cargo'=>'1101','abono'=>DB::table('cuentas')->where('codigo','!=','1101')->value('codigo'),'importe'=>10,'tipo'=>'normal','base'=>'promedio','metodo'=>'lr'];
            $datos += $this->datosEscenario($pagina);
            if (isset($datos['alternativas'][$ejemplo->id])) $datos['alternativas'][$ejemplo->id]['lavados_mes'] = '8';
            $respuesta=$this->post(route('escenario',$pagina),$datos);
            $respuesta->assertOk()->assertSee('proceso-calculo')->assertSee('resultado-simulado');
            if ($pagina==='evaluacion') $respuesta->assertSee('225.71');
            self::assertEquals(16, $ejemplo->fresh()->lavados_mes);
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
        $ejemplo = DecisionInversion::vigentes()->orderBy('id')->firstOrFail()->alternativas()->orderBy('id')->firstOrFail();
        $this->post(route('verificacion.guardar'),['alt_id'=>$ejemplo->id,'vpn'=>1417.71,'notas'=>['vpn'=>'Control por redondeo']])->assertRedirect();
        $this->get(route('verificacion'))->assertSee('Control por redondeo')->assertSee('Coincide');
        $ejemplo->update(['ahorro_anual' => 125]);
        $this->get(route('verificacion'))->assertSee('Los datos cambiaron');
        $reemplazos=$this->get(route('reemplazo'))->assertOk()->viewData('resultados');
        self::assertCount(2,$reemplazos[0]['retadores']);
        self::assertCount(0,$reemplazos[1]['retadores']);
    }

    public function test_escenario_usa_la_decision_elegida_y_omite_los_borradores(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create());
        $original = DecisionInversion::vigentes()->orderBy('id')->firstOrFail();
        $otra = $original->replicate(['clave_ejemplo'])->fill(['nombre' => 'Compra en otra sucursal', 'tmar' => 8]);
        $otra->save();
        $alternativaOriginal = $original->alternativas()->firstOrFail();
        $retador = $otra->alternativas()->save($alternativaOriginal->replicate()->fill(['nombre' => 'Retador de la sucursal']));
        $borrador = $otra->alternativas()->save($alternativaOriginal->replicate()->fill([
            'nombre' => 'Alternativa sin servicio', 'servicio_id' => null,
        ]));
        $params = ['decision' => $otra->id];

        $this->get(route('evaluacion', $params))->assertOk()
            ->assertSee('Ver proceso matemático')
            ->assertSee($retador->nombre)
            ->assertDontSee('alternativas['.$borrador->id.'][ahorro_anual]')
            ->assertDontSee($alternativaOriginal->nombre);

        $datos = ['metodo' => 'sda'] + $this->datosEscenario('evaluacion', $otra);
        $datos['tasas'][0] = ['tmar' => 16, 'isr' => 100];
        $datos['alternativas'][$retador->id]['ahorro_anual'] = 375.50;
        $this->post(route('escenario', ['pagina' => 'evaluacion'] + $params), $datos)
            ->assertOk()->assertSee('TMAR 16.00%')->assertSee('375.50')->assertSee($retador->nombre)
            ->assertDontSee($alternativaOriginal->nombre);
        self::assertSame((float) $original->tmar, (float) $original->fresh()->tmar);
        self::assertSame(8.0, (float) $otra->fresh()->tmar);
        self::assertSame(0.0, (float) $otra->fresh()->isr);
        self::assertSame((float) $retador->ahorro_anual, (float) $retador->fresh()->ahorro_anual);
    }

    public function test_asiento_simulado_usa_el_periodo_seleccionado_y_se_revierte(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create());
        $params = ['desde' => '2026-11-01', 'hasta' => '2026-11-30'];
        $datos = ['cargo' => '1101', 'abono' => '4101', 'importe' => '137.49', 'tipo' => 'normal'];
        $this->post(route('escenario', ['pagina' => 'diario'] + $params), $datos)
            ->assertOk()->assertSee('2026-11-30 · Movimiento de simulación')->assertSee('137.49')
            ->assertDontSee('Borrar asiento');
        $this->assertDatabaseMissing('asientos', ['descripcion' => 'Movimiento de simulación']);
        $this->get(route('diario', $params))->assertOk()->assertDontSee('Movimiento de simulación');
    }

    public function test_omite_isr_historico_en_calculos_y_conserva_verificaciones(): void
    {
        $this->seed();
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $decision = DecisionInversion::vigentes()->orderBy('id')->firstOrFail();
        $ejemplo = $decision->alternativas()->orderBy('id')->firstOrFail();
        DB::table('decisiones_inversion')->where('id', $decision->id)->update(['isr' => 30]);
        DB::table('config')->updateOrInsert(['k' => 'isr'], ['v' => '30']);

        $evals = $this->get(route('evaluacion'))->assertOk()
            ->assertSee('1,417.71')->assertDontSee('Después de impuesto')->assertDontSee('ISR')->viewData('evals');
        $this->get(route('empresa'))->assertOk()->assertDontSee('name="isr"', false);
        $this->get(route('decisiones.crear'))->assertOk()->assertDontSee('name="isr"', false);
        $this->get(route('estados'))->assertOk()->assertSee('522.58')->assertSee('Impuesto municipal');
        $this->get(route('diario'))->assertOk()->assertDontSee('Impuesto sobre la renta');
        $this->postJson(route('escenario', 'diario'), ['cargo' => '7101', 'abono' => '1101', 'importe' => 10, 'tipo' => 'normal'])
            ->assertUnprocessable()->assertJsonValidationErrors('lineas');
        $prestamo = $this->get(route('valor.tiempo', ['capital' => 100, 'periodos' => 1, 'tasa' => 10, 'flujo_proyecto' => 200, 'impuesto' => 30]))
            ->assertOk()->assertDontSee('Escudo fiscal')->viewData('amortizacion');
        self::assertEqualsWithDelta(90, $prestamo[0][6], 0.001);

        $parametros = VerificacionManual::parametros($evals[0]);
        VerificacionManual::create(['alt_id' => $ejemplo->id, 'indicador' => 'vpn', 'valor' => 1417.71, 'nota' => 'Control anterior sin cargo', 'parametros' => $parametros + ['impuesto' => 0]]);
        VerificacionManual::create(['alt_id' => $ejemplo->id, 'indicador' => 'caue', 'valor' => -70, 'nota' => 'Control anterior con cargo', 'parametros' => $parametros + ['impuesto' => 0.30]]);
        $this->get(route('verificacion'))->assertOk()->assertSee('Coincide')->assertSee('Los datos cambiaron');
        $this->assertDatabaseHas('verificacion_manual', ['alt_id' => $ejemplo->id, 'nota' => 'Control anterior con cargo']);
    }

    public function test_entrada_invalida_rechazada(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name'=>'Visita','email'=>'visita@example.test','password'=>'temporal','role_id'=>2]));
        $this->postJson(route('escenario','evaluacion'),['tasas'=>[['tmar'=>-1]]])->assertUnprocessable();
        $this->post(route('escenario','usuarios.index'))->assertNotFound();
    }

    private function datosEscenario(string $pagina, ?DecisionInversion $decision = null): array
    {
        $datos = [];
        foreach (Escenario::grupos($pagina, $decision) as $grupo => [$titulo, $campos, $filas]) {
            foreach ($filas as $fila) {
                foreach ($campos as $campo => $etiqueta) {
                    $valor = $fila[$campo] ?? null;
                    $datos[$grupo][$fila['id'] ?? 0][$campo] = $valor === null && in_array($campo, \App\Models\Alternativa::DATOS_OPCIONALES, true)
                        ? '' : number_format((float) $valor, Escenario::esEntero($campo) ? 0 : 2, '.', '');
                }
            }
        }
        return $datos;
    }
}
