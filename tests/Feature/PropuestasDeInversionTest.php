<?php

namespace Tests\Feature;

use App\Http\Controllers\InversionController;
use App\Models\Alternativa;
use App\Models\DecisionInversion;
use App\Models\User;
use App\Services\Escenario;
use Database\Seeders\PropuestasCarWash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PropuestasDeInversionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::factory()->create(['role_id' => 1]));
    }

    public function test_instala_los_dos_ejemplos_una_vez_y_archiva_el_anterior(): void
    {
        $anterior = DecisionInversion::where('archivada', true)->firstOrFail();
        $extra = DecisionInversion::create(DecisionInversion::supuestosPorDefecto() + ['nombre' => 'Propuesta del usuario']);
        $this->seed(PropuestasCarWash::class);
        $this->assertSame(3, DecisionInversion::vigentes()->count());
        $this->assertSame(2, $anterior->alternativas()->count());
        $this->assertFalse((bool) $extra->fresh()->archivada);

        $this->get(route('decisiones.index'))->assertOk()->assertSee('Ampliar la capacidad de lavado de sedanes')
            ->assertSee('Incorporar el servicio de pasteado a máquina')->assertDontSee($anterior->nombre);
        $this->get(route('evaluacion', ['decision' => $anterior->id]))->assertNotFound();
        $this->get(route('estados'))->assertOk()->assertSee('522.58');
        foreach (['capacidad-sedanes' => [1417.71, 1078.59], 'pasteado-maquina' => [182.87, 95.79]] as $clave => $vpns) {
            $decision = DecisionInversion::where('clave_ejemplo', $clave)->firstOrFail();
            $evals = InversionController::calculos($decision)['evals'];
            $this->assertCount(2, $evals);
            foreach ($evals as $k => $eval) {
                $this->assertEqualsWithDelta($vpns[$k], $eval['indicadores']['vpn'], 0.005);
                $this->assertNotEmpty($eval['fuentes'][0]->url);
            }
        }
    }

    public function test_simulacion_usa_costos_variables_y_conserva_los_datos_guardados(): void
    {
        $decision = DecisionInversion::where('clave_ejemplo', 'pasteado-maquina')->firstOrFail();
        $params = ['decision' => $decision->id];
        $this->get(route('evaluacion', $params))->assertOk()->assertSee('Ingreso adicional $4.50 por servicio')
            ->assertSee('Costo variable $2.50 por servicio')->assertSee('182.87');

        $datos = ['metodo' => 'lr'];
        foreach (Escenario::grupos('comparar', $decision) as $grupo => [$titulo, $campos, $filas]) {
            foreach ($filas as $fila) {
                foreach ($campos as $campo => $etiqueta) {
                    $datos[$grupo][$fila['id'] ?? 0][$campo] = $fila[$campo] === null
                        ? '' : number_format((float) $fila[$campo], Escenario::esEntero($campo) ? 0 : 2, '.', '');
                }
                if ($grupo === 'alternativas') {
                    $datos[$grupo][$fila['id']]['lavados_mes'] = 4;
                }
            }
        }
        $this->post(route('escenario', ['pagina' => 'comparar'] + $params), $datos)
            ->assertOk()->assertSee('Resultado guardado y simulado')->assertSee('182.87')->assertSee('67.58')
            ->assertSee('-19.50')->assertSee('145.00')->assertSee('160.00');
        $this->assertEquals([6, 6], $decision->alternativas()->orderBy('id')->pluck('lavados_mes')->all());
    }

    public function test_formulario_guarda_el_precio_y_vincula_una_fuente_al_campo(): void
    {
        $decision = DecisionInversion::where('clave_ejemplo', 'pasteado-maquina')->firstOrFail();
        $alt = $decision->alternativas()->orderBy('id')->firstOrFail();
        $params = ['modulo' => 'alternativas', 'decision' => $decision->id];
        $this->get(route('catalogo', $params + ['editar' => $alt->id]))
            ->assertOk()->assertSee('Precios y costos de operación')->assertSee('Ficha del fabricante')
            ->assertSee('Publicación en Vidrí')->assertSee('67.95');

        $datos = [
            'id' => $alt->id, 'nombre' => $alt->nombre, 'vida_util' => 3, 'servicio_id' => $alt->servicio_id,
            'costo_inicial' => 110, 'lavados_mes' => 6, 'precio_proyectado' => 7, 'precio_actual' => 1.50,
            'costo_por_servicio' => 2.50, 'mantenimiento_anual' => 25,
            'cotizacion' => [
                'campo' => 'costo_inicial', 'referencia' => 'Cotización de prueba',
                'url' => 'https://example.test/equipo', 'importe' => '75.00', 'fecha' => '2026-12-02',
            ],
        ];
        $this->post(route('catalogo.guardar', $params), $datos)->assertSessionHas('ok');
        $this->assertDatabaseHas('alternativas', ['id' => $alt->id, 'precio_proyectado' => 7, 'mantenimiento_anual' => 25]);
        DB::table('servicios')->where('id', $alt->servicio_id)->update(['precio' => 3]);
        $eval = InversionController::calculos($decision)['evals'][0];
        $this->assertSame(5.50, $eval['precio_unitario']);
        $this->assertSame(396.0, $eval['ingreso']);
        $this->assertCount(2, collect($eval['fuentes'])->where('campo', 'costo_inicial'));
        $this->get(route('evaluacion', ['decision' => $decision->id]))->assertOk()
            ->assertSee('https://example.test/equipo')->assertSee('75.00');
        $datos['cotizacion']['url'] = 'javascript:alert(1)';
        $this->postJson(route('catalogo.guardar', $params), $datos)->assertUnprocessable()->assertJsonValidationErrors('cotizacion.url');

        $borrador = $decision->alternativas()->create(['nombre' => 'Por completar', 'servicio_id' => $alt->servicio_id, 'vida_util' => 3]);
        $this->assertSame(['inversión inicial'], $borrador->faltantes());
        $this->get(route('catalogo', $params))->assertOk()->assertSee('Falta inversión inicial.');
        $this->assertDatabaseMissing('fuentes', ['url' => 'javascript:alert(1)']);
    }
}
