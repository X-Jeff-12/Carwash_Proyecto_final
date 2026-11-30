<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class VerificacionManual extends Model {
    protected $table = 'verificacion_manual';
    public $timestamps = false;
    protected $fillable = ['alt_id', 'indicador', 'valor', 'nota'];

    public function alternativa() { return $this->belongsTo(Alternativa::class, 'alt_id'); }
}
