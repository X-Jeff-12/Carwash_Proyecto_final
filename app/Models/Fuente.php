<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Fuente extends Model {
    protected $table = 'fuentes';
    public $timestamps = false;
    protected $fillable = ['tipo', 'descripcion', 'referencia', 'fecha', 'anexo', 'demo', 'archivo', 'url', 'importe'];

    public function trazas() { return $this->hasMany(Traza::class, 'fuente_id'); }
    public function asientos() { return $this->hasMany(Asiento::class, 'fuente_id'); }
}
