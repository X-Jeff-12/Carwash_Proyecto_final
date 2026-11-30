<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Servicio extends Model {
    protected $table = 'servicios';
    public $timestamps = false;
    protected $fillable = ['nombre', 'precio', 'md', 'mod', 'cif', 'lavados_mes', 'demo', 'nivel', 'peso', 'es_adicional', 'nota'];

    public function alternativas() { return $this->hasMany(Alternativa::class, 'servicio_id'); }
    public function ventas() { return $this->hasMany(Venta::class, 'servicio_id'); }
}
