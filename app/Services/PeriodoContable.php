<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

final readonly class PeriodoContable
{
    public function __construct(public string $desde, public string $hasta) {}

    public static function configurado(?array $cfg = null): self
    {
        $cfg ??= ContabilidadService::cfg();
        $desde = ($cfg['periodo_inicio'] ?? '') ?: now()->startOfMonth()->toDateString();
        $hasta = ($cfg['periodo_fin'] ?? '') ?: Carbon::parse($desde)->endOfMonth()->toDateString();

        return new self($desde, $hasta);
    }

    public static function referencia(array $cfg): self
    {
        return isset($cfg['referencia_inicio'], $cfg['referencia_fin'])
            ? new self($cfg['referencia_inicio'], $cfg['referencia_fin'])
            : self::configurado($cfg);
    }

    public static function predeterminado(): self
    {
        $hoy = now()->toDateString();

        return new self(min('2026-10-01', $hoy), $hoy);
    }

    public static function deSolicitud(Request $request): self
    {
        if (!$request->hasAny(['desde', 'hasta'])) {
            return $request->routeIs('escenario') ? self::configurado() : self::predeterminado();
        }

        $fechas = Validator::make($request->only(['desde', 'hasta']), self::reglas())->validate();

        return new self($fechas['desde'], $fechas['hasta']);
    }

    public static function reglas(): array
    {
        return [
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
        ];
    }

    public function parametros(): array
    {
        return ['desde' => $this->desde, 'hasta' => $this->hasta];
    }
}
