<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Producto extends Model {
    protected $table = 'productos';
    public $timestamps = false;
    protected $fillable = ['nombre', 'categoria', 'unidad', 'costo', 'frecuencia_dias', 'precio_venta', 'comprado_mes', 'vendido_mes', 'nivel', 'nota'];
}
