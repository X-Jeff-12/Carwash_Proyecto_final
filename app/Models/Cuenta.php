<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
class Cuenta extends Model {
    protected $table = 'cuentas';
    protected $primaryKey = 'codigo';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['codigo', 'nombre', 'tipo', 'naturaleza', 'comportamiento'];

    public const TIPOS = [
        'activo' => 'Activo',
        'pasivo' => 'Pasivo',
        'patrimonio' => 'Patrimonio',
        'ingreso' => 'Ingreso',
        'costo' => 'Costo',
        'gasto' => 'Gasto',
    ];

    public const CUENTAS_ISR_HISTORICAS = ['2103', '7101'];

    public function scopeOperativas(Builder $consulta): Builder
    {
        return $consulta->whereNotIn('codigo', self::CUENTAS_ISR_HISTORICAS);
    }

    public function movimientos() { return $this->hasMany(Movimiento::class, 'cuenta', 'codigo'); }
}
