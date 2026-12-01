<nav class="app-navigation" aria-label="Navegación principal">
    <ul class="navigation-list">
        @foreach($navigation as $label => $section)
            @php
                $destination = head(head($section['grupos']));
                $active = $currentSection === $label;
            @endphp
            <li>
                <x-navigation-link :label="$label" :icon="$section['icono']" :destination="$destination"
                    :active="$active" :current="$active && $matchesPage($destination) ? 'page' : null" class="nav" />
            </li>
        @endforeach
    </ul>
</nav>
<nav class="app-navigation navigation-secondary" aria-label="Configuración y ayuda">
    <ul class="navigation-list">
        @foreach(config('navegacion.secundaria') as $label => [$icon, $name])
            @continue($name === 'usuarios.index' && !auth()->user()->isAdmin())
            <li>
                <x-navigation-link :label="$label" :icon="$icon" :destination="[$name]"
                    :current="request()->routeIs($name) ? 'page' : null" class="nav" />
            </li>
        @endforeach
    </ul>
</nav>
