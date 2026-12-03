<?php

namespace Tests\Feature;

use App\Models\DecisionInversion;
use App\Models\Fuente;
use App\Models\User;
use App\Services\ContabilidadService;
use App\Services\PeriodoContable;
use Database\Seeders\EvidenciasEntrega;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EntregaCarWashTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed();
    }

    public function test_configuracion_guarda_cada_seccion_sin_modificar_el_libro_diario(): void
    {
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $asientos = DB::table('asientos')->orderBy('id')->get()->all();
        $volumen = DB::table('servicios')->orderBy('id')->get()->all();
        $decision = DecisionInversion::vigentes()->firstOrFail();
        $parametros = $decision->only(['tmar', 'metodo_dep']);
        $metodoContable = ContabilidadService::cfg()['metodo_dep'];

        $this->get(route('empresa'))->assertOk()->assertSee('Guardar datos del negocio')
            ->assertSee('Guardar valores para inversiones')
            ->assertDontSee('name="periodo_inicio"', false)
            ->assertDontSee('name="carta_firmada"', false);
        $this->post(route('empresa.guardar'), [
            'empresa' => 'Car Wash Hernández', 'contacto' => 'Contacto actualizado',
            'metodo_dep' => 'ddb',
        ])->assertSessionHas('ok');
        $this->post(route('empresa.inversion.guardar'), [
            'tmar' => '14.50', 'metodo_dep_inversion' => 'sda',
        ])->assertSessionHas('ok');

        $this->assertSame('Contacto actualizado', ContabilidadService::cfg()['contacto']);
        $this->assertEquals(14.50, DecisionInversion::supuestosPorDefecto()['tmar']);
        $this->assertSame('sda', DecisionInversion::supuestosPorDefecto()['metodo_dep']);
        $this->assertSame($metodoContable, ContabilidadService::cfg()['metodo_dep']);
        $this->assertSame($parametros, $decision->fresh()->only(['tmar', 'metodo_dep']));
        $this->assertEquals($asientos, DB::table('asientos')->orderBy('id')->get()->all());
        $this->assertEquals($volumen, DB::table('servicios')->orderBy('id')->get()->all());
    }

    public function test_aplica_depreciacion_sin_cambiar_el_metodo_para_nuevas_inversiones(): void
    {
        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $this->get(route('activos.depreciacion'))->assertOk()->assertSee('Aplicar ajuste contable');
        $metodoInversion = DecisionInversion::supuestosPorDefecto()['metodo_dep'];
        $this->post(route('activos.depreciacion.aplicar'), [
            'periodo_inicio' => '2026-11-01', 'periodo_fin' => '2026-11-30', 'metodo_dep' => 'ddb',
        ])->assertRedirect(route('activos.depreciacion', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertSessionHas('ok');

        $this->assertSame('ddb', ContabilidadService::cfg()['metodo_dep']);
        $this->assertSame($metodoInversion, DecisionInversion::supuestosPorDefecto()['metodo_dep']);
        $this->assertDatabaseHas('asientos', ['fecha' => '2026-10-31', 'origen' => 'auto_dep_legacy']);
    }

    public function test_carta_privada_y_fichas_de_producto_se_muestran_en_reportes(): void
    {
        $archivo = 'evidencias/carta-autorizacion-carwash.webp';
        Storage::disk('local')->put($archivo, 'Contenido de prueba');
        $this->seed(EvidenciasEntrega::class);
        $this->seed(EvidenciasEntrega::class);
        $this->assertSame(1, Fuente::where('tipo', Fuente::AUTORIZACION)->count());
        $fuente = Fuente::where('tipo', Fuente::AUTORIZACION)->firstOrFail();
        $url = route('fuentes.archivo', $fuente);
        $this->get($url)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role_id' => 1]));
        $respuesta = $this->get($url)->assertOk()->assertHeaderContains('Content-Disposition', 'inline');
        $this->assertSame('Contenido de prueba', $respuesta->streamedContent());

        $decision = DecisionInversion::where('clave_ejemplo', 'pasteado-maquina')->firstOrFail();
        $filtros = (new PeriodoContable('2026-10-01', '2026-10-31'))->parametros() + ['decision' => $decision->id];
        $this->get(route('fuentes'))->assertOk()->assertSee($url, false)->assertSee('Carta de autorización');
        $this->get(route('reportes', $filtros))->assertOk()
            ->assertSee($url, false)->assertSee('Ficha del fabricante')->assertSee('Publicación en Vidrí')
            ->assertSee('https://www.ryobitools.com/es-us/products/33287164783', false)
            ->assertSee('https://ronixtools.com/en/product/20v-brushless-cordless-polisher/', false)
            ->assertDontSee('Diagnóstico y conciliación')->assertDontSee('Período y conciliación');
        $this->get('/diagnostico')->assertNotFound();
        $this->get(route('reportes.pdf', $filtros))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('reportes.excel', $filtros))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        Storage::disk('local')->delete($archivo);
    }
}
