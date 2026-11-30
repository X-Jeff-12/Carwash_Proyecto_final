<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Cuenta extends Model {
    protected $table = 'cuentas';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['codigo', 'nombre', 'tipo', 'naturaleza', 'comportamiento'];

    public function movimientos() { return $this->hasMany(Movimiento::class, 'cuenta', 'codigo'); }
}
