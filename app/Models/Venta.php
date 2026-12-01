<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Venta extends Model {
    protected $table = 'ventas';
    public $timestamps = false;
    protected $fillable = ['fecha', 'servicio_id', 'cantidad', 'precio_unit', 'domicilio', 'nota', 'nivel', 'contabilizado'];

    public function subtotal(): float
    {
        return round((float) $this->cantidad * (float) $this->precio_unit, 2);
    }

    public function servicio() { return $this->belongsTo(Servicio::class, 'servicio_id'); }
}
