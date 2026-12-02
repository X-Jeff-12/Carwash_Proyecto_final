<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Activo extends Model {
    protected $table = 'activos';
    public $timestamps = false;
    protected $fillable = ['nombre', 'fecha_adq', 'costo', 'vida_util', 'valor_salvamento', 'nivel', 'nota', 'nivel_vida', 'dep_acum_previa', 'dep_previa_hasta', 'valor_mercado', 'vida_restante', 'cao_anual', 'categoria_equipo'];

    public function mantenimientos() { return $this->hasMany(Mantenimiento::class, 'activo_id'); }
}
