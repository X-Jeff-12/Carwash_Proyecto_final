@props(['label', 'destination', 'icon' => null, 'active' => false, 'current' => null])

@php
    [$name] = $destination;
    $module = $destination[1] ?? null;
    $parametros = $module ? ['modulo' => $module] : [];
    if (($name === 'catalogo' && $module === 'ventas') || in_array($name, ['dashboard', 'diario', 'mayor', 'balanza', 'hoja', 'estados', 'caja', 'costos', 'reportes', 'diagnostico', 'activos.depreciacion'], true)) {
        if (request()->hasAny(['desde', 'hasta'])) {
            $parametros += request()->only(['desde', 'hasta']);
        }
    }
    $decisionActiva = request()->query('decision') ?? request()->route('decision')?->id;
    if (is_numeric($decisionActiva) && (($name === 'catalogo' && $module === 'alternativas')
            || in_array($name, ['evaluacion', 'comparar', 'sensibilidad', 'reemplazo', 'verificacion', 'reportes'], true))) {
        $parametros['decision'] = (int) $decisionActiva;
    }
@endphp

<a {{ $attributes->class(['on' => $active || $current]) }}
   href="{{ route($name, $parametros) }}"
   data-loading-page="{{ $name }}"
   @if($current) aria-current="{{ $current }}" @endif
   @if($module)
       data-loading-fields="{{ implode(',', array_column(config("sic.modulos.{$module}.campos", []), 1)) }}"
       data-loading-sources="{{ count(config("sic.campos_traza.{$module}", [])) }}"
   @endif>
    @if($icon)<x-ui-icon :name="$icon" />@endif
    <span>{{ $label }}</span>
</a>
