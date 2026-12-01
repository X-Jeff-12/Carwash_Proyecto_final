@props(['label', 'destination', 'icon' => null, 'active' => false, 'current' => null])

@php
    [$name] = $destination;
    $module = $destination[1] ?? null;
@endphp

<a {{ $attributes->class(['on' => $active || $current]) }}
   href="{{ route($name, $module ? ['modulo' => $module] : []) }}"
   data-loading-page="{{ $name }}"
   @if($current) aria-current="{{ $current }}" @endif
   @if($module)
       data-loading-fields="{{ implode(',', array_column(config("sic.modulos.{$module}.campos", []), 1)) }}"
       data-loading-sources="{{ count(config("sic.campos_traza.{$module}", [])) }}"
   @endif>
    @if($icon)<x-ui-icon :name="$icon" />@endif
    <span>{{ $label }}</span>
</a>
