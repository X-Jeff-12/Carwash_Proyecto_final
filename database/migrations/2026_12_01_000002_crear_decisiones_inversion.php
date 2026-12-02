<?php

use App\Models\DecisionInversion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('decisiones_inversion', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 500);
            $table->text('descripcion')->nullable();
            $table->decimal('tmar', 8, 4);
            $table->decimal('isr', 8, 4);
            $table->string('metodo_dep', 3);
            $table->date('referencia_desde');
            $table->date('referencia_hasta');
        });

        Schema::table('alternativas', function (Blueprint $table) {
            $table->foreignId('decision_id')->nullable()->constrained('decisiones_inversion')->restrictOnDelete();
            $table->index('decision_id');
        });

        if (DB::table('alternativas')->exists()) {
            $decision = DecisionInversion::crearDesdeConfiguracion();
            DB::table('alternativas')->update(['decision_id' => $decision->id]);
        }

        Schema::table('alternativas', function (Blueprint $table) {
            $table->unsignedBigInteger('decision_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        DB::table('trazas')->where('entidad', 'decision')->delete();
        Schema::table('alternativas', function (Blueprint $table) {
            $table->dropForeign(['decision_id']);
            $table->dropIndex(['decision_id']);
            $table->dropColumn('decision_id');
        });
        Schema::dropIfExists('decisiones_inversion');
    }
};
