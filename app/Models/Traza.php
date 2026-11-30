<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Traza extends Model {
    protected $table = 'trazas';
    public $timestamps = false;
    protected $fillable = ['entidad', 'ref_id', 'campo', 'fuente_id'];

    public function fuente() { return $this->belongsTo(Fuente::class, 'fuente_id'); }
}
