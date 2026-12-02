<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Services\PeriodoContable;
class Venta extends Model {
    protected $table = 'ventas';
    public $timestamps = false;
    protected $fillable = ['fecha', 'servicio_id', 'cantidad', 'precio_unit', 'domicilio', 'nota', 'nivel', 'contabilizado', 'asiento_id'];

    public function scopeDelPeriodo(Builder $query, PeriodoContable $periodo): Builder
    {
        return $query->whereBetween('fecha', [$periodo->desde, $periodo->hasta]);
    }

    public function scopePendientes(Builder $query): Builder
    {
        return $query->whereNull('asiento_id')->where(fn (Builder $q) => $q->where('contabilizado', 0)->orWhereNull('contabilizado'));
    }

    public function subtotal(): float
    {
        return self::importe((float) $this->cantidad, (float) $this->precio_unit);
    }

    public static function importe(float $cantidad, float $precio): float
    {
        return round($cantidad * $precio, 2);
    }

    public function servicio() { return $this->belongsTo(Servicio::class, 'servicio_id'); }
}
