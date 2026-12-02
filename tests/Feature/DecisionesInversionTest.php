<?php

namespace Tests\Feature;

use App\Models\DecisionInversion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class DecisionesInversionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->iniciarSesion(1);
    }

    public function test_registra_alternativas_y_compara_solo_las_de_la_decision(): void
    {
        $original = DecisionInversion::vigentes()->orderBy('id')->firstOrFail();
        $this->assertStringContainsString('sedanes', $original->nombre);
        $this->assertSame(2, $original->alternativas()->count());

        $this->post(route('decisiones.guardar'), $this->datos() + [
            'alternativas' => ['Opción Alfa', 'Opción Beta', '', 'Opción Gamma'],
            'fuentes' => ['tmar' => [1]],
        ])->assertSessionHas('ok');

        $decision = DecisionInversion::where('nombre', 'Equipo de prueba')->firstOrFail();
        $this->assertDatabaseHas('trazas', ['entidad' => 'decision', 'ref_id' => $decision->id, 'campo' => 'tmar', 'fuente_id' => 1]);
        $this->assertSame(3, $decision->alternativas()->count());
        $params = ['decision' => $decision->id];
        $this->get(route('evaluacion', $params))->assertOk()->assertViewHas('borradores', 3);
        $this->get(route('comparar', $params))->assertOk()->assertViewHas('comparacion', null);

        $primerId = $decision->alternativas()->firstOrFail()->id;
        $this->post(route('catalogo.guardar', ['modulo' => 'alternativas'] + $params), [
            'id' => $primerId, 'nombre' => 'Opción Alfa', 'servicio_id' => 1, 'vida_util' => 5,
            'costo_inicial' => '100.00', 'ahorro_anual' => '10.00',
        ])->assertSessionHas('ok');
        $this->get(route('evaluacion', $params))->assertOk()->assertViewHas('borradores', 2);
        $this->get(route('comparar', $params))->assertOk()->assertViewHas('comparacion', null);

        $this->completar($decision, 'Compra adicional');
        $this->completar($decision, 'Tercera compra');
        $this->get(route('comparar', $params))
            ->assertOk()->assertSee('Ninguna alternativa alcanza un VPN positivo')
            ->assertViewHas('comparacion', fn ($resultado) => count($resultado['evals']) === 3 && $resultado['ganador'] === null)
            ->assertDontSee($original->alternativas()->firstOrFail()->nombre);
        $this->get(route('catalogo', ['modulo' => 'alternativas', 'editar' => $primerId, 'decision' => $original->id]))->assertNotFound();
        $this->delete(route('catalogo.borrar', ['modulo' => 'alternativas', 'id' => $primerId, 'decision' => $original->id]))->assertNotFound();
        $this->post(route('verificacion.guardar', ['decision' => $original->id]), ['alt_id' => $primerId])->assertNotFound();
        $this->get(route('sensibilidad', $params))->assertOk()->assertSee('Opción Alfa')->assertSee('Compra adicional');
    }

    public function test_reporte_y_excel_cambian_de_decision_y_mantienen_el_periodo_contable(): void
    {
        $original = DecisionInversion::vigentes()->orderBy('id')->firstOrFail();
        $decision = DecisionInversion::create($this->datos());
        $this->completar($decision, 'Alternativa exclusiva XLSX');

        $params = ['decision' => $decision->id, 'desde' => '2026-11-01', 'hasta' => '2026-11-30'];
        $this->get(route('reportes', $params))->assertOk()
            ->assertSee('Alternativa exclusiva XLSX')
            ->assertSee($decision->nombre)
            ->assertSee('2026-11-01')
            ->assertDontSee($original->alternativas()->firstOrFail()->nombre);
        $this->get(route('reportes.pdf', $params))->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $respuesta = $this->get(route('reportes.excel', $params))
            ->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx-test-');
        file_put_contents($ruta, $respuesta->getContent());
        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($ruta));
            $xml = $zip->getFromName('xl/sharedStrings.xml');
            $this->assertStringContainsString('Flujo neto', $xml);
            $this->assertStringNotContainsString('<t>ISR</t>', $xml);
            $this->assertStringNotContainsString('VPN DI', $xml);
            $this->assertStringContainsString('Alternativa exclusiva XLSX', $xml);
            $this->assertStringContainsString('2026-11-01', $xml);
            $this->assertStringNotContainsString($original->alternativas()->firstOrFail()->nombre, $xml);
            $zip->close();
        } finally {
            unlink($ruta);
        }
    }

    public function test_informe_compartido_cuadra_patrimonio_y_exporta_costos_tir_y_evidencias(): void
    {
        $params = ['desde' => '2026-10-01', 'hasta' => '2026-10-31'];
        $vista = $this->get(route('reportes', $params))->assertOk()
            ->assertSee('Total patrimonio con resultado')->assertSee('49.40%')
            ->assertSee('Precio publicado de Kärcher HD 4/9 Cage');
        $secciones = $vista->viewData('informe')['secciones'];
        $this->assertSame([
            'Patrimonio', '', 'Total patrimonio con resultado', 1047.58,
        ], $secciones['balance']['filas'][8]);
        $this->assertNotEmpty($secciones['incremental']['filas']);
        $this->assertNotEmpty($secciones['evidencias']['filas']);

        $archivo = $this->get(route('reportes.excel', $params))->assertOk()->getContent();
        $ruta = tempnam(sys_get_temp_dir(), 'xlsx-test-');
        file_put_contents($ruta, $archivo);
        try {
            $zip = new ZipArchive();
            $this->assertTrue($zip->open($ruta));
            $libro = $zip->getFromName('xl/workbook.xml');
            $cadenas = $zip->getFromName('xl/sharedStrings.xml');
            foreach (['Costos por servicio', 'TIR incremental', 'Evidencias y anexos', 'Verificación cruzada'] as $hoja) {
                $this->assertStringContainsString('name="'.$hoja.'"', $libro);
            }
            foreach (['Margen (%)', 'Viable', 'Total patrimonio con resultado', 'Precio publicado de Kärcher HD 4/9 Cage'] as $texto) {
                $this->assertStringContainsString($texto, $cadenas);
            }
            $zip->close();
        } finally {
            unlink($ruta);
        }
    }

    public function test_edita_supuestos_y_restringe_los_cambios_al_administrador(): void
    {
        $decision = DecisionInversion::create($this->datos());
        $this->assertNotSame(100.0, (float) $decision->tmar);
        $this->get(route('decisiones.editar', $decision))->assertOk()->assertSee('Editar decisión de inversión');
        $this->put(route('decisiones.actualizar', $decision), array_replace($this->datos(), ['tmar' => '100.00']))
            ->assertSessionHas('ok');
        $this->assertSame(100.0, (float) $decision->fresh()->tmar);
        $this->assertSame(3, DecisionInversion::vigentes()->count());

        $this->iniciarSesion(2);
        $this->get(route('decisiones.index'))->assertOk()->assertDontSee('Nueva decisión');
        $this->post(route('decisiones.guardar'), $this->datos())->assertForbidden();
        $this->put(route('decisiones.actualizar', $decision), $this->datos())->assertForbidden();
    }

    public function test_comparacion_muestra_horizonte_comun_y_retira_el_analisis_incremental(): void
    {
        $decision = DecisionInversion::vigentes()->orderBy('id')->firstOrFail();
        $params = ['decision' => $decision->id];

        $this->get(route('comparar', $params))->assertOk()
            ->assertSee('Ver proceso matemático')
            ->assertSee('horizonte común')
            ->assertDontSee('Análisis TIR Incremental')
            ->assertDontSee('Opción preferida por TIR incremental')
            ->assertDontSee('Flujo incremental');
        $this->get(route('reportes', $params))->assertOk()
            ->assertSee('Comparación a horizonte común');
    }

    public function test_archiva_propuesta_solo_con_confirmacion_y_permisos(): void
    {
        $decision = DecisionInversion::vigentes()->orderBy('id')->firstOrFail();
        $otra = DecisionInversion::vigentes()->orderByDesc('id')->firstOrFail();
        $ruta = route('decisiones.eliminar', $decision);
        $listado = route('decisiones.index');

        $this->get($listado)->assertOk()
            ->assertSee($decision->nombre)->assertSee('¿Estás seguro de que quieres eliminar esta propuesta?')
            ->assertSee('Cancelar')->assertSee('Eliminar');
        $this->from($listado)->delete($ruta, ['confirmar' => 0])->assertSessionHasErrors('confirmar');
        $this->assertFalse((bool) $decision->fresh()->archivada);
        $this->iniciarSesion(2);
        $this->get($listado)->assertOk()->assertDontSee('data-eliminar-propuesta', false);
        $this->delete($ruta, ['confirmar' => 1])->assertForbidden();
        $this->assertFalse((bool) $decision->fresh()->archivada);

        $this->actingAs(User::where('email', 'decision-1@example.test')->firstOrFail());
        $this->delete($ruta, ['confirmar' => 1])->assertRedirect($listado)->assertSessionHas('ok');
        $this->assertTrue((bool) $decision->fresh()->archivada);
        $this->assertSame(2, $decision->alternativas()->count());
        $this->get($listado)->assertOk()->assertDontSee($decision->nombre)->assertSee($otra->nombre);
        $this->get(route('reportes'))->assertOk()->assertDontSee($decision->nombre)->assertSee($otra->nombre);
        $this->get(route('comparar', ['decision' => $decision->id]))->assertNotFound();
        $this->get(route('reportes.pdf', ['decision' => $decision->id]))->assertNotFound();
    }

    private function iniciarSesion(int $rol): void
    {
        $this->actingAs(User::create([
            'name' => 'Usuario de prueba',
            'email' => "decision-{$rol}@example.test",
            'password' => 'prueba-local',
            'role_id' => $rol,
        ]));
    }

    private function datos(): array
    {
        return [
            'nombre' => 'Equipo de prueba',
            'tmar' => '20.00',
            'metodo_dep' => 'lr',
            'referencia_desde' => '2026-10-01',
            'referencia_hasta' => '2026-10-31',
        ];
    }

    private function completar(DecisionInversion $decision, string $nombre): void
    {
        $this->post(route('catalogo.guardar', ['modulo' => 'alternativas', 'decision' => $decision->id]), [
            'nombre' => $nombre, 'servicio_id' => 1, 'vida_util' => 5,
            'costo_inicial' => '200.00', 'ahorro_anual' => '15.00',
        ])->assertSessionHas('ok');
    }
}
