@extends('layouts.app')
@section('title', 'Configuración')

@section('content')
<h1>Configuración</h1>

<section class="card" aria-labelledby="datos-negocio">
    <h2 id="datos-negocio">Datos del negocio</h2>
    @if(auth()->user()->isEditor())
        <form method="POST" action="{{ route('empresa.guardar') }}" class="f config-form">
            @csrf
            <label>Nombre del negocio
                <input name="empresa" value="{{ old('empresa', $cfg['empresa'] ?? '') }}" maxlength="150" required>
                @error('empresa', 'negocio')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <label>Propietario
                <input name="propietario" value="{{ old('propietario', $cfg['propietario'] ?? '') }}" maxlength="150">
                @error('propietario', 'negocio')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <label>Giro
                <input name="giro" value="{{ old('giro', $cfg['giro'] ?? '') }}" maxlength="255">
                @error('giro', 'negocio')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <label>Contacto
                <input name="contacto" value="{{ old('contacto', $cfg['contacto'] ?? '') }}" maxlength="255">
                @error('contacto', 'negocio')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <div class="full"><button class="btn">Guardar datos del negocio</button></div>
        </form>
    @else
        <dl>
            <dt>Nombre del negocio</dt><dd>{{ $cfg['empresa'] ?? '—' }}</dd>
            <dt>Propietario</dt><dd>{{ ($cfg['propietario'] ?? '') ?: '—' }}</dd>
            <dt>Giro</dt><dd>{{ ($cfg['giro'] ?? '') ?: '—' }}</dd>
            <dt>Contacto</dt><dd>{{ ($cfg['contacto'] ?? '') ?: '—' }}</dd>
        </dl>
    @endif
</section>

<section class="card" aria-labelledby="valores-inversion">
    <h2 id="valores-inversion">Valores para nuevas inversiones</h2>
    <p>Estos valores se aplican al crear una propuesta. Las propuestas existentes se editan en <a href="{{ route('decisiones.index') }}">Decisiones de inversión</a>.</p>
    @if(auth()->user()->isEditor())
        <form method="POST" action="{{ route('empresa.inversion.guardar') }}" class="f config-form">
            @csrf
            <label>Tasa mínima aceptable de rendimiento (TMAR, %)
                <input type="number" name="tmar" min="0" max="100" step="0.01" value="{{ old('tmar', $inversion['tmar']) }}" required>
                @error('tmar', 'inversion')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <label>Método de depreciación inicial
                <select name="metodo_dep_inversion" required>
                    @foreach(\App\Models\DecisionInversion::METODOS as $clave => $nombre)
                        <option value="{{ $clave }}" @selected(old('metodo_dep_inversion', $inversion['metodo_dep']) === $clave)>{{ $nombre }}</option>
                    @endforeach
                </select>
                @error('metodo_dep_inversion', 'inversion')<span class="muted">{{ $message }}</span>@enderror
            </label>
            <div class="full"><button class="btn">Guardar valores para inversiones</button></div>
        </form>
    @else
        <dl>
            <dt>TMAR predeterminada</dt><dd>{{ number_format((float) $inversion['tmar'], 2) }} %</dd>
            <dt>Método de depreciación inicial</dt><dd>{{ \App\Models\DecisionInversion::METODOS[$inversion['metodo_dep']] }}</dd>
        </dl>
    @endif
</section>
@endsection
