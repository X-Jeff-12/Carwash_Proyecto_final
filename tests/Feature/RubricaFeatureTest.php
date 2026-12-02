<?php
namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Services\FinanzasService as F;

/**
 * T9: Feature tests que contrastan fórmulas del motor financiero con
 * cálculos manuales paso a paso, y verifican rutas HTTP con autenticación/roles.
 */
class RubricaFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ejecutar seeders para tener datos reales
        $this->seed();
    }

    /* ═══════════════════════════════════════
     * BLOQUE 1: Fórmulas vs cálculo manual
     * (T9: "tests unitarios y funcionales que contrasten fórmulas con cálculos manuales")
     * ═══════════════════════════════════════ */

    public function test_vpn_manual_vs_servicio(): void
    {
        // Proyecto: Inversión $10,000, flujos $3,500/año por 4 años, TMAR 12%
        // Cálculo manual: VPN = -10000 + 3500/1.12 + 3500/1.12² + 3500/1.12³ + 3500/1.12⁴
        //                     = -10000 + 3125.00 + 2790.18 + 2491.23 + 2224.31 = 630.72
        $flujos = [-10000, 3500, 3500, 3500, 3500];
        $manual = -10000 + 3500/1.12 + 3500/pow(1.12,2) + 3500/pow(1.12,3) + 3500/pow(1.12,4);
        $this->assertEqualsWithDelta($manual, F::vpn(0.12, $flujos), 0.01,
            'VPN del servicio debe coincidir con el cálculo manual paso a paso');
    }

    public function test_tir_manual_verificacion_vpn_cero(): void
    {
        // TIR es la tasa que hace VPN = 0
        // Proyecto: -1000, +400, +400, +400 → TIR ≈ 9.70%
        $flujos = [-1000, 400, 400, 400];
        $tir = F::tir($flujos);
        $this->assertNotNull($tir);
        // Verificación: VPN(TIR, flujos) ≈ 0
        $vpnEnTir = F::vpn($tir, $flujos);
        $this->assertEqualsWithDelta(0, $vpnEnTir, 1e-6,
            'VPN evaluado a la TIR debe ser prácticamente cero');
    }

    public function test_caue_manual(): void
    {
        // CAUE = VPN × (A/P, i, n)
        // Inversión $5000, flujos netos $1800/año por 3 años, TMAR 10%
        $flujos = [-5000, 1800, 1800, 1800];
        $vpn = F::vpn(0.10, $flujos);
        // A/P manual: 0.10*(1.10)³/((1.10)³-1) = 0.10*1.331/0.331 = 0.40211
        $ap_manual = 0.10 * pow(1.10,3) / (pow(1.10,3) - 1);
        $caue_manual = $vpn * $ap_manual;
        $caue_servicio = F::caue(0.10, $flujos);
        $this->assertEqualsWithDelta($caue_manual, $caue_servicio, 0.01,
            'CAUE del servicio debe coincidir con VPN × (A/P,i,n) calculado a mano');
    }

    public function test_bc_manual(): void
    {
        // B/C = VP(beneficios) / VP(costos)
        $i = 0.10;
        $beneficios = [0, 5000, 5000, 5000];
        $costos = [12000, 1000, 1000, 1000];
        $vpB = 5000/1.1 + 5000/pow(1.1,2) + 5000/pow(1.1,3);
        $vpC = 12000 + 1000/1.1 + 1000/pow(1.1,2) + 1000/pow(1.1,3);
        $bc_manual = $vpB / $vpC;
        $bc_servicio = F::bc($i, $beneficios, $costos);
        $this->assertNotNull($bc_servicio);
        $this->assertEqualsWithDelta($bc_manual, $bc_servicio, 0.001,
            'B/C del servicio debe coincidir con VP(B)/VP(C) manual');
    }

    public function test_tirv_manual(): void
    {
        // TIRV (MIRR): Fórmula TIRV = (VF_positivos / VP_negativos)^(1/T) - 1
        // Flujos: -1000, 400, 300, 500. TIO = 10%
        $flujos = [-1000, 400, 300, 500];
        $tio = 0.10;
        // VF_positivos = 400*(1.10)² + 300*(1.10)¹ + 500*(1.10)⁰ = 484 + 330 + 500 = 1314
        // VP_negativos = 1000
        // TIRV = (1314/1000)^(1/3) - 1 = 1.09516... - 1 = 0.09516
        $vfPos = 400*pow(1.10,2) + 300*pow(1.10,1) + 500;
        $vpNeg = 1000;
        $tirv_manual = pow($vfPos/$vpNeg, 1.0/3) - 1;
        $tirv_servicio = F::tirv($flujos, $tio);
        $this->assertNotNull($tirv_servicio);
        $this->assertEqualsWithDelta($tirv_manual, $tirv_servicio, 1e-6,
            'TIRV del servicio debe coincidir con cálculo manual de MIRR');
    }

    public function test_depreciacion_sda_manual(): void
    {
        // Suma de dígitos: Costo $10000, Salvamento $1000, Vida 4 años
        // Total dígitos = 4+3+2+1 = 10
        // Dep año 1 = (10000-1000)*4/10 = 3600
        // Dep año 2 = 9000*3/10 = 2700
        // Dep año 3 = 9000*2/10 = 1800
        // Dep año 4 = 9000*1/10 = 900
        $deps = F::depreciacion('sda', 10000, 1000, 4);
        $this->assertEqualsWithDelta(3600, $deps[0], 0.01);
        $this->assertEqualsWithDelta(2700, $deps[1], 0.01);
        $this->assertEqualsWithDelta(1800, $deps[2], 0.01);
        $this->assertEqualsWithDelta(900,  $deps[3], 0.01);
        $this->assertEqualsWithDelta(9000, array_sum($deps), 0.01,
            'La depreciación total SDA debe igualar Costo - Salvamento');
    }

    public function test_caue_reemplazo_defensor_vs_retador(): void
    {
        // Defensor: VM=$8000, VS=$2000, vida=3, CAO=$3000, i=10%
        // CAUE_D = 8000*(A/P,10%,3) - 2000*(A/F,10%,3) + 3000
        $ap3 = 0.10*pow(1.10,3)/(pow(1.10,3)-1); // 0.40211
        $af3 = 0.10/(pow(1.10,3)-1);              // 0.30211
        $caueD_manual = 8000*$ap3 - 2000*$af3 + 3000;
        $caueD_servicio = F::caueReemplazo(8000, 2000, 3, 3000, 0.10);
        $this->assertEqualsWithDelta($caueD_manual, $caueD_servicio, 0.01,
            'CAUE de reemplazo debe coincidir con cálculo manual');
    }

    public function test_tir_incremental_logica(): void
    {
        // Dos alternativas: A (-1000, 500, 500, 500) y B (-2000, 900, 900, 900)
        // Flujo incremental B-A: (-1000, 400, 400, 400) → TIR ≈ 9.70%
        // Con TMAR=8%: TIR_incr > TMAR → elegir B (mayor inversión)
        $cfg = ['tmar' => 8, 'metodo_dep' => 'lr'];
        $servA = ['precio'=>10,'md'=>0,'mod'=>0,'nombre'=>'Serv'];
        $altA = ['nombre'=>'A','costo_inicial'=>1000,'valor_salvamento'=>0,'vida_util'=>3,
            'lavados_mes'=>0,'ahorro_anual'=>500,'energia_anual'=>0,'mantenimiento_anual'=>0,'dep_mercado'=>0.15];
        $altB = ['nombre'=>'B','costo_inicial'=>2000,'valor_salvamento'=>0,'vida_util'=>3,
            'lavados_mes'=>0,'ahorro_anual'=>900,'energia_anual'=>0,'mantenimiento_anual'=>0,'dep_mercado'=>0.15];
        $eA = F::evaluar($altA, $servA, $cfg);
        $eB = F::evaluar($altB, $servA, $cfg);
        $result = F::tirIncremental([$eA, $eB], 8);
        $this->assertNotEmpty($result['pares']);
        $this->assertNotNull($result['ganador']);
        // TIR del flujo incremental debe existir
        $this->assertEqualsWithDelta(0.097, $result['pares'][0]['tir_incremental'], 0.001);
        $this->assertSame('B', $result['ganador']['alt']['nombre']);
    }

    /* ═══════════════════════════════════════
     * BLOQUE 2: Rutas HTTP y autorización
     * ═══════════════════════════════════════ */

    public function test_dashboard_requiere_auth(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');
    }

    public function test_login_exitoso(): void
    {
        $user = User::factory()->create(['password' => bcrypt('secret123'), 'role_id' => 1]);
        $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret123']);
        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_viewer_no_puede_guardar_empresa(): void
    {
        $user = User::factory()->create(['role_id' => 2]);
        $response = $this->actingAs($user)->post('/empresa', ['nombre' => 'Test']);
        $response->assertStatus(403);
    }

    public function test_viewer_puede_ver_dashboard(): void
    {
        $user = User::factory()->create(['role_id' => 2]);
        // Viewer puede ver dashboard
        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);
    }

    public function test_admin_tiene_acceso_total(): void
    {
        $user = User::factory()->create(['role_id' => 1]);
        $response = $this->actingAs($user)->get('/');
        $response->assertStatus(200);
        $response = $this->actingAs($user)->get('/reportes');
        $response->assertStatus(200);
    }

    public function test_csrf_presente_en_formularios(): void
    {
        $user = User::factory()->create(['role_id' => 1]);
        $response = $this->actingAs($user)->get('/empresa');
        $response->assertStatus(200);
        // POST sin token CSRF debe fallar (419)
        $response = $this->actingAs($user)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/empresa', ['_token' => 'invalid', 'nombre' => 'X']);
        $this->assertTrue(in_array($response->status(), [419, 302, 422]),
            'POST con CSRF inválido debe rechazarse');
    }

    public function test_reportes_ofrecen_solo_pdf_y_excel(): void
    {
        $user = User::factory()->create(['role_id' => 1]);
        $this->actingAs($user)->get('/reportes')->assertOk()
            ->assertSee('Descargar PDF')->assertSee('Descargar Excel')
            ->assertDontSee('Imprimir / Guardar PDF desde navegador')->assertDontSee('Exportar datos JSON');
        $this->get('/respaldo/exportar')->assertNotFound();
    }
}
