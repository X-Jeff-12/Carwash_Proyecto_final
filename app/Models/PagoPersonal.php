<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PagoPersonal extends Model {
    protected $table = 'pagos_personal';
    public $timestamps = false;
    protected $fillable = ['fecha', 'trabajador', 'dias', 'tarifa', 'extra', 'nota', 'nivel', 'asiento_id'];

    public function asiento() { return $this->belongsTo(Asiento::class, 'asiento_id'); }
}
