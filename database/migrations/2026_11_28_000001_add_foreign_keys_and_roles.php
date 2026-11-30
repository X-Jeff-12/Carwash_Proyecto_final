<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agrega llaves foráneas (T2) y columna de rol (T8) sin destruir datos existentes.
 */
return new class extends Migration {
    public function up(): void
    {
        // --- T8: Rol en la tabla users ---
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('editor')->after('password');
        });

        // --- T2: Foreign keys ---
        // trazas → fuentes
        Schema::table('trazas', function (Blueprint $t) {
            $t->foreign('fuente_id')->references('id')->on('fuentes')->onDelete('cascade');
        });

        // asientos → fuentes
        Schema::table('asientos', function (Blueprint $t) {
            $t->foreign('fuente_id')->references('id')->on('fuentes')->onDelete('set null');
        });

        // movimientos → asientos
        Schema::table('movimientos', function (Blueprint $t) {
            $t->foreign('asiento_id')->references('id')->on('asientos')->onDelete('cascade');
        });

        // alternativas → servicios
        Schema::table('alternativas', function (Blueprint $t) {
            $t->foreign('servicio_id')->references('id')->on('servicios')->onDelete('set null');
        });

        // verificacion_manual → alternativas
        Schema::table('verificacion_manual', function (Blueprint $t) {
            $t->foreign('alt_id')->references('id')->on('alternativas')->onDelete('cascade');
        });

        // ventas → servicios
        Schema::table('ventas', function (Blueprint $t) {
            $t->foreign('servicio_id')->references('id')->on('servicios')->onDelete('restrict');
        });

        // pagos_personal → asientos (nullable)
        Schema::table('pagos_personal', function (Blueprint $t) {
            $t->foreign('asiento_id')->references('id')->on('asientos')->onDelete('set null');
        });

        // mantenimientos → activos
        Schema::table('mantenimientos', function (Blueprint $t) {
            $t->foreign('activo_id')->references('id')->on('activos')->onDelete('cascade');
            $t->foreign('asiento_id')->references('id')->on('asientos')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('mantenimientos', function (Blueprint $t) {
            $t->dropForeign(['activo_id']);
            $t->dropForeign(['asiento_id']);
        });
        Schema::table('pagos_personal', function (Blueprint $t) { $t->dropForeign(['asiento_id']); });
        Schema::table('ventas', function (Blueprint $t) { $t->dropForeign(['servicio_id']); });
        Schema::table('verificacion_manual', function (Blueprint $t) { $t->dropForeign(['alt_id']); });
        Schema::table('alternativas', function (Blueprint $t) { $t->dropForeign(['servicio_id']); });
        Schema::table('movimientos', function (Blueprint $t) { $t->dropForeign(['asiento_id']); });
        Schema::table('asientos', function (Blueprint $t) { $t->dropForeign(['fuente_id']); });
        Schema::table('trazas', function (Blueprint $t) { $t->dropForeign(['fuente_id']); });
        Schema::table('users', function (Blueprint $t) { $t->dropColumn('role'); });
    }
};
