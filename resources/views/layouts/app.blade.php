<!doctype html>
<html lang="es">
@php
    $paginaActual = $paginaEscenario ?? request()->route()->getName();
    $dashboardView = $paginaActual === 'dashboard';
    $pagina = ($modulo ?? null) === 'ventas' && empty($mostrarFormulario) ? 'venta.importe' : $paginaActual;
    $esFinanciera = in_array($pagina, \App\Services\Escenario::FINANZAS, true);
    $tieneEscenario = in_array($pagina, \App\Services\Escenario::PAGINAS, true) && (!$esFinanciera || isset($decision));
    $tieneProceso = $tieneEscenario || in_array($pagina, ['valor.tiempo', 'venta.importe'], true);
    $parametrosCalculo = (isset($decision) ? ['decision' => $decision->id] : []) + (($periodo ?? null)?->parametros() ?? []);
    $navigation = config('navegacion.principal');
    $matchesPage = fn (array $destination) => $paginaActual === $destination[0]
        && ($destination[1] ?? null) === request()->route('modulo');
    $currentSection = $currentGroup = null;
    $pageTitle = 'Sistema contable';
    foreach ($navigation as $section => $definition) {
        foreach ($definition['grupos'] as $group => $pages) {
            $page = collect($pages)->search($matchesPage);
            if ($page !== false) {
                $pageTitle = $page;
                $currentSection = $section;
                $currentGroup = $group;
                break 2;
            }
        }
    }
    foreach (config('navegacion.secundaria') as $label => [, $name]) {
        if (request()->routeIs($name)) {
            $pageTitle = $label;
            break;
        }
    }
    if (request()->routeIs('decisiones.crear', 'decisiones.editar')) {
        $currentSection = 'Inversiones';
        $currentGroup = 'Decisiones';
    }
    if (request()->routeIs('ventas.revisar')) {
        $currentSection = 'Operación';
        $currentGroup = 'Ventas';
    }
@endphp
<head>
 <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
 <meta name="csrf-token" content="{{ csrf_token() }}">
 <title>@yield('title', $pageTitle) · Car Wash Hernández</title>
 <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ filemtime(public_path('css/style.css')) }}">
 <link rel="stylesheet" href="{{ asset('css/carwash.css') }}?v={{ filemtime(public_path('css/carwash.css')) }}">
 <link rel="stylesheet" href="{{ asset('css/navigation-skeleton.css') }}?v={{ filemtime(public_path('css/navigation-skeleton.css')) }}">
 <script src="{{ asset('js/navigation-skeleton.js') }}?v={{ filemtime(public_path('js/navigation-skeleton.js')) }}" defer></script>
 @if(is_file(public_path('img/logo-carwash.png')))
  <link rel="icon" type="image/png" href="{{ asset('img/logo-carwash.png') }}">
 @endif
</head>
<body @class(['app-page', 'dashboard-page' => $dashboardView, 'module-page' => !$dashboardView])>
<a class="skip-to-content" href="#app-content">Ir al contenido</a>
<input type="checkbox" id="menu-toggle" aria-label="Menú de navegación"><label for="menu-toggle" class="scrim" aria-hidden="true"></label>
<div class="shell">
 <aside class="side">
  <a class="brand" href="{{ route('dashboard') }}">
   @if(is_file(public_path('img/logo-carwash.png')))
    <img class="brand-logo" width="64" height="64" src="{{ asset('img/logo-carwash.png') }}" alt="Logo de Car Wash Hernández">
   @else
    <span class="brand-symbol">CH</span>
   @endif
   <span class="brand-copy"><b>Car Wash Hernández</b><small>Contabilidad · Economía · TPI</small></span>
  </a>
  @include('layouts.navigation')
 </aside>
 <div class="content">
  <div class="topbar">
   @if(is_file(public_path('img/logo-carwash.png')))
    <img class="topbar-logo" width="36" height="36" src="{{ asset('img/logo-carwash.png') }}" alt="Logo de Car Wash Hernández">
   @endif
   <span class="topbar-title">Car Wash Hernández</span><label class="burger" for="menu-toggle" aria-label="Abrir o cerrar el menú de navegación">☰ Menú</label>
  </div>
  <header class="app-toolbar">
   @php($today = now()->locale('es'))
   <time class="app-date" datetime="{{ $today->toDateString() }}"><x-ui-icon name="calendar" /> {{ $today->isoFormat('ddd, D MMM YYYY') }}</time>
   <details class="app-profile">
    <summary>
     <span class="app-avatar"><x-ui-icon name="user" /></span>
     <span class="app-profile-name"><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->isAdmin() ? 'Administrador' : 'Solo lectura' }}</small></span>
     <x-ui-icon name="chevron" class="profile-chevron" />
    </summary>
    <form method="POST" action="{{ route('logout') }}">
     @csrf
     <button type="submit">Cerrar sesión</button>
    </form>
   </details>
  </header>
  <main id="app-content" tabindex="-1">
   @include('layouts.section-navigation')
   @if(session('ok')) <div role="status" style="background:#0cae8e22;border:1px solid #0cae8e;color:#3af0c6;padding:.65rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:.9rem">{{ session('ok') }}</div> @endif
   @if($errors->any()) <div role="alert" style="background:#d66b7c22;border:1px solid #d66b7c;color:#ffabb7;padding:.65rem 1rem;border-radius:8px;margin-bottom:1rem;font-size:.9rem"><b>Revisa los datos:</b><ul style="margin:.4rem 0 0;padding-left:1.2rem">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
   @if($tieneProceso)
    @if($tieneEscenario)
     @include('calculos.formulario')
    @endif
    <div class="acciones-calculo">
     <button class="btn sec" type="button" data-abrir-proceso>Ver proceso matemático</button>
     <a href="{{ $pagina === 'venta.importe' ? route('catalogo', ['modulo' => 'ventas'] + $parametrosCalculo) : route($pagina, $parametrosCalculo) }}">Restablecer datos</a>
    </div>
    <p role="status" data-aviso-calculo>{{ !empty($esSimulacion) ? 'Resultado del escenario. Los registros originales se conservan.' : '' }}</p>
    <div data-resultados @class(['resultado-simulado' => $esSimulacion ?? false])>
     @if(!empty($evaluacionesGuardadas)) @include('inversion.escenario-resultados') @endif
     @yield('content')
    </div>
    @include('calculos.proceso')
    <script defer src="{{ asset('js/escenario.js') }}?v={{ filemtime(public_path('js/escenario.js')) }}"></script>
   @else
    @yield('content')
   @endif
   <footer class="footer">Car Wash Hernández · Sistema de Gestión Contable y Evaluación de Inversiones</footer>
  </main>
  <div id="navigation-skeleton" class="navigation-skeleton" aria-hidden="true" hidden>
   <div class="skeleton-body"></div>
  </div>
  <p id="navigation-status" class="visually-hidden" role="status" aria-live="polite" aria-atomic="true"></p>
 </div>
</div>
</body></html>
