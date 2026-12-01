<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->foreignId('asiento_id')->nullable()->constrained('asientos')->restrictOnDelete();
            $table->index(['contabilizado', 'fecha']);
        });
        Schema::table('activos', function (Blueprint $table) {
            $table->date('dep_previa_hasta')->nullable();
        });

        $fechas = DB::table('config')->whereIn('k', ['periodo_inicio', 'periodo_fin'])->pluck('v', 'k');
        if (!empty($fechas['periodo_inicio']) && !empty($fechas['periodo_fin'])) {
            DB::table('config')->insertOrIgnore([
                ['k' => 'referencia_inicio', 'v' => $fechas['periodo_inicio']],
                ['k' => 'referencia_fin', 'v' => $fechas['periodo_fin']],
            ]);
        }

        DB::table('asientos')->where('fecha', '2026-10-31')->whereNull('origen')
            ->where('descripcion', 'like', 'Ingresos por servicios de lavado: estimación de trabajo %')
            ->update(['origen' => 'ventas_reconstruidas']);
        DB::table('asientos')->where('origen', 'auto_dep')->update(['origen' => 'auto_dep_legacy']);
        DB::statement("CREATE UNIQUE INDEX asientos_depreciacion_fecha ON asientos (fecha) WHERE origen = 'auto_dep'");
    }

    public function down(): void
    {
        DB::table('config')->whereIn('k', ['referencia_inicio', 'referencia_fin'])->delete();
        DB::statement('DROP INDEX asientos_depreciacion_fecha');
        DB::table('asientos')->where('origen', 'auto_dep_legacy')->update(['origen' => 'auto_dep']);
        DB::table('asientos')->where('origen', 'ventas_reconstruidas')->update(['origen' => null]);
        Schema::table('activos', function (Blueprint $table) {
            $table->dropColumn('dep_previa_hasta');
        });
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropForeign(['asiento_id']);
            $table->dropIndex(['contabilizado', 'fecha']);
            $table->dropColumn('asiento_id');
        });
    }
};
