<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Venta extends Model {
    protected $table = 'ventas';
    public $timestamps = false;
    protected $fillable = ['fecha', 'servicio_id', 'cantidad', 'precio_unit', 'domicilio', 'nota', 'nivel', 'contabilizado'];

    public static function importe(float $cantidad, float $precio): float
    {
        return round($cantidad * $precio, 2);
    }

    public function servicio() { return $this->belongsTo(Servicio::class, 'servicio_id'); }
}
