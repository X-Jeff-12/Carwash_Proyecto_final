<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PropuestasCarWash extends Seeder
{
    public function run(): void
    {
        $sedan = DB::table('servicios')->where('nombre', 'Lavado de sedán')->where('es_adicional', 0)->value('id');
        $pasteado = DB::table('servicios')->where('nombre', 'Pasteado (adicional)')->where('es_adicional', 1)->value('id');
        if (!$sedan || !$pasteado) {
            return;
        }

        DB::transaction(function () use ($sedan, $pasteado) {
            $this->instalar('capacidad-sedanes', 'Ampliar la capacidad de lavado de sedanes',
                'Atender 16 lavados adicionales de sedán por mes en horas de mayor demanda y conservar la hidrolavadora actual como respaldo.',
                $sedan, 5, 16, 5, null, null, 'Hidrolavadora', 'Pump Stop El Salvador', [
                    ['A · Kärcher HD 4/9 Cage', 'Kärcher HD 4/9 Cage', 700, 50, 60, '120 V / 60 Hz', '1885 máx.',
                        'https://pumpstoponline.sv/products/hidrolavadora-profesional-industrial-de-2-16-hp-karcher'],
                    ['B · Kärcher HD 4/9 C', 'Kärcher HD 4/9 C', 985.05, 50, 75, '120 V / 60 Hz', '1305 de trabajo',
                        'https://pumpstoponline.sv/products/hidrolavadora-de-alta-presion-con-2-hp-karcher'],
                ]);

            $this->instalar('pasteado-maquina', 'Incorporar el servicio de pasteado a máquina',
                'Ofrecer a seis de los quince clientes mensuales del pasteado actual la modalidad a máquina por $6.00. La diferencia sobre el precio actual de $1.50 es $4.50 por servicio.',
                $pasteado, 3, 6, 6, 1.50, 2.50, 'Pulidora', 'Vidrí El Salvador', [
                    ['A · Ryobi RB102G', 'Ryobi RB102G', 67.95, 35, 25, '120 V', null,
                        'https://www.vidri.com.sv/producto/478884/pulidora-orbital-254-cm-10-pulgada-120-v---110w.html'],
                    ['B · Ronix 8652', 'Ronix 8652', 119, 35, 40, '20 V a batería', null,
                        'https://www.vidri.com.sv/producto/483195/pulidora-inalambrica-1524-mm-6-pulgadas-20v---40-ah.html'],
                ]);

            $anteriores = [
                'A) Kärcher nueva 220 V · cotización 1 (pendiente)',
                'B) Kärcher nueva 220 V · cotización 2 (pendiente)',
            ];
            foreach (DB::table('decisiones_inversion')
                ->where('nombre', 'Adquirir una hidrolavadora nueva (Kärcher, 220 V) o conservar la actual')
                ->where('archivada', false)->pluck('id') as $id) {
                $opciones = DB::table('alternativas')->where('decision_id', $id)->orderBy('nombre')->pluck('nombre')->all();
                if ($opciones === $anteriores) {
                    DB::table('decisiones_inversion')->where('id', $id)->update(['archivada' => true]);
                }
            }
        });
    }

    private function instalar(
        string $clave, string $nombre, string $descripcion, int $servicio, int $vida, int $cantidad,
        float $precio, ?float $precioActual, ?float $costoUnitario, string $categoria, string $proveedor, array $opciones
    ): void {
        if (DB::table('decisiones_inversion')->where('clave_ejemplo', $clave)->exists()) {
            return;
        }

        $decision = DB::table('decisiones_inversion')->insertGetId([
            'clave_ejemplo' => $clave, 'nombre' => $nombre, 'descripcion' => $descripcion,
            'tmar' => 12, 'isr' => 0, 'metodo_dep' => 'lr',
            'referencia_desde' => '2026-10-01', 'referencia_hasta' => '2026-10-31',
        ]);
        foreach ($opciones as [$nombreAlt, $modelo, $equipo, $accesorios, $mantenimiento, $voltaje, $presion, $url]) {
            $detalle = sprintf('Equipo $%.2f y accesorios estimados $%.2f. Mantenimiento, vida útil y demanda proyectados.', $equipo, $accesorios);
            $alternativa = DB::table('alternativas')->insertGetId([
                'decision_id' => $decision, 'nombre' => $nombreAlt, 'descripcion' => $detalle,
                'servicio_id' => $servicio, 'costo_inicial' => $equipo + $accesorios,
                'precio_proyectado' => $precio, 'precio_actual' => $precioActual, 'costo_por_servicio' => $costoUnitario,
                'vida_util' => $vida, 'valor_salvamento' => 0, 'lavados_mes' => $cantidad,
                'energia_anual' => 0, 'mantenimiento_anual' => $mantenimiento,
                'ahorro_anual' => 0, 'dep_mercado' => .15,
                'categoria_equipo' => $categoria, 'marca_modelo' => $modelo, 'voltaje' => $voltaje,
                'presion_psi' => $presion, 'nivel' => 'supuesto', 'demo' => 0,
                'notas' => 'Precio publicado sujeto a disponibilidad. Se supone que el alquiler incluye agua y energía al mismo importe.',
            ]);
            $this->vincularFuente($alternativa, 'costo_inicial', $proveedor, 'Precio publicado de '.$modelo, $url, $equipo);
            if ($costoUnitario !== null) {
                $this->vincularFuente($alternativa, 'costo_por_servicio', 'Vidrí El Salvador',
                    'Cera Meguiar’s Gold Class de 311 g. Referencia del insumo dentro del costo proyectado por servicio.',
                    'https://www.vidri.com.sv/producto/164132/pasta-para-carro-gold-de-311-g.html', 34.75);
            }
        }
    }

    private function vincularFuente(int $alternativa, string $campo, string $proveedor, string $descripcion, string $url, float $importe): void
    {
        $fuente = DB::table('fuentes')->where('url', $url)->where('importe', $importe)->value('id')
            ?? DB::table('fuentes')->insertGetId([
                'tipo' => 'cotizacion', 'referencia' => $proveedor, 'descripcion' => $descripcion,
                'url' => $url, 'fecha' => '2026-12-02', 'importe' => $importe, 'anexo' => '', 'demo' => 0,
            ]);
        DB::table('trazas')->insert(['entidad' => 'alt', 'ref_id' => $alternativa, 'campo' => $campo, 'fuente_id' => $fuente]);
    }
}
