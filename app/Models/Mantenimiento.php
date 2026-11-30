<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Mantenimiento extends Model {
    protected $table = 'mantenimientos';
    public $timestamps = false;
    protected $fillable = ['fecha', 'activo_id', 'tipo', 'costo', 'descripcion', 'nivel', 'asiento_id'];

    public function activo() { return $this->belongsTo(Activo::class, 'activo_id'); }
    public function asiento() { return $this->belongsTo(Asiento::class, 'asiento_id'); }
}
