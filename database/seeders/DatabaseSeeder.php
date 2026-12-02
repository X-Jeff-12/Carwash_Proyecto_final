<?php
namespace Database\Seeders;
use App\Models\DecisionInversion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
 public function run(): void {
   $data=json_decode(file_get_contents(database_path('seeders/data/origen_sqlite.json')),true,512,JSON_THROW_ON_ERROR);
   // Semillas no destructivas: nunca sobrescribe modificaciones del usuario.
   DB::transaction(function()use($data){
     foreach($data as $table=>$rows){
       if (DB::table($table)->exists()) { $this->command?->warn("Saltando {$table}: ya contiene datos"); continue; }
       if ($table === 'alternativas' && $rows) {
         $decision = DecisionInversion::crearDesdeConfiguracion();
         $rows = array_map(fn (array $row) => $row + ['decision_id' => $decision->id], $rows);
       }
       foreach(array_chunk($rows,100) as $batch){if(count($batch)) DB::table($table)->insert($batch);}
       if(DB::getDriverName()==='pgsql' && count($rows) && array_key_exists('id',$rows[0])){
         DB::statement("SELECT setval(pg_get_serial_sequence('{$table}','id'), (SELECT COALESCE(MAX(id), 1) FROM \"{$table}\"), true)");
       }
     }
   });
        DB::table('activos')->whereNull('categoria_equipo')->where('nombre','Hidrolavadora Kärcher (usada, ~2300 PSI, se cree 220 V)')->update(['categoria_equipo'=>'Hidrolavadora']);
        DB::table('activos')->whereNull('categoria_equipo')->where('nombre','Aspiradora y sopladora')->update(['categoria_equipo'=>'Aspiradora']);
        DB::table('alternativas')->whereNull('categoria_equipo')->where('nombre','A) Kärcher nueva 220 V · cotización 1 (pendiente)')->update(['categoria_equipo'=>'Hidrolavadora']);
        DB::table('alternativas')->whereNull('categoria_equipo')->where('nombre','B) Kärcher nueva 220 V · cotización 2 (pendiente)')->update(['categoria_equipo'=>'Hidrolavadora']);
   $this->call(PropuestasCarWash::class);
   $this->command?->info('Datos originales importados. ¡Ojo! Muchos son ESTIMADOS o SUPUESTOS.');
 }
}
