<?php

namespace App\Models;

use App\Services\ContabilidadService;
use App\Services\PeriodoContable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DecisionInversion extends Model
{
    protected $table = 'decisiones_inversion';

    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion', 'tmar', 'metodo_dep', 'referencia_desde', 'referencia_hasta'];

    // La columna histórica todavía es obligatoria en las instalaciones existentes.
    protected $attributes = ['isr' => 0];

    public const METODOS = ['lr' => 'Línea recta', 'sda' => 'Suma de dígitos', 'ddb' => 'Saldo decreciente doble'];

    public function alternativas(): HasMany
    {
        return $this->hasMany(Alternativa::class, 'decision_id');
    }

    public function scopeVigentes(Builder $consulta): Builder
    {
        return $consulta->where('archivada', false);
    }

    public static function seleccionada(Request $request): ?self
    {
        if ($request->has('decision')) {
            return self::vigentes()->findOrFail($request->integer('decision'));
        }

        return self::vigentes()->orderBy('id')->first();
    }

    public static function crearDesdeConfiguracion(): self
    {
        $cfg = ContabilidadService::cfg();

        $decision = self::create([
            'nombre' => Str::limit(trim($cfg['decision'] ?? '') ?: 'Evaluación de inversiones', 500, ''),
            'descripcion' => $cfg['alternativas_txt'] ?? null,
        ] + self::supuestosPorDefecto($cfg));

        foreach (Traza::where('entidad', 'cfg')->where('ref_id', 0)->where('campo', 'tmar')->get() as $traza) {
            Traza::create(['entidad' => 'decision', 'ref_id' => $decision->id, 'campo' => $traza->campo, 'fuente_id' => $traza->fuente_id]);
        }

        return $decision;
    }

    public static function supuestosPorDefecto(?array $cfg = null): array
    {
        $cfg ??= ContabilidadService::cfg();
        $referencia = PeriodoContable::referencia($cfg);

        return [
            'tmar' => $cfg['tmar'] ?? 12,
            'metodo_dep' => $cfg['metodo_dep_inversion'] ?? $cfg['metodo_dep'] ?? 'lr',
            'referencia_desde' => $referencia->desde,
            'referencia_hasta' => $referencia->hasta,
        ];
    }

    public function referencia(): PeriodoContable
    {
        return new PeriodoContable($this->referencia_desde, $this->referencia_hasta);
    }
}
