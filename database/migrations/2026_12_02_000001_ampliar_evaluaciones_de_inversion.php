<?php

use Database\Seeders\PropuestasCarWash;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('decisiones_inversion', function (Blueprint $table) {
            $table->boolean('archivada')->default(false);
            $table->string('clave_ejemplo', 80)->nullable()->unique();
        });
        Schema::table('alternativas', function (Blueprint $table) {
            $table->decimal('precio_proyectado', 16, 2)->nullable();
            $table->decimal('precio_actual', 16, 2)->nullable();
            $table->decimal('costo_por_servicio', 16, 2)->nullable();
        });
        Schema::table('fuentes', function (Blueprint $table) {
            $table->text('url')->nullable();
            $table->decimal('importe', 16, 2)->nullable();
        });

        (new PropuestasCarWash())->run();
    }

    public function down(): void
    {
        DB::table('decisiones_inversion')->where('archivada', true)->update(['archivada' => false]);
        Schema::table('alternativas', fn (Blueprint $table) => $table->dropColumn(['precio_proyectado', 'precio_actual', 'costo_por_servicio']));
        Schema::table('fuentes', fn (Blueprint $table) => $table->dropColumn(['url', 'importe']));
        Schema::table('decisiones_inversion', function (Blueprint $table) {
            $table->dropUnique(['clave_ejemplo']);
            $table->dropColumn(['archivada', 'clave_ejemplo']);
        });
    }
};
