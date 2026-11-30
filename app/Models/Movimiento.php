<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Movimiento extends Model {
    protected $table = 'movimientos';
    public $timestamps = false;
    protected $fillable = ['asiento_id', 'cuenta', 'debe', 'haber'];

    public function asiento() { return $this->belongsTo(Asiento::class, 'asiento_id'); }
    public function cuentaRel() { return $this->belongsTo(Cuenta::class, 'cuenta', 'codigo'); }
}
