<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Alternativa extends Model {
    protected $table = 'alternativas';
    public $timestamps = false;
    protected $fillable = ['categoria_equipo','nombre', 'descripcion', 'costo_inicial', 'precio_proyectado', 'precio_actual', 'costo_por_servicio', 'vida_util', 'valor_salvamento', 'lavados_mes', 'servicio_id', 'energia_anual', 'mantenimiento_anual', 'dep_mercado', 'demo', 'ahorro_anual', 'nivel', 'marca_modelo', 'voltaje', 'presion_psi', 'garantia', 'notas'];

    public const DATOS_OPCIONALES = ['precio_proyectado', 'precio_actual', 'costo_por_servicio'];

    public function faltantes(): array
    {
        return collect([
            'inversión inicial' => $this->costo_inicial !== null,
            'servicio base' => $this->servicio_id !== null,
            'vida útil' => (int) $this->vida_util >= 1,
        ])->reject(fn (bool $listo) => $listo)->keys()->all();
    }

    public function decision() { return $this->belongsTo(DecisionInversion::class, 'decision_id'); }
    public function servicio() { return $this->belongsTo(Servicio::class, 'servicio_id'); }
    public function verificaciones() { return $this->hasMany(VerificacionManual::class, 'alt_id'); }
}
