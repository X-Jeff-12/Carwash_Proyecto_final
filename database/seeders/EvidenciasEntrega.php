<?php

namespace Database\Seeders;

use App\Models\Fuente;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EvidenciasEntrega extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            DB::table('config')->where('k', 'empresa')->lockForUpdate()->first();
            $this->actualizarTextosIniciales();

            $archivo = 'evidencias/carta-autorizacion-carwash.webp';
            if (!Storage::disk('local')->exists($archivo)) {
                $this->command?->warn('El archivo de la carta de autorización no está disponible.');
                return;
            }

            Fuente::firstOrCreate(['archivo' => $archivo], [
                'tipo' => Fuente::AUTORIZACION,
                'descripcion' => 'Carta de autorización para el uso de información contable y financiera.',
                'referencia' => 'Car Wash Hernández y Universidad de El Salvador',
                'anexo' => 'Carta de autorización',
                'fecha' => '',
                'demo' => 0,
            ]);
        }, 3);
    }

    private function actualizarTextosIniciales(): void
    {
        // Compara con el texto original para conservar las notas editadas.
        $cambios = [
            ['asientos', 'descripcion', 'Ingresos por servicios de lavado: estimación de trabajo $1,200 menos $120 de aromatizantes (supuesto: el total incluye las ventas de aromatizantes). No es suma de ventas comprobadas',
                'Ingresos de referencia por servicios de lavado ($1,200 menos $120 de aromatizantes).'],
            ['asientos', 'descripcion', 'Ajuste automático: depreciación mensual en línea recta de los activos registrados (vidas útiles provisionales)',
                'Ajuste automático de referencia: depreciación mensual en línea recta de los equipos registrados.'],
            ['servicios', 'nota', 'Rango $5–6: se usa el punto medio (supuesto).', 'Precio de referencia del rango de $5 a $6.'],
            ['servicios', 'nota', 'Esfuerzo relativo 0.5 respecto a un sedán: supuesto.', 'Factor de distribución de 0.5 respecto a un sedán.'],
            ['servicios', 'nota', 'Rango $10–25: se usa el punto medio (supuesto). Esfuerzo relativo 2.0: supuesto.',
                'Precio de referencia del rango de $10 a $25. Factor de distribución de 2.0.'],
            ['servicios', 'nota', 'Rango $1–2 según tamaño: punto medio (supuesto).', 'Precio de referencia del rango de $1 a $2 según tamaño.'],
            ['servicios', 'nota', 'Rango $3–4: punto medio (supuesto).', 'Precio de referencia del rango de $3 a $4.'],
            ['alternativas', 'descripcion', 'Supuesto: extremo inferior del presupuesto del propietario ($400)', 'Presupuesto inferior de referencia ($400).'],
            ['alternativas', 'descripcion', 'Supuesto: extremo superior del presupuesto del propietario ($500)', 'Presupuesto superior de referencia ($500).'],
            ['alternativas', 'notas', 'Precio publicado sujeto a disponibilidad. Se supone que el alquiler incluye agua y energía al mismo importe.',
                'La proyección mantiene el importe de alquiler, que incluye agua y energía.'],
        ];
        foreach ($cambios as [$tabla, $campo, $original, $actualizado]) {
            DB::table($tabla)->where($campo, $original)->update([$campo => $actualizado]);
        }

        $detalles = [
            ['Kärcher HD 4/9 Cage', 'Equipo $700.00 y accesorios estimados $50.00. Mantenimiento, vida útil y demanda proyectados.', 'Equipo $700.00 y presupuesto de accesorios $50.00.'],
            ['Kärcher HD 4/9 C', 'Equipo $985.05 y accesorios estimados $50.00. Mantenimiento, vida útil y demanda proyectados.', 'Equipo $985.05 y presupuesto de accesorios $50.00.'],
            ['Ryobi RB102G', 'Equipo $67.95 y accesorios estimados $35.00. Mantenimiento, vida útil y demanda proyectados.', 'Equipo $67.95 y presupuesto de accesorios $35.00.'],
            ['Ronix 8652', 'Equipo $119.00 y accesorios estimados $35.00. Mantenimiento, vida útil y demanda proyectados.', 'Equipo $119.00 y presupuesto de accesorios $35.00.'],
        ];
        foreach ($detalles as [$modelo, $original, $actualizado]) {
            DB::table('alternativas')->where('marca_modelo', $modelo)->where('descripcion', $original)
                ->update(['descripcion' => $actualizado]);
        }
    }
}
