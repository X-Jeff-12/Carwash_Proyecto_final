<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('verificacion_manual',fn(Blueprint $t)=>$t->json('parametros')->nullable());
        foreach(['activos','alternativas'] as $tabla) Schema::table($tabla,fn(Blueprint $t)=>$t->string('categoria_equipo')->nullable());
        DB::table('activos')->where('nombre','Hidrolavadora Kärcher (usada, ~2300 PSI, se cree 220 V)')->update(['categoria_equipo'=>'Hidrolavadora']);
        DB::table('activos')->where('nombre','Aspiradora y sopladora')->update(['categoria_equipo'=>'Aspiradora']);
        DB::table('alternativas')->where('nombre','A) Kärcher nueva 220 V · cotización 1 (pendiente)')->update(['categoria_equipo'=>'Hidrolavadora']);
        DB::table('alternativas')->where('nombre','B) Kärcher nueva 220 V · cotización 2 (pendiente)')->update(['categoria_equipo'=>'Hidrolavadora']);
    }
    public function down(): void {
        Schema::table('verificacion_manual',fn(Blueprint $t)=>$t->dropColumn('parametros'));
        foreach(['activos','alternativas'] as $tabla) Schema::table($tabla,fn(Blueprint $t)=>$t->dropColumn('categoria_equipo'));
    }
};