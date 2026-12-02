<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Alternativa extends Model {
    protected $table = 'alternativas';
    public $timestamps = false;
    protected $fillable = ['categoria_equipo','nombre', 'descripcion', 'costo_inicial', 'vida_util', 'valor_salvamento', 'lavados_mes', 'servicio_id', 'energia_anual', 'mantenimiento_anual', 'dep_mercado', 'demo', 'ahorro_anual', 'nivel', 'marca_modelo', 'voltaje', 'presion_psi', 'garantia', 'notas'];

    public function decision() { return $this->belongsTo(DecisionInversion::class, 'decision_id'); }
    public function servicio() { return $this->belongsTo(Servicio::class, 'servicio_id'); }
    public function verificaciones() { return $this->hasMany(VerificacionManual::class, 'alt_id'); }
}
