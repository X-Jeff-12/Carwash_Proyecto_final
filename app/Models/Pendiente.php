<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pendiente extends Model {
    protected $table = 'pendientes';
    public $timestamps = false;
    protected $fillable = ['tipo', 'tercero', 'fecha', 'concepto', 'monto', 'abonado', 'cuenta_contra', 'nivel'];
}
