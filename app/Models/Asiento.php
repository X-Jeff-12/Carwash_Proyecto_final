<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Asiento extends Model {
    protected $table = 'asientos';
    public $timestamps = false;
    protected $fillable = ['fecha', 'descripcion', 'tipo', 'fuente_id', 'demo', 'nivel', 'origen'];

    public function movimientos() { return $this->hasMany(Movimiento::class, 'asiento_id'); }
    public function fuente() { return $this->belongsTo(Fuente::class, 'fuente_id'); }
}
