<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Venta;
use App\Services\ContabilidadService;
use App\Services\DepreciacionContable;
use App\Services\PeriodoContable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PeriodosContablesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->actingAs(User::create([
            'name' => 'Administrador de prueba',
            'email' => 'contabilidad@example.test',
            'password' => 'prueba-local',
            'role_id' => 1,
        ]));
    }

    public function test_separa_resultados_del_periodo_y_arrastra_caja_y_patrimonio(): void
    {
        $noviembre = new PeriodoContable('2026-11-01', '2026-11-30');
        $this->assertEquals(1200, ContabilidadService::estados()['totales']['ingresos']);
        $this->assertEquals(647.50, ContabilidadService::conciliacion()['diferencia_conteo']);
        $apertura = ContabilidadService::saldoInicialCaja($noviembre);
        $this->assertGreaterThan(0, $apertura);
        $this->registrarMovimiento('2026-11-02', '5101', '1101', 22.30);
        $this->registrarMovimiento('2026-12-01', '1101', '4101', 41.40);

        $e = ContabilidadService::estados($noviembre);
        $this->assertEquals(0, $e['totales']['ingresos']);
        $this->assertEqualsWithDelta(-22.30, $e['utilidad'], 0.01);
        $this->assertEqualsWithDelta(0, $e['cuadre'], 0.01);
        $this->assertEquals(22.30, ContabilidadService::costos($noviembre)['totales']['md']);
        $this->get(route('caja', $noviembre->parametros()))
            ->assertOk()->assertViewHas('saldo', fn ($saldo) => abs($saldo - ($apertura - 22.30)) < 0.01);
        $this->get(route('reportes.excel', $noviembre->parametros()))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_lote_vinculado_al_asiento_deja_fuera_el_mes_reconstruido(): void
    {
        $octubre = $this->venta('2026-10-17');
        $noviembre = $this->venta('2026-11-17');
        $diciembre = $this->venta('2026-12-01');
        $parametros = ['desde' => '2026-10-01', 'hasta' => '2026-11-30'];
        $revision = $this->get(route('ventas.revisar', $parametros))
            ->assertOk()->assertViewHas('bloqueadas', fn ($filas) => $filas->modelKeys() === [$octubre->id])
            ->assertViewHas('ventas', fn ($filas) => $filas->modelKeys() === [$noviembre->id])
            ->viewData('revision');

        $confirmacion = $parametros + ['fecha' => '2026-11-30', 'revision' => $revision, 'confirmar' => 1];
        $this->post(route('ventas.contabilizar'), $confirmacion)->assertSessionHas('ok');
        $id = $noviembre->fresh()->asiento_id;
        $this->assertNotNull($id);
        $this->assertDatabaseHas('asientos', ['id' => $id, 'fecha' => '2026-11-30', 'origen' => 'ventas']);
        $this->assertNull($octubre->fresh()->asiento_id);
        $this->assertNull($diciembre->fresh()->asiento_id);
        $this->post(route('ventas.contabilizar'), $confirmacion)->assertSessionHasErrors('ventas');
        $this->assertSame(1, DB::table('asientos')->where('origen', 'ventas')->count());
    }

    public function test_aplica_metodo_y_depreciacion_previa_sin_duplicar_asientos(): void
    {
        DB::table('config')->where('k', 'periodo_inicio')->update(['v' => '2026-11-01']);
        DB::table('config')->where('k', 'periodo_fin')->update(['v' => '2026-12-31']);
        DB::table('config')->where('k', 'metodo_dep')->update(['v' => 'sda']);
        DB::table('activos')->insert([
            'nombre' => 'Equipo fechado', 'fecha_adq' => '2026-10-01', 'costo' => 123,
            'valor_salvamento' => 3, 'vida_util' => 2, 'dep_acum_previa' => 111,
            'dep_previa_hasta' => '2026-10-31',
        ]);
        ContabilidadService::regenerarAjusteDepreciacion();
        ContabilidadService::regenerarAjusteDepreciacion();

        $montos = DB::table('movimientos as m')->join('asientos as a', 'a.id', '=', 'm.asiento_id')
            ->where('m.cuenta', '5105')->where('a.origen', 'auto_dep')->orderBy('a.fecha')->pluck('m.debe')->map(fn ($valor) => (float) $valor)->all();
        $this->assertSame([0.53, 0.53], $montos);
        $periodo = new PeriodoContable('2026-11-01', '2028-09-30');
        $plan = DepreciacionContable::calcular($periodo, 'sda');
        $this->assertEqualsWithDelta(9, array_sum($plan['importes']), 0.01);
        $this->assertDatabaseHas('asientos', ['fecha' => '2026-10-31', 'origen' => 'auto_dep_legacy']);
    }

    public function test_valida_centavos_y_cantidades_enteras_en_ventas(): void
    {
        $ruta = route('catalogo.guardar', ['modulo' => 'ventas']);
        $venta = ['fecha' => '2026-11-01', 'servicio_id' => 1, 'cantidad' => '1.5', 'precio_unit' => '5.001'];
        $this->post($ruta, $venta)->assertSessionHasErrors(['cantidad', 'precio_unit']);
        $this->post($ruta, array_replace($venta, ['cantidad' => '2', 'precio_unit' => '5.01']))
            ->assertSessionHas('ok');
    }

    public function test_panel_usa_el_periodo_predeterminado_y_agrupa_los_movimientos_por_mes(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 2));
        $this->registrarMovimiento('2026-09-20', '1101', '3101', 25);
        $this->registrarMovimiento('2026-11-12', '1101', '4101', 90);
        $this->registrarMovimiento('2026-11-13', '5101', '1101', 35);
        $this->registrarMovimiento('2026-12-02', '1101', '4101', 17);
        $this->registrarMovimiento('2026-12-03', '1101', '4101', 200);

        $parametros = ['desde' => '2026-10-01', 'hasta' => '2026-12-02'];
        $vista = $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('periodo', fn ($periodo) => $periodo->parametros() === $parametros)
            ->assertSee('Costos y gastos')->assertSee('Saldo de caja al cierre')
            ->assertSee('Revisar pendientes')->assertSee('Ver importes mensuales')->assertDontSee('Rentabilidad por servicio');
        $meses = array_column($vista->viewData('resultadosMensuales'), null, 'mes');
        $this->assertEquals(90, $meses['2026-11']['ingresos']);
        $this->assertEquals(35, $meses['2026-11']['costos_gastos']);
        $this->assertEquals(17, $meses['2026-12']['ingresos']);
        $this->assertArrayNotHasKey('2026-09', $meses);
        $caja = $this->get(route('caja', $parametros))->assertOk()->viewData('saldo');
        $this->assertEqualsWithDelta($caja, $vista->viewData('saldoCaja'), 0.005);

        $this->get(route('dashboard', ['desde' => '2026-11-01', 'hasta' => '2026-11-30']))
            ->assertOk()->assertViewHas('resultadosMensuales', fn ($filas) => array_column($filas, 'mes') === ['2026-11']);
    }

    public function test_libro_diario_crea_una_cuenta_y_la_usa_en_un_asiento_de_tres_filas(): void
    {
        $fechas = ['desde' => '2026-11-01', 'hasta' => '2026-11-30'];
        $diario = route('diario', $fechas);
        $rutaCuenta = route('diario.cuentas.guardar');
        $cuenta = ['codigo' => '5115', 'nombre' => 'Limpieza de filtros', 'tipo' => 'costo', 'naturaleza' => 'deudora'];
        $respuesta = $this->get($diario)->assertOk()->assertSee('+ Agregar fila')->assertSee('+ Crear cuenta contable');
        preg_match('/<tbody data-lineas-diario>(.*?)<\/tbody>/s', $respuesta->getContent(), $filasIniciales);
        $this->assertSame(2, substr_count($filasIniciales[1], 'data-linea-diario'));

        $this->postJson($rutaCuenta, $cuenta)->assertCreated()->assertJsonPath('codigo', '5115');
        $this->postJson($rutaCuenta, $cuenta)->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $this->assertDatabaseHas('bitacora', ['accion' => 'Cuenta contable creada']);

        $asiento = ['fecha' => '2026-11-12', 'descripcion' => 'Pago por lavado',
            'tipo' => 'normal', 'nivel' => 'confirmado', 'cuenta' => ['5115', '5101', '1101'],
            'debe' => [10, 20, null], 'haber' => [null, null, 30]];
        $this->from($diario)->post(route('diario.guardar', $fechas), array_replace($asiento, ['haber' => [null, null, 31]]))
            ->assertSessionHasErrors('lineas');
        $this->get($diario)->assertOk()->assertSee('value="5115" selected', false)->assertSee('value="31"', false);
        $this->post(route('diario.guardar', $fechas), $asiento)->assertSessionHas('ok');

        $this->get(route('diario', $fechas + ['q' => 'limpieza de filtros']))->assertOk()
            ->assertViewHas('asientos', fn ($filas) => $filas->total() === 1);
        $this->get(route('mayor', $fechas + ['q' => 'filtros']))->assertOk()
            ->assertViewHas('movs', fn ($filas) => $filas->has(5115) && $filas->count() === 1);

        $this->actingAs(User::factory()->create(['role_id' => 2]));
        $this->get($diario)->assertOk()->assertDontSee('+ Crear cuenta contable');
        $this->postJson($rutaCuenta, $cuenta)->assertForbidden();
    }

    public function test_busqueda_de_ventas_conserva_el_rango_y_busca_por_servicio(): void
    {
        DB::table('servicios')->where('id', 1)->update(['nombre' => 'Lavado Taller Norte']);
        foreach (range(1, 16) as $indice) {
            $this->venta('2026-11-10');
        }
        $this->venta('2026-12-10');
        $fechas = ['desde' => '2026-11-01', 'hasta' => '2026-11-30'];
        $ruta = ['modulo' => 'ventas'] + $fechas + ['q' => 'taller norte'];

        $filas = $this->get(route('catalogo', $ruta))->assertOk()
            ->assertSee('Nombre del servicio')->assertDontSee('Calcular importe de una venta')->viewData('filas');
        $this->assertSame(16, $filas->total());
        $this->assertStringContainsString('q=taller%20norte', $filas->nextPageUrl());
        $this->assertStringContainsString('hasta=2026-11-30', $filas->nextPageUrl());
        $this->get($filas->nextPageUrl())->assertOk()
            ->assertViewHas('filas', fn ($pagina) => $pagina->count() === 1);
    }

    public function test_informe_distingue_costos_de_referencia_de_ventas_nuevas_y_periodos_sin_datos(): void
    {
        $this->venta('2026-12-01');
        $rango = ['desde' => '2026-10-01', 'hasta' => '2026-12-02'];
        $respuesta = $this->get(route('reportes', $rango))->assertOk()
            ->assertSee('El rango incluye fechas del período histórico de referencia.');
        $this->assertEmpty($respuesta->viewData('informe')['secciones']['costos']['filas']);

        $this->get(route('reportes', ['desde' => '2026-12-01', 'hasta' => '2026-12-02']))
            ->assertOk()->assertSee('El período no presenta costos netos');
        $this->get(route('reportes', ['desde' => '2026-09-01', 'hasta' => '2026-09-30']))
            ->assertOk()->assertSee('El período carece de volumen registrado suficiente');
    }

    private function venta(string $fecha): Venta
    {
        return Venta::create(['fecha' => $fecha, 'servicio_id' => 1, 'cantidad' => 2, 'precio_unit' => 5, 'contabilizado' => 0]);
    }

    private function registrarMovimiento(string $fecha, string $debe, string $haber, float $monto): void
    {
        ContabilidadService::asiento($fecha, 'Movimiento de prueba', 'normal', 'confirmado', null, [
            ['cuenta' => $debe, 'debe' => $monto, 'haber' => 0],
            ['cuenta' => $haber, 'debe' => 0, 'haber' => $monto],
        ]);
    }
}
